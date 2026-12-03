#!/usr/bin/env python3

import RPi.GPIO as GPIO
from mfrc522 import SimpleMFRC522
import time
GPIO.setwarnings(False)
reader = SimpleMFRC522()

print("Program pembaca RFID")
print("Tempelkan kartu / tag ke reader untuk membaca.")
print("Tekan CTRL + C untuk keluar.\n")

try:
    while True:
        print("Menunggu kartu...")
        id, text = reader.read()
        print("===================================")
        print("ID Tag   :", id)
        print("===================================\n")

        # jeda sedikit supaya tidak kebaca berkali-kali sangat cepat
        time.sleep(1)

except KeyboardInterrupt:
    print("\nDihentikan oleh user.")

except Exception as e:
    print("Terjadi error:", e)

finally:
    GPIO.cleanup()
    print("GPIO dibersihkan. Program selesai.")
GPIO.cleanup()