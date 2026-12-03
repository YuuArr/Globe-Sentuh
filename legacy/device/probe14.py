#!/usr/bin/env python3
import RPi.GPIO as GPIO
from mfrc522 import SimpleMFRC522
import time
import random
import speech_recognition as sr
import pygame
from gtts import gTTS
import os
import requests
import json
import subprocess # Tambahan untuk mengeksekusi perintah sistem (reboot/shutdown)

# === PINDAHKAN KE SINI (Harus dipanggil sebelum SimpleMFRC522) ===
GPIO.setwarnings(False)
GPIO.setmode(GPIO.BCM)
GPIO.setup(25, GPIO.OUT)
GPIO.output(25, GPIO.HIGH)
reader = SimpleMFRC522()

# =============== KONFIGURASI UMUM ===============
API_BASE_URL = "http://localhost/globe3" 
API_BELAJAR = f"{API_BASE_URL}/api_belajar.php"
API_SOAL = f"{API_BASE_URL}/api_soal.php"
API_CEK_SISWA = f"{API_BASE_URL}/api_cek_siswa.php" 
API_SCAN = f"{API_BASE_URL}/api_scan.php" 

# =============== VARIABEL GLOBAL DINAMIS ===============
materi_db = {}       
soal_db = {1:[], 2:[], 3:[]} 
sensor_pins = []     
led_pins = []        

button_mode_learn = 12
button_mode_quiz  = 17

# Hanya pakai 1 pin untuk Power/Reset
PIN_TOMBOL_POWER = 24

current_uid_tag = None
mode = "menunggu"

# =============== SETUP AUDIO ===============
pygame.mixer.init()

def play_tts(text, filename):
    try:
        if not os.path.exists(filename):
            print(f"[DEBUG AUDIO] Membuat file TTS baru: {filename}")
            tts = gTTS(text=text, lang='id')
            tts.save(filename)
        pygame.mixer.music.load(filename)
        pygame.mixer.music.play()
        while pygame.mixer.music.get_busy():
            pygame.time.Clock().tick(10)
    except Exception as e:
        print(f"[DEBUG ERROR] Gagal memutar TTS: {e}")

def speak_instruction(key, fallback_text):
    temp_file = f"/tmp/instruksi_{key}.mp3"
    play_tts(fallback_text, temp_file)

# =============== SETUP HARDWARE MULTI-FUNGSI =================
def fungsi_power(channel):
    print("\n[DEBUG SYSTEM] Tombol Daya (Power/Reset) Ditekan...")
    waktu_mulai = time.time()
    tombol_dilepas = False
    
    # Kita batasi loop pengecekan maksimal 3 detik
    while (time.time() - waktu_mulai) < 3.0:
        # Cek apakah tombol dilepas (Status menjadi HIGH karena ada Pull-Up)
        if GPIO.input(PIN_TOMBOL_POWER) == GPIO.HIGH:
            time.sleep(0.05) # Tunggu 50ms untuk konfirmasi (Anti-Bouncing)
            
            # Jika setelah 50ms masih HIGH, berarti benar-benar dilepas
            if GPIO.input(PIN_TOMBOL_POWER) == GPIO.HIGH:
                tombol_dilepas = True
                break # Keluar dari loop pengecekan
                
        time.sleep(0.1) # Jeda kecil agar CPU Raspberry Pi tidak overheat
            
    # Menghitung total durasi tombol ditekan
    durasi = time.time() - waktu_mulai
    
    # --- 1. LOGIKA REBOOT (Jika ditahan penuh 3 detik dan TIDAK terlepas) ---
    if not tombol_dilepas and durasi >= 3.0:
        print("[DEBUG SYSTEM] Tombol ditahan >= 3 detik. REBOOT Raspberry Pi!")
        speak_instruction("reboot_sistem", "Sistem akan dimuat ulang. Harap tunggu.")
        time.sleep(1) # Beri waktu cadangan agar suara selesai
        
        all_led_off() 
        subprocess.run(["sudo", "reboot"])

    # --- 2. LOGIKA SHUTDOWN (Jika dilepas sebelum 3 detik, tapi lebih lama dari 0.1 detik) ---
    elif tombol_dilepas and 0.1 <= durasi < 3.0:
        print(f"[DEBUG SYSTEM] Tombol dilepas dalam {durasi:.1f} detik. SHUTDOWN Raspberry Pi!")
        speak_instruction("shutdown_sistem", "Sistem Smart Globe dimatikan. Sampai jumpa.")
        time.sleep(1) # Beri waktu cadangan agar suara selesai
        
        all_led_off()
        subprocess.run(["sudo", "shutdown", "-h", "now"])

    # --- 3. LOGIKA PENGAMANAN (Jika tombol tidak sengaja tersenggol sangat cepat) ---
    else:
        print("[DEBUG SYSTEM] Tekanan terlalu cepat (noise atau kesenggol), diabaikan.")

