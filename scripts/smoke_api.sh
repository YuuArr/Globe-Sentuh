#!/usr/bin/env bash
# Smoke test for the PHP API used by the device. Run after `docker compose up -d`.
set -euo pipefail
BASE="${1:-http://localhost:8080/globe3}"
fail=0

check() {  # name, expected substring, curl args...
  local name="$1" expect="$2"; shift 2
  local body
  body="$(curl -fsS --noproxy '*' "$@" 2>&1)" || { echo "FAIL $name: $body"; fail=1; return; }
  if [[ "$body" == *"$expect"* ]]; then echo "ok   $name"; else echo "FAIL $name: $body"; fail=1; fi
}

check get_materi        '"status":"success"'  "$BASE/api_belajar.php?action=get_materi"
check get_soal          '"status_led"'        "$BASE/api_soal.php?action=get_soal&level=1&limit=100"
check cek_siswa_known   '"terdaftar"'         "$BASE/api_cek_siswa.php?rfid=100000000001"
check cek_siswa_unknown '"tidak_terdaftar"'   "$BASE/api_cek_siswa.php?rfid=1%27%20OR%20%271%27=%271"
check save_log          '"status":"success"'  -X POST -d "rfid_tag=100000000001&id_benua=1" \
                                              "$BASE/api_belajar.php?action=save_log"
check save_riwayat      '"status":"success"'  -X POST -H 'Content-Type: application/json' \
  -d '{"rfid_tag":"100000000001","skor_total":10,"detail_soal":[{"id_soal":1,"jumlah_salah":0,"status_akhir":"benar","poin_didapat":10}]}' \
  "$BASE/api_soal.php?action=save_riwayat"
check cek_status        '"status":"idle"'     "$BASE/api_scan.php?action=cek_status"
check login_page        'Login'               "$BASE/login.php"
check login_admin       'dashboard.php'       -o /dev/null -w '%{redirect_url}' \
  -d 'username=admin&password=demo123&login=1' "$BASE/login.php"
check login_bad         'salah'               -d 'username=admin&password=wrong&login=1' "$BASE/login.php"
exit $fail
