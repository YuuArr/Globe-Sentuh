# Thesis version (v1.0-skripsi)

This folder contains the code exactly as it ran during the thesis field test
at SDN Kencana Indah 02 (2026), with only two kinds of changes:

- Database credentials in `web/koneksi.php` were replaced with `CHANGE_ME`.
- All personal data (students, teachers, activity logs, RFID card IDs) was
  removed from `web/globef.sql`. Continent material and the question bank
  are kept.

| Path | What it is |
|------|------------|
| `device/probe14.py` | Main Raspberry Pi 4 program (RFID login, learning mode, adaptive quiz) |
| `device/uji_*.py` | Module test scripts used for the thesis test chapter (RFID, touch/LED, buttons, TTS, database) |
| `web/*.php` | Teacher admin panel and the JSON API used by the device |
| `web/globef.sql` | MySQL schema + learning content |

Known gap: the PHP code reads columns `role` (`tb_guru`) and `status_led`
(`tb_soal`) that are not in this SQL export. The dockerised version in the
main project adds them.
