# Globe Sentuh — Touch Globe for Learning the Continents

[![CI](https://github.com/YuuArr/globe-sentuh/actions/workflows/ci.yml/badge.svg)](https://github.com/YuuArr/globe-sentuh/actions/workflows/ci.yml)
![Python 3.11+](https://img.shields.io/badge/python-3.11%2B-blue)
![Raspberry Pi 4](https://img.shields.io/badge/hardware-Raspberry%20Pi%204-c51a4a)
![License: MIT](https://img.shields.io/badge/license-MIT-green)

An interactive globe for grade-6 primary school students, built on a **Raspberry Pi 4**.
A student taps an RFID card, touches a continent to hear about it, and then takes a
spoken/touch quiz whose difficulty **adapts to each answer** (Dynamic Difficulty
Adjustment). Teachers follow progress in a PHP + MySQL web admin.

This was my undergraduate thesis (S.Kom., Sistem Komputer, Universitas Komputer
Indonesia, 2026). It was field-tested at **SDN Kencana Indah 02** and rated
**"Sangat Baik"** (very good): **92.14 %** by 7 teachers and **90.54 %** by 28 students.

> **You can run the whole system without the hardware.** A simulation mode replaces
> the touch sensors, LEDs, buttons, RFID reader and microphone with your keyboard,
> and talks to the real web API running in Docker. See [Quick start](#quick-start).

<p align="center">
  <img src="docs/images/mechanical-design.jpg" alt="Mechanical design: globe with six touch sensors and LEDs on a wooden base with RFID reader, speaker and buttons" width="720">
</p>

## Contents

- [The problem](#the-problem) · [How it works](#how-it-works) · [Hardware](#hardware)
- [Adaptive quiz](#adaptive-quiz) · [Field test](#field-test) · [Quick start](#quick-start)
- [Repository layout](#repository-layout) · [Engineering notes](#engineering-notes)
- [Known limitations](#known-limitations) · [Credits](#credits) · [Ringkasan (Bahasa Indonesia)](#ringkasan-bahasa-indonesia)

## The problem

Grade-6 students learn the location and characteristics of the six continents from
static maps and books, and quizzes give every student the same questions regardless of
ability. The thesis asked whether a touchable, talking globe with an adaptive quiz
helps — and whether teachers and students find it usable.

## How it works

<p align="center">
  <img src="docs/images/block-diagram.jpg" alt="Block diagram: microphone, six TTP223B touch sensors, MFRC522 RFID and three buttons into a Raspberry Pi 4; outputs to sound card and six LEDs; PHP and MySQL server" width="560">
</p>

1. **Identify** — the student taps an RFID card; the Pi looks the card up through the
   PHP API and greets the student by name.
2. **Learn mode** (blue button) — touching a continent lights its LED and reads its
   description aloud (Indonesian text-to-speech). Each touch is logged.
3. **Quiz mode** (red button) — 10 questions, each answered by **touching** a
   continent (10 s window) or by **voice** (speech recognition, keyword match).
   Up to 3 attempts per question, 10 points per correct answer. The score and every
   answer are saved for the teacher.
4. **Web admin** — teachers register students and RFID cards (the Pi reads the card on
   request from the browser), edit continent texts and the question bank, and view
   learning logs, quiz history and per-student statistics.

Details: [docs/architecture.md](docs/architecture.md) · API used by the device:
[docs/api.md](docs/api.md).

## Hardware

| Part | Role |
| --- | --- |
| Raspberry Pi 4 | runs the device program (Python) |
| 6 × TTP223B capacitive touch sensor | one per continent, under the globe surface |
| 6 × LED | one per continent, light up on touch / answer |
| MFRC522 (RC522) RFID reader | student identification |
| USB microphone | voice answers (Google Speech Recognition, `id-ID`) |
| Speaker (sound card) | narration via gTTS |
| 3 × push button | learn mode, quiz mode, power (short press = shut down, hold ≥ 3 s = reboot) |

Touch-sensor and LED GPIO pins are stored per continent in the database, so the
wiring can change without touching code.

## Adaptive quiz

The quiz starts at level 1 (easy). A correct answer moves the next question one level
up (max 3); a question failed after 3 attempts moves it one level down (min 1). Within
a level, questions are picked at random without repeats in the same session.

The pure rules live in [`device/globe_sentuh/adaptive.py`](device/globe_sentuh/adaptive.py)
and are unit-tested, including a replay of the 10-round DDA trace from the thesis
journal (Table 3.9). Full description and a worked example:
[docs/adaptive-algorithm.md](docs/adaptive-algorithm.md).

<details>
<summary>Flowchart from the thesis</summary>
<p align="center"><img src="docs/images/flowchart.jpg" alt="Thesis flowchart of the device program" width="500"></p>
</details>

## Field test

Conducted at SDN Kencana Indah 02 with grade-6 students and their teachers, using a
4-point Likert questionnaire (material fit, ease of use, understanding, interest,
usefulness for evaluation):

| Respondents | Score | Category |
| --- | --- | --- |
| 7 teachers | **92.14 %** | Sangat Baik (very good) |
| 28 students | **90.54 %** | Sangat Baik (very good) |

Functional tests on the device: RFID read 10/10 registered cards, all 6 touch sensors
responded through the globe surface, voice input worked up to 310 cm, 10/10 quiz
results reached the database. More in [docs/field-test.md](docs/field-test.md).

> `v1.0-skripsi` is the field-tested version; the refactored Raspberry Pi driver has
> not been re-verified on hardware since the thesis.

## Quick start

Requirements: Docker (with Compose) and Python 3.11+.

```bash
git clone https://github.com/YuuArr/globe-sentuh.git
cd globe-sentuh
docker compose up -d --wait          # web admin + API + MySQL with demo data
```

Web admin: <http://localhost:8080/globe3/login.php> — log in as **admin / demo123**
(or **guru / demo123** for a teacher account). All data is fictional.

Run the globe in simulation mode:

```bash
cd device
python -m venv .venv && . .venv/bin/activate   # Windows: .venv\Scripts\activate
pip install -e .
python -m globe_sentuh --simulate
```

Then type commands:

| Command | Does |
| --- | --- |
| `tap 100000000001` | tap a demo student card (`100000000001` … `100000000006`) |
| `b` / `m` | blue button (learn) / red button (quiz, also leaves learn mode) |
| `1` … `6` | touch a continent (the legend is printed at start) |
| `say asia` | speak an answer |
| `quit` | stop |

`--fast` skips real waiting, so use it only with `--script`: interactively it makes
the 10-second touch window pass at once. Or replay a whole scripted session (learn mode, then a 10-question quiz scoring 90):

```bash
python -m globe_sentuh --simulate --fast --seed 7 --script examples/demo.txt
```

```text
[SUARA] Identitas dikenali. Selamat datang, Siswa Demo Satu. Tekan tombol biru untuk belajar, ...
[SUARA] Mode soal adaptif aktif. Mari kita mulai.
[SUARA] Soal nomor 3.
[SUARA] Apa alasan Benua Amerika memiliki banyak jenis iklim.
[SUARA] Jawab menggunakan suara setelah nada.
[MIC] menunggu jawaban suara... (ketik: say <jawaban>)
[SUARA] Jawaban salah, silakan coba lagi.
[MIC] menunggu jawaban suara... (ketik: say <jawaban>)
[SUARA] Jawaban Anda Benar!
[LED] Amerika NYALA
[LED] Amerika PADAM
...
[SUARA] Kuis selesai. Total skor Anda adalah 90.
```

The result then shows up in the web admin:

| Dashboard | Quiz history |
| --- | --- |
| ![Dashboard with demo students](docs/images/admin-dashboard.png) | ![Quiz score chart and history](docs/images/admin-log-soal.png) |
| **Students and RFID cards** | **Question bank** |
| ![Student list with demo RFID cards](docs/images/admin-siswa.png) | ![Question bank form](docs/images/admin-soal.png) |

Options: `--audio` speaks through your speakers with gTTS (`pip install gTTS pygame`
first), `--api-url URL` points at another server, `-v` shows debug logs.
On a Raspberry Pi, install with `pip install -e '.[rpi]'` and run `python -m globe_sentuh`.

Development:

```bash
pip install -e '.[dev]'
ruff check . && pytest -q                  # in device/
./scripts/smoke_api.sh                     # in the repo root, with docker compose up
```

## Repository layout

```text
device/                  Python package for the Raspberry Pi (refactored)
  globe_sentuh/
    adaptive.py          DDA level rules + question selection (pure, tested)
    session.py           card / learn / quiz flows, hardware-agnostic
    api_client.py        HTTP calls to the PHP API
    hardware/base.py     interfaces: touch, LEDs, buttons, RFID, mic, speaker, clock
    hardware/rpi.py      RPi.GPIO, MFRC522, SpeechRecognition, gTTS + pygame
    hardware/simulated.py  keyboard/terminal implementation
    power.py             shutdown / reboot button
  tests/                 pytest suite (fake hardware, fake API)
  examples/demo.txt      scripted simulation session
web/                     PHP admin + device API (credentials from env)
database/init/           schema, learning content, fictional demo data
docker-compose.yml       PHP 8.2 + Apache, MySQL 8.0
legacy/                  original thesis code, as field-tested (scrubbed of personal data)
docs/                    architecture, algorithm, API, field test, images
```

## Engineering notes

The thesis code was a single ~470-line script that only ran on the Pi. For this
repository I refactored it after the thesis, keeping the behaviour the field test
measured:

- **Hardware behind interfaces.** `session.py` only talks to small protocols
  (`TouchSensors`, `Leds`, `RfidReader`, …). The Pi drivers, the keyboard simulation
  and the test fakes all implement the same interfaces, and the hardware libraries are
  imported only in `hardware/rpi.py`, so the package installs on any laptop.
- **Tests without hardware.** A fake clock makes the 10-second touch window and LED
  timings instant in tests; a fake API records what would be sent to the server.
  75 tests cover the DDA rules, the 3-attempt flow, timeouts, payload shapes and the
  power-button timing. CI runs them plus an end-to-end smoke test of the Docker stack.
- **Safer device API.** The endpoints the device calls and the login use prepared
  statements; passwords are hashed; DB credentials come from environment variables.
  The rest of the admin is still thesis-level (see below).
- **Honest history.** The original code is preserved in [`legacy/`](legacy/) and tagged
  `v1.0-skripsi`; every change since is in [CHANGELOG.md](CHANGELOG.md).

## Known limitations

- The refactored Raspberry Pi driver (`hardware/rpi.py`) has not been run on the
  physical globe; the hardware belongs to the university lab.
- The web admin is meant for a school LAN, not the internet. Admin pages still build
  SQL with escaping instead of prepared statements; output is not always escaped
  (e.g. a reflected XSS through `kelas.php?detail=`); delete actions are plain GET
  links without CSRF tokens; the session cookie has no `HttpOnly`/`SameSite` flags;
  and the device API has no authentication, so anyone on the network can read a
  student's name by card UID or submit a score.
- Spoken text is cached per key; after editing a continent description, or giving a
  card to another student (the greeting is cached per card), clear the cache folder
  (`/tmp/instruksi_*.mp3`) on the Pi.
- Speech recognition uses Google's online service, so voice answers need internet.

## Publication

Yudis Jalu Wicaksono, Mochamad Fajar Wicaksono. *Media Pembelajaran Benua Menggunakan
Globe Sentuh Berbasis Raspberry Pi 4 dengan Algoritma Soal Adaptif.* Article prepared
for Komputika: Jurnal Sistem Komputer, Universitas Komputer Indonesia.

<details>
<summary>Thesis poster</summary>
<p align="center"><img src="docs/images/poster.jpg" alt="Thesis poster (screenshot of the original admin blurred to protect real names)" width="600"></p>
</details>

## Credits

- **Yudis Jalu Wicaksono** — design, hardware, software, field test.
- **Mochamad Fajar Wicaksono, S.Kom., M.Kom.** — thesis supervisor.
- **Universitas Komputer Indonesia (UNIKOM)**, Program Studi Sistem Komputer.
- Teachers and grade-6 students of SDN Kencana Indah 02 for taking part in the field test.

Released under the [MIT License](LICENSE).

## Ringkasan (Bahasa Indonesia)

**Globe Sentuh** adalah media pembelajaran benua untuk siswa kelas VI SD berbasis
Raspberry Pi 4. Siswa menempelkan kartu RFID, menyentuh benua pada globe untuk
mendengarkan penjelasan, lalu mengerjakan kuis 10 soal (jawab dengan sentuhan atau
suara) yang tingkat kesulitannya menyesuaikan jawaban siswa (algoritma *Dynamic
Difficulty Adjustment*, 3 level, maksimal 3 kesempatan per soal). Guru memantau hasil
melalui web admin PHP + MySQL.

Proyek ini adalah skripsi saya di Program Studi Sistem Komputer, Universitas Komputer
Indonesia (2026), dengan pembimbing Mochamad Fajar Wicaksono, S.Kom., M.Kom. Uji
kelayakan di SDN Kencana Indah 02 menghasilkan **92,14 %** (7 guru) dan **90,54 %**
(28 siswa), kategori **Sangat Baik**.

Setelah skripsi, kode dirapikan menjadi paket Python yang modular dan teruji, dengan
**mode simulasi** sehingga sistem dapat dicoba tanpa perangkat keras, serta web admin
yang berjalan dengan `docker compose up`. Kode asli versi skripsi tetap tersimpan di
folder `legacy/` (tag `v1.0-skripsi`). Driver Raspberry Pi hasil refaktor belum diuji
ulang pada perangkat fisik karena perangkat milik laboratorium kampus.

Coba sendiri: jalankan `docker compose up -d --wait`, buka
<http://localhost:8080/globe3/login.php> (admin / demo123), lalu di folder `device/`
jalankan `pip install -e .` dan `python -m globe_sentuh --simulate`.
