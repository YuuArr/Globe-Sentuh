# HTTP API used by the device

Base URL: `http://<server>/globe3` (Docker demo: `http://localhost:8080/globe3`).
All responses are JSON. Client: [`device/globe_sentuh/api_client.py`](../device/globe_sentuh/api_client.py).
Smoke test: [`scripts/smoke_api.sh`](../scripts/smoke_api.sh).

| Call | Method | Request | Response |
| --- | --- | --- | --- |
| `api_belajar.php?action=get_materi` | GET | — | `{"status":"success","data":[{"id_benua","nama_benua","pin_sensor","pin_led","deskripsi"}…]}` |
| `api_soal.php?action=get_soal&level=N&limit=100` | GET | level 1–3 | `{"status":"success","data":[{"id_soal","id_benua","tingkat_kesulitan","tipe_jawaban","teks_soal","kunci_jawaban_suara","status_led","pin_led","nama_benua"}…]}` (random order) |
| `api_cek_siswa.php?rfid=UID` | GET | card UID | `{"status":"terdaftar","nama_siswa":"…"}` or `{"status":"tidak_terdaftar"}` |
| `api_belajar.php?action=save_log` | POST form | `rfid_tag`, `id_benua` | `{"status":"success"}` |
| `api_soal.php?action=save_riwayat` | POST JSON | see below | `{"status":"success"}` |
| `api_scan.php?action=cek_status` | GET | — | `{"id":1,"rfid_tag":"…","status":"idle"\|"menunggu"\|"selesai"}` |
| `api_scan.php?action=simpan_kartu` | POST JSON | `{"rfid_tag":"UID"}` | `{"status":"success"}` |
| `api_scan.php?action=mulai_scan` | GET | — (called by the web page) | `{"status":"success"}` |

`save_riwayat` body:

```json
{
  "rfid_tag": "100000000001",
  "skor_total": 90,
  "detail_soal": [
    {"id_soal": 12, "jumlah_salah": 0, "status_akhir": "benar", "poin_didapat": 10},
    {"id_soal": 31, "jumlah_salah": 3, "status_akhir": "salah_3_kali", "poin_didapat": 0}
  ]
}
```

The quiz session and its details are stored in one transaction.

Timeouts used by the device: 1 s for `cek_status` (polled while waiting for a card),
3 s for `save_log` and `simpan_kartu`, 5 s for the others.