# =============== SETUP DATABASE & GPIO ===============
def load_data_from_db():
    global materi_db, soal_db, sensor_pins, led_pins
    print("[DEBUG DB] Mendownload data dari Database...")
    
    try:
        res_materi = requests.get(f"{API_BELAJAR}?action=get_materi", timeout=5).json()
        if res_materi['status'] == 'success':
            for m in res_materi['data']:
                pin_s = int(m['pin_sensor'])
                pin_l = int(m['pin_led'])
                materi_db[pin_s] = {
                    "id_benua": int(m['id_benua']),
                    "nama_benua": m['nama_benua'],
                    "pin_led": pin_l,
                    "deskripsi": m['deskripsi']
                }
                sensor_pins.append(pin_s)
                led_pins.append(pin_l)
        
        for lvl in [1, 2, 3]:
            res_soal = requests.get(f"{API_SOAL}?action=get_soal&level={lvl}&limit=100", timeout=5).json()
            if res_soal['status'] == 'success':
                soal_db[lvl] = res_soal['data']
                
        print(f"[DEBUG DB] Berhasil memuat {len(materi_db)} Benua dan {sum(len(v) for v in soal_db.values())} Soal.")
        return True
    except Exception as e:
        print(f"[DEBUG ERROR] GAGAL terhubung ke database: {e}")
        return False

def setup_gpio():
    GPIO.setup(button_mode_learn, GPIO.IN, pull_up_down=GPIO.PUD_UP)
    GPIO.setup(button_mode_quiz, GPIO.IN, pull_up_down=GPIO.PUD_UP)
    
    # Setup Tombol Multi-Fungsi (Shutdown / Reset)
    GPIO.setup(PIN_TOMBOL_POWER, GPIO.IN, pull_up_down=GPIO.PUD_UP)
    GPIO.add_event_detect(PIN_TOMBOL_POWER, GPIO.FALLING, callback=fungsi_power, bouncetime=300)
    
    for pin in sensor_pins:
        GPIO.setup(pin, GPIO.IN, pull_up_down=GPIO.PUD_UP)
    for led in led_pins:
        GPIO.setup(led, GPIO.OUT)
        GPIO.output(led, GPIO.LOW)
    print("[DEBUG GPIO] Setup GPIO Dinamis Selesai.")

def all_led_off():
    for led in led_pins:
        try:
            GPIO.output(led, GPIO.LOW)
        except: pass

def flash_led(led_pin, duration=0.5):
    GPIO.output(led_pin, GPIO.HIGH)
    time.sleep(duration)
    GPIO.output(led_pin, GPIO.LOW)

# =============== FUNGSI MIKROFON ===============
def recognize_speech(timeout=4, phrase_time_limit=4):
    r = sr.Recognizer()
    try:
        with sr.Microphone() as source:
            r.adjust_for_ambient_noise(source, duration=0.5)
            print("[DEBUG MIC] Mic aktif, mendengarkan suara...")
            audio = r.listen(source, timeout=timeout, phrase_time_limit=phrase_time_limit)
            text = r.recognize_google(audio, language="id-ID")
            print(f"[DEBUG MIC] Suara terdeteksi: '{text}'")
            return text.lower()
    except Exception as e:
        print(f"[DEBUG MIC ERROR] Mic error/timeout: {e}")
        return ""

