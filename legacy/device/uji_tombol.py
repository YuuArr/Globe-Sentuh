#!/usr/bin/env python3
import RPi.GPIO as GPIO
import time

# Definisi PIN sesuai rangkaian Anda
BTN_LEARN = 12
BTN_QUIZ = 17
BTN_POWER = 24

# Setup GPIO
GPIO.setwarnings(False)
GPIO.setmode(GPIO.BCM)

# Setup pin sebagai input dengan Internal Pull-Up Resistor
GPIO.setup(BTN_LEARN, GPIO.IN, pull_up_down=GPIO.PUD_UP)
GPIO.setup(BTN_QUIZ, GPIO.IN, pull_up_down=GPIO.PUD_UP)
GPIO.setup(BTN_POWER, GPIO.IN, pull_up_down=GPIO.PUD_UP)

# === CALLBACK UNTUK TOMBOL MODE ===
def callback_mode_belajar(channel):
    print("[UJI BERHASIL] Tombol Mode Belajar (GPIO 12) berhasil ditekan.")

def callback_mode_kuis(channel):
    print("[UJI BERHASIL] Tombol Mode Kuis (GPIO 17) berhasil ditekan.")

# === CALLBACK UNTUK TOMBOL POWER (MULTI-FUNGSI) ===
def callback_power(channel):
    waktu_mulai = time.time()
    tombol_dilepas = False
    
    # Loop maksimal 3 detik untuk mengecek apakah tombol dilepas
    while (time.time() - waktu_mulai) < 3.0:
        if GPIO.input(BTN_POWER) == GPIO.HIGH: # Jika tombol dilepas (HIGH)
            time.sleep(0.05) # Jeda debounce 50ms
            if GPIO.input(BTN_POWER) == GPIO.HIGH:
                tombol_dilepas = True
                break
        time.sleep(0.1)

    # Hitung durasi tahanan tombol
    durasi = time.time() - waktu_mulai

    # Evaluasi hasil berdasarkan durasi
    if not tombol_dilepas and durasi >= 3.0:
        print(f"[UJI BERHASIL] Tombol ditahan {durasi:.2f} detik -> SIMULASI: Perintah REBOOT dieksekusi.")
    elif tombol_dilepas and 0.1 <= durasi < 3.0:
        print(f"[UJI BERHASIL] Tombol dilepas pada {durasi:.2f} detik -> SIMULASI: Perintah SHUTDOWN dieksekusi.")
    else:
        print(f"[UJI BERHASIL] Durasi sangat cepat ({durasi:.2f} dtk) -> SIMULASI: Diabaikan (Anti-bouncing bekerja).")

# === MENDAFTARKAN INTERUPSI (EVENT DETECT) ===
# bouncetime=300 mencegah tombol terbaca dua kali dalam 300ms
GPIO.add_event_detect(BTN_LEARN, GPIO.FALLING, callback=callback_mode_belajar, bouncetime=300)
GPIO.add_event_detect(BTN_QUIZ, GPIO.FALLING, callback=callback_mode_kuis, bouncetime=300)
GPIO.add_event_detect(BTN_POWER, GPIO.FALLING, callback=callback_power, bouncetime=300)

print("="*50)
print("   PENGUJIAN MODULAR PUSH BUTTON (BAB 4)")
print("="*50)
print("Silakan tekan tombol-tombol pada perangkat Anda.")
print("- Tekan tombol Mode Belajar (GPIO 12)")
print("- Tekan tombol Mode Kuis (GPIO 17)")
print("- Uji tombol Power (GPIO 24) dengan 3 cara:")
print("  1. Senggol dengan sangat cepat (Noise)")
print("  2. Tekan biasa 1-2 detik lalu lepas (Shutdown)")
print("  3. Tahan penuh selama 3 detik (Reboot)")
print("\nTekan CTRL+C untuk mengakhiri pengujian.\n")

try:
    # Loop kosong agar program tetap berjalan menunggu interupsi tombol
    while True:
        time.sleep(1)
except KeyboardInterrupt:
    print("\n[SISTEM] Pengujian dihentikan oleh pengguna.")
finally:
    GPIO.cleanup()