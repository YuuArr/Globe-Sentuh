"""Spoken phrases (Bahasa Indonesia), copied verbatim from the thesis program.

The key doubles as the name of the cached audio file, so every distinct text
must have its own key.
"""

PHRASES: dict[str, str] = {
    "tap_rfid": "Sistem siap. Silakan tempelkan kartu identitas Anda.",
    "tap_rfid_kembali": "Sistem kembali siap. Silakan tempelkan kartu identitas Anda.",
    "tap_rfid_ulang": "Silakan tempelkan kartu identitas Anda.",
    "mode_admin": "Mode pendaftaran admin aktif. Silakan tempelkan kartu baru.",
    "admin_sukses": "Kartu berhasil didaftarkan ke sistem.",
    "rfid_tidak_dikenal": (
        "Identitas tidak dikenali. Silakan hubungi guru untuk mendaftarkan kartu Anda."
    ),
    "error_koneksi": "Gagal menghubungi server. Periksa koneksi jaringan.",
    "error_db": "Gagal terhubung ke server database. Periksa koneksi internet.",
    "start_belajar": (
        "Mode belajar aktif. Silakan sentuh benua pada globe untuk mendengarkan penjelasan."
    ),
    "pindah": "Keluar dari mode belajar.",
    "start_soal": "Mode soal adaptif aktif. Mari kita mulai.",
    "inst_suara": "Jawab menggunakan suara setelah nada.",
    "inst_sentuh": "Sentuh benua yang benar pada globe.",
    "benar": "Jawaban Anda Benar!",
    "salah_coba": "Jawaban salah, silakan coba lagi.",
    "reboot_sistem": "Sistem akan dimuat ulang. Harap tunggu.",
    "shutdown_sistem": "Sistem Smart Globe dimatikan. Sampai jumpa.",
}


def greeting(name: str) -> str:
    return (
        f"Identitas dikenali. Selamat datang, {name}. "
        "Tekan tombol biru untuk belajar, atau tombol merah untuk ujian."
    )


def question_number(i: int) -> str:
    return f"Soal nomor {i}."


def reveal_answer(answer: str) -> str:
    return f"Kesempatan habis. Jawaban yang benar adalah {answer}."


def quiz_finished(score: int) -> str:
    return f"Kuis selesai. Total skor Anda adalah {score}."
