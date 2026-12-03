#!/usr/bin/env python3
from gtts import gTTS
import os
import pygame
import time

# Inisialisasi mixer
pygame.mixer.init()

def play_tts_test(text, filename):
    print(f"\n--- Memulai Tes Audio ---")
    
    # Hitung jumlah kata
    jumlah_kata = len(text.split())
    print(f"[METRIK] Jumlah Kata: {jumlah_kata} kata")
    
    start_time = time.time()
    
    # Cek cache
    if not os.path.exists(filename):
        print(f"[STATUS] Data baru: Konversi teks ke audio...")
        tts = gTTS(text=text, lang='id')
        tts.save(filename)
        status = "Konversi Baru"
    else:
        print(f"[STATUS] Data cache: Menggunakan file lama...")
        status = "Dari Cache"
        
    # Memutar audio
    pygame.mixer.music.load(filename)
    pygame.mixer.music.play()
    while pygame.mixer.music.get_busy():
        time.sleep(0.1)
        
    end_time = time.time()
    durasi_total = end_time - start_time
    
    # Hitung kata per detik (WPS)
    # WPS = Jumlah Kata / Durasi
    wps = jumlah_kata / durasi_total if durasi_total > 0 else 0
    
    print(f"[HASIL] Durasi total: {durasi_total:.2f} detik")
    print(f"[HASIL] Kecepatan: {wps:.2f} kata/detik")
    print(f"[METODE] {status}")

# TEST CASE
test_text = "buahlil"
test_file = "/tmp/uji_suara.mp3"

# Percobaan 1: Data Baru (Hapus cache dulu)
if os.path.exists(test_file): os.remove(test_file)
print("Percobaan 1 (Tanpa Cache):")
play_tts_test(test_text, test_file)

# Percobaan 2: Data dari Cache
print("\nPercobaan 2 (Menggunakan Cache):")
play_tts_test(test_text, test_file)