# =============== ALUR: MODE BELAJAR ===============
def mode_belajar():
    global mode, current_uid_tag
    mode = "belajar"
    print("[DEBUG SYSTEM] Memasuki Mode Belajar")
    speak_instruction("start_belajar", "Mode belajar aktif. Silakan sentuh benua pada globe untuk mendengarkan penjelasan.")

    while mode == "belajar":
        # Cek apakah ada sensor yang disentuh
        for pin_s in sensor_pins:
            if GPIO.input(pin_s):
                data_benua = materi_db[pin_s]
                print(f"[DEBUG BELAJAR] Sensor Pin {pin_s} disentuh -> {data_benua['nama_benua']}")
                
                GPIO.output(data_benua['pin_led'], GPIO.HIGH)
                
                file_tts = f"/tmp/materi_{data_benua['id_benua']}.mp3"
                play_tts(data_benua['deskripsi'], file_tts)
                
                GPIO.output(data_benua['pin_led'], GPIO.LOW)
                
                payload = {"rfid_tag": current_uid_tag, "id_benua": data_benua['id_benua']}
                try:
                    requests.post(f"{API_BELAJAR}?action=save_log", data=payload, timeout=3)
                    print("[DEBUG DB] Log belajar berhasil dikirim.")
                except: 
                    print("[DEBUG ERROR] Gagal kirim log belajar.")
                
                time.sleep(1) # Jeda antar sentuhan

        # JIKA tombol biru ditekan di tengah mode belajar -> Pindah ke Soal
        if GPIO.input(button_mode_quiz) == GPIO.LOW:
            print("[DEBUG SYSTEM] Tombol pindah ke Mode Soal ditekan.")
            speak_instruction("pindah", "Keluar dari mode belajar.")
            mode = "selesai"
            break
        time.sleep(0.1)

