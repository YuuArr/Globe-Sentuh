# Changelog

## v2.0 — refactor for the portfolio (after the thesis)

Added
- `device/`: the thesis program `probe14.py` rewritten as a Python package with
  hardware interfaces, Raspberry Pi drivers, a keyboard **simulation mode**
  (`--simulate`, `--script`, `--seed`, `--fast`, `--audio`) and a pytest suite with
  fake hardware and a fake API.
- `docker-compose.yml`: web admin + API on PHP 8.2/Apache and MySQL 8.0, seeded with
  fictional demo data (`admin` / `demo123`, `guru` / `demo123`).
- `scripts/smoke_api.sh` and GitHub Actions CI (ruff, pytest, Docker smoke test).
- Documentation in `docs/`.

Changed vs thesis (`v1.0-skripsi`)
- **Audio cache bug fixed.** The thesis cached spoken phrases by key, and three
  different sentences shared the key `tap_rfid`, so after the first one was cached
  the device could say the wrong sentence. Each phrase now has its own key.
- **Empty level fallback.** If a difficulty level has no questions, the quiz uses the
  nearest level that has questions (easier first) instead of crashing.
- **Orphan questions dropped.** Questions whose continent is not in the continent
  list are ignored instead of crashing the quiz.
- **Database schema completed.** `tb_guru.role`, `tb_soal.status_led` (default `on`)
  and `tb_kelas` were used by the PHP and the device but missing from the exported
  SQL; `database/init/02_upgrade.sql` adds them.
- **SQL injection fixed in the device API and login.** `api_belajar.php`,
  `api_cek_siswa.php`, `api_scan.php`, `api_soal.php` and `login.php` use prepared
  statements.
- **Passwords hashed.** Teacher passwords are stored with `password_hash` and checked
  with `password_verify` (the thesis stored and compared plain text).
- **Configuration from the environment.** DB credentials (`DB_HOST`, `DB_USER`,
  `DB_PASS`, `DB_NAME`) and the device's API URL (`GLOBE_API_URL`) are no longer
  hard-coded.
- **Login check restored on `siswa.php`** (it was commented out).
- **`api_scan.php` no longer starts a Python script with `exec`**; card reading
  is done only by the device program, as in the normal flow.
- Question selection sorts the candidates before the random pick, so `--seed` gives
  a repeatable quiz; the choice is still uniformly random over the same questions.

Smaller behaviour differences
- Startup failure (server unreachable or a non-`success` reply for continents or
  questions) now exits with status code 1; the thesis exited with 0, and continued
  with partial data when a reply was not `success`.
- If sending a newly registered card to the web fails, the error is logged and the
  device keeps polling; the thesis went on to read the card as a student card.
- An empty speech result never counts as a correct voice answer, even for a question
  with an empty keyword.
- Learn mode handles one touched sensor per poll (0.1 s); the thesis handled every
  sensor touched in the same poll, one after the other.
- `api_soal.php?action=save_riwayat` rejects a body without `skor_total`.
- All cached audio files are named `instruksi_<key>.mp3` (thesis: `materi_<id>.mp3` and
  `soal_teks_<id>.mp3` for descriptions and questions).

Known limitations
- The refactored Raspberry Pi driver has not been run on the physical globe.
- Web admin security is thesis-level (see README "Known limitations"): SQL built
  with escaping, output not always escaped (a reflected XSS in `kelas.php`), delete
  actions are GET links without CSRF protection, and the device API has no
  authentication.
- Spoken text is cached per key; after editing a description, or giving a card to
  another student, clear `/tmp/instruksi_*.mp3` on the Pi.
- Voice answers need internet (Google Speech Recognition).

## v1.0-skripsi — thesis version (2026)

The code as field-tested at SDN Kencana Indah 02, kept in `legacy/`. Only
credentials and personal data were removed.
