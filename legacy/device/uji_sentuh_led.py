#!/usr/bin/env python3
import RPi.GPIO as GPIO
import time

# === KONFIGURASI PIN ===
# Format: { Pin_Sensor : Pin_LED }
# Silakan ubah angka di bawah ini sesuai pin yang menempel di Raspberry Pi Anda
pemetaan_pin = {
    5: 20,  # Contoh: Sensor di GPIO 5, LED di GPIO 26 (Asia)
    6: 21,  # Contoh: Sensor di GPIO 6, LED di GPIO 16 (Eropa)
    13: 27,
    19: 22,
    26: 23,
    16: 18# Contoh: Sensor di GPIO 13, LED di GPIO 19 (Amerika)
}

# Setup GPIO
GPIO.setwarnings(False)
GPIO.setmode(GPIO.BCM)

# Inisialisasi status untuk mencegah spam teks di console
status_sebelumnya = {pin: False for pin in pemetaan_pin.keys()}

print("="*50)
print(" PENGUJIAN SENSOR SENTUH & LED (BAB 4)")
print("="*50)
print("Sistem siap. Silakan sentuh benua pada Globe.")
print("Tekan CTRL+C untuk mengakhiri pengujian.\n")

# Setup Pin Sensor dan LED
for pin_sensor, pin_led in pemetaan_pin.items():
    # Mengikuti setup PUD_UP seperti di program utama Anda
    GPIO.setup(pin_sensor, GPIO.IN, pull_up_down=GPIO.PUD_UP)
    
    # Setup LED sebagai OUTPUT dan pastikan dalam keadaan MATI di awal
    GPIO.setup(pin_led, GPIO.OUT)
    GPIO.output(pin_led, GPIO.LOW)

try:
    while True:
        # Lakukan pengecekan untuk setiap pasang sensor dan LED
        for pin_sensor, pin_led in pemetaan_pin.items():
            
            # Membaca nilai sensor
            status_sekarang = GPIO.input(pin_sensor)
            
            # Jika sensor disentuh (kondisi HIGH) dan sebelumnya tidak disentuh
            if status_sekarang and not status_sebelumnya[pin_sensor]:
                GPIO.output(pin_led, GPIO.HIGH) # Nyalakan LED
                print(f"[BERHASIL] Sensor (GPIO {pin_sensor}) disentuh -> LED (GPIO {pin_led}) MENYALA")
                status_sebelumnya[pin_sensor] = True
                
            # Jika jari dilepas (kondisi LOW) dan sebelumnya sedang disentuh
            elif not status_sekarang and status_sebelumnya[pin_sensor]:
                GPIO.output(pin_led, GPIO.LOW) # Matikan LED
                print(f"[BERHASIL] Sensor (GPIO {pin_sensor}) dilepas  -> LED (GPIO {pin_led}) MATI")
                status_sebelumnya[pin_sensor] = False
                
        time.sleep(0.05) # Jeda kecil untuk debouncing

except KeyboardInterrupt:
    print("\n[SISTEM] Pengujian dihentikan oleh pengguna.")

finally:
    # Selalu bersihkan GPIO saat keluar agar alat aman
    for pin_sensor, pin_led in pemetaan_pin.items():
        GPIO.output(pin_led, GPIO.LOW)
    GPIO.cleanup()