# =============== ALUR: MODE SOAL ADAPTIF ===============
def mode_soal():
    global mode, current_uid_tag
    mode = "soal"
    print("[DEBUG SYSTEM] Memasuki Mode Soal Adaptif")
    
    current_level = 1 
    skor_total = 0
    detail_soal_log = []
    soal_terjawab = [] 
    
    speak_instruction("start_soal", "Mode soal adaptif aktif. Mari kita mulai.")

    for i in range(1, 11): # Loop 10 Soal
        print(f"\n[DEBUG SOAL] === Memulai Soal Nomor {i} | Level Adaptif Saat Ini: {current_level} ===")
        
        soal_tersedia = [s for s in soal_db[current_level] if int(s['id_soal']) not in soal_terjawab]
        
        if not soal_tersedia:
            print(f"[DEBUG WARNING] Soal unik di level {current_level} habis. Menggunakan kembali soal yang ada.")
            soal_tersedia = soal_db[current_level]
            
        soal_terpilih = random.choice(soal_tersedia)
        id_soal = int(soal_terpilih['id_soal'])
        soal_terjawab.append(id_soal) 
        
        tipe = soal_terpilih['tipe_jawaban']
        kunci_suara = str(soal_terpilih['kunci_jawaban_suara']).lower()
        id_benua_jawaban = int(soal_terpilih['id_benua'])
        status_led = soal_terpilih.get('status_led', 'on') # <--- AMBIL STATUS LED DARI DATABASE
        
        print(f"[DEBUG SOAL] ID Soal Terpilih: {id_soal} | Tipe: {tipe} | Kunci DB: {kunci_suara if tipe=='suara' else 'Sensor '+str(id_benua_jawaban)}")

        target_pin_sensor = next((pin for pin, info in materi_db.items() if info["id_benua"] == id_benua_jawaban), None)
        target_pin_led = materi_db[target_pin_sensor]['pin_led']

        speak_instruction(f"nomor_soal_{i}", f"Soal nomor {i}.")
        file_soal = f"/tmp/soal_teks_{id_soal}.mp3"
        play_tts(soal_terpilih['teks_soal'], file_soal)

        attempts = 0
        benar = False

        while attempts < 3 and not benar:
            attempts += 1
            print(f"[DEBUG JAWAB] Menunggu jawaban... (Percobaan {attempts}/3)")
            
            if tipe == 'suara':
                if attempts == 1:
                    speak_instruction("inst_suara", "Jawab menggunakan suara setelah nada.")
                
                jawaban = recognize_speech()
                if kunci_suara in jawaban:
                    print("[DEBUG EVALUASI] Kata kunci ditemukan dalam suara!")
                    benar = True
                else:
                    print(f"[DEBUG EVALUASI] Kata '{kunci_suara}' TIDAK ditemukan pada '{jawaban}'")
                
            else:
                if attempts == 1:
                    speak_instruction("inst_sentuh", "Sentuh benua yang benar pada globe.")
                
                waktu_mulai = time.time()
                pin_dijawab = None
                while (time.time() - waktu_mulai) < 10: 
                    for pin in sensor_pins:
                        if GPIO.input(pin):
                            pin_dijawab = pin
                            break
                    if pin_dijawab: break
                    time.sleep(0.1)
                
                if pin_dijawab:
                    print(f"[DEBUG EVALUASI] Siswa menyentuh PIN {pin_dijawab}. (Target yang benar: {target_pin_sensor})")
                else:
                    print("[DEBUG EVALUASI] Waktu habis, tidak ada sentuhan.")

                if pin_dijawab == target_pin_sensor:
                    benar = True

            if benar:
                skor_total += 10
                print("[DEBUG HASIL] -> STATUS: BENAR")
                speak_instruction("benar", "Jawaban Anda Benar!")
                
                # SENSOR LED COCOK DI SINI: Hanya berkedip jika diijinkan database
                if status_led == 'on':
                    flash_led(target_pin_led, 2)
            else:
                print("[DEBUG HASIL] -> STATUS: SALAH")
                if attempts < 3:
                    speak_instruction("salah_coba", "Jawaban salah, silakan coba lagi.")
                else:
                    if tipe == 'suara':
                        teks_kunci_asli = kunci_suara.title() 
                    else:
                        teks_kunci_asli = soal_terpilih['nama_benua']
                    
                    print(f"[DEBUG HASIL] Gagal 3x. Menyebutkan kunci: {teks_kunci_asli}")
                    speak_instruction(f"salah_habis_{id_soal}", f"Kesempatan habis. Jawaban yang benar adalah {teks_kunci_asli}.")
                    
                    # SENSOR LED COCOK DI SINI: Hanya berkedip jika diijinkan database
                    if status_led == 'on':
                        flash_led(target_pin_led, 3)

        detail_soal_log.append({
            "id_soal": id_soal,
            "jumlah_salah": attempts - 1 if benar else 3,
            "status_akhir": "benar" if benar else "salah_3_kali",
            "poin_didapat": 10 if benar else 0
        })

        if benar and current_level < 3:
            current_level += 1
            print(f"[DEBUG ADAPTIF] Naik ke level {current_level}")
        elif not benar and current_level > 1:
            current_level -= 1
            print(f"[DEBUG ADAPTIF] Turun ke level {current_level}")

    # ==============================================================
    # AKHIR SESI SOAL -> Kirim Database & Reset Identitas Siswa
    # ==============================================================
    print(f"\n[DEBUG SESI KUIS] Kuis selesai. Skor Total: {skor_total}/100")
    speak_instruction(f"selesai_{skor_total}", f"Kuis selesai. Total skor Anda adalah {skor_total}.")
    
    payload = {
        "rfid_tag": current_uid_tag,
        "skor_total": skor_total,
        "detail_soal": detail_soal_log
    }
    try:
        requests.post(f"{API_SOAL}?action=save_riwayat", json=payload, timeout=5)
        print("[DEBUG DB] Data riwayat berhasil dikirim ke database.")
    except Exception as e:
        print(f"[DEBUG ERROR] Gagal mengirim riwayat ke DB: {e}")

    # Ubah mode menjadi "selesai" agar kembali ke tap RFID
    mode = "selesai" 

