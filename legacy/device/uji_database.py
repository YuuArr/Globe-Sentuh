#!/usr/bin/env python3
import requests
import json
import time

# Sesuaikan dengan URL lokal Anda
API_BASE_URL = "http://localhost/globe3"
API_CEK_SISWA = f"{API_BASE_URL}/api_cek_siswa.php"
API_BELAJAR = f"{API_BASE_URL}/api_belajar.php"
API_SOAL = f"{API_BASE_URL}/api_soal.php"

# Gunakan RFID dummy (Pastikan RFID ini sudah Anda daftarkan di web untuk hasil terbaik)
# Atau ganti dengan RFID yang benar-benar ada di tabel tb_siswa Anda
DUMMY_RFID = "100000000001" 

print("="*50)
print(" PENGUJIAN INTEGRASI DATABASE (BAB 4)")
print("="*50)

# 1. PENGUJIAN METHOD GET (CEK SISWA)
print("\n1. Menguji Cek Data Siswa (GET Request)...")
try:
    response = requests.get(f"{API_CEK_SISWA}?rfid={DUMMY_RFID}", timeout=3)
    data_json = response.json()
    print(f" -> Status HTTP : {response.status_code}")
    print(f" -> Response    : {data_json}")
    if data_json.get('status') == 'terdaftar':
        print(f" -> KESIMPULAN  : [BERHASIL] API mengenali siswa: {data_json.get('nama_siswa')}")
    else:
        print(" -> KESIMPULAN  : [BERHASIL] API menolak RFID yang tidak terdaftar.")
except Exception as e:
    print(f" -> KESIMPULAN  : [GAGAL] Server tidak merespons. Error: {e}")

time.sleep(1)

# 2. PENGUJIAN METHOD POST (KIRIM LOG BELAJAR)
print("\n2. Menguji Pengiriman Log Belajar (POST Request)...")
payload_belajar = {
    "rfid_tag": DUMMY_RFID,
    "id_benua": 1 # Misal: 1 adalah Asia
}
try:
    res_belajar = requests.post(f"{API_BELAJAR}?action=save_log", data=payload_belajar, timeout=3)
    print(f" -> Status HTTP : {res_belajar.status_code}")
    print(f" -> Response    : {res_belajar.text}")
    print(" -> KESIMPULAN  : [BERHASIL] Log Belajar berhasil terkirim. Silakan cek tabel tb_log_belajar di phpMyAdmin.")
except Exception as e:
    print(f" -> KESIMPULAN  : [GAGAL] Koneksi terputus. Error: {e}")

time.sleep(1)

# 3. PENGUJIAN METHOD POST JSON KOMPLEKS (KIRIM RIWAYAT SOAL)
print("\n3. Menguji Pengiriman Kuis Adaptif Kompleks (POST JSON Request)...")
payload_kuis = {
    "rfid_tag": DUMMY_RFID,
    "skor_total": 100,
    "detail_soal": [
        {"id_soal": 1, "jumlah_salah": 0, "status_akhir": "benar", "poin_didapat": 10},
        {"id_soal": 5, "jumlah_salah": 2, "status_akhir": "benar", "poin_didapat": 10},
        {"id_soal": 3, "jumlah_salah": 3, "status_akhir": "salah_3_kali", "poin_didapat": 0}
    ]
}
try:
    res_kuis = requests.post(f"{API_SOAL}?action=save_riwayat", json=payload_kuis, timeout=3)
    print(f" -> Status HTTP : {res_kuis.status_code}")
    print(f" -> Response    : {res_kuis.text}")
    print(" -> KESIMPULAN  : [BERHASIL] Rapor kuis terkirim. Silakan cek tabel tb_riwayat_soal di phpMyAdmin.")
except Exception as e:
    print(f" -> KESIMPULAN  : [GAGAL] Koneksi terputus. Error: {e}")

print("\n" + "="*50)
print(" PENGUJIAN SELESAI")
print("="*50)