# =============== PROGRAM UTAMA (DIPERBARUI DENGAN WEB ADMIN) ===============
def wait_for_card():
    global current_uid_tag
    speak_instruction("tap_rfid", "Sistem siap. Silakan tempelkan kartu identitas Anda.")
    print("\n[DEBUG] Menunggu Scan RFID (Dan mengecek request Web Admin)...")
    
    while True:
        # -------------------------------------------------------------
        # TUGAS 1: CEK REQUEST DARI WEB ADMIN (PENDAFTARAN SISWA)
        # -------------------------------------------------------------
        try:
            # Polling cepat ke database dengan timeout 1 detik
            response_web = requests.get(f"{API_SCAN}?action=cek_status", timeout=1).json()
            if response_web.get('status') == 'menunggu':
                print("\n[DEBUG WEB] Permintaan pendaftaran kartu dari Web Admin masuk!")
                speak_instruction("mode_admin", "Mode pendaftaran admin aktif. Silakan tempelkan kartu baru.")
                
                # Tunggu kartu ditap khusus untuk web (menggunakan blocking read)
                id_tag, text = reader.read()
                print(f"[DEBUG WEB] Kartu baru terbaca: {id_tag}")
                
                # Kirim data kartu kembali ke web PHP
                requests.post(f"{API_SCAN}?action=simpan_kartu", json={"rfid_tag": str(id_tag)}, timeout=3)
                speak_instruction("admin_sukses", "Kartu berhasil didaftarkan ke sistem.")
                
                time.sleep(1)
                speak_instruction("tap_rfid", "Sistem kembali siap. Silakan tempelkan kartu identitas Anda.")
                continue # Ulangi loop dari awal agar tidak masuk ke login siswa
        except Exception as e:
            pass # Abaikan jika tidak ada request dari web

        # -------------------------------------------------------------
        # TUGAS 2: CEK KARTU UNTUK BERMAIN (MODE NON-BLOCKING)
        # -------------------------------------------------------------
        # Kita gunakan read_id_no_block agar program tidak 'nyangkut' dan tetap bisa mengecek web
        id_tag = reader.read_id_no_block()
        
        if id_tag:
            scanned_uid = str(id_tag)
            print(f"\n[DEBUG] Kartu Diterima ID: {scanned_uid}")
            
            # CEK KE DATABASE PHP
            print("[DEBUG] Memeriksa identitas ke database...")
            try:
                response = requests.get(f"{API_CEK_SISWA}?rfid={scanned_uid}", timeout=5).json()
                
                if response.get('status') == 'terdaftar':
                    nama_siswa = response.get('nama_siswa')
                    print(f"[DEBUG] Akses Diterima. Siswa: {nama_siswa}")
                    current_uid_tag = scanned_uid
                    
                    speak_instruction(f"sapa_{scanned_uid}", f"Identitas dikenali. Selamat datang, {nama_siswa}. Tekan tombol biru untuk belajar, atau tombol merah untuk ujian.")
                    return # Keluar dari fungsi ini, masuk ke loop main()
                
                else:
                    print("[DEBUG] Akses Ditolak. RFID tidak terdaftar di database.")
                    speak_instruction("rfid_tidak_dikenal", "Identitas tidak dikenali. Silakan hubungi guru untuk mendaftarkan kartu Anda.")
                    time.sleep(2) 
                    speak_instruction("tap_rfid", "Silakan tempelkan kartu identitas Anda.")
                    
            except requests.exceptions.RequestException as e:
                print(f"[DEBUG ERROR] Gagal menghubungi server PHP: {e}")
                speak_instruction("error_koneksi", "Gagal menghubungi server. Periksa koneksi jaringan.")
                time.sleep(2)
        
        # Beri jeda kecil agar CPU Raspberry Pi tidak overheat
        time.sleep(0.5)

def main():
    global mode, current_uid_tag
    print("="*40)
    print("STARTING SMART GLOBE SYSTEM...")
    print("="*40)
    
    # Inisialisasi: Tarik data dari Database sebelum memulai
    if not load_data_from_db():
        speak_instruction("error_db", "Gagal terhubung ke server database. Periksa koneksi internet.")
        return
        
    setup_gpio()

    try:
        while True:
            # 1. Pastikan tag kosong setiap kali siklus baru dimulai
            current_uid_tag = None
            
            # 2. Tunggu kartu masuk
            wait_for_card()
            mode = "menunggu"
            
            # 3. Tunggu siswa menekan salah satu tombol
            while mode == "menunggu":
                if GPIO.input(button_mode_learn) == GPIO.LOW:
                    mode_belajar()
                    
                elif GPIO.input(button_mode_quiz) == GPIO.LOW:
                    mode_soal()
                    if mode == "selesai":
                        break
                        
                time.sleep(0.1)
                
            # Setelah break, sistem akan jeda sebentar lalu mengulang dari awal
            time.sleep(1)

    except KeyboardInterrupt:
        GPIO.cleanup()
        print("\n[DEBUG SYSTEM] Dihentikan oleh user.")
    finally:
        all_led_off()
        GPIO.cleanup()
        pygame.mixer.quit()

if __name__ == "__main__":
    main()

