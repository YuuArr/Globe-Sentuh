# Architecture

![Block diagram](images/block-diagram.jpg)

Two programs work together:

| Part | Runs on | Code |
| --- | --- | --- |
| Device program (Python) | Raspberry Pi 4 inside the globe base | [`device/`](../device) |
| Web admin + API (PHP, MySQL) | any server; in the thesis the same Pi ran Apache and MySQL | [`web/`](../web), [`database/`](../database) |

The device talks to the server only through four small HTTP endpoints
([api.md](api.md)). Everything the teacher sees comes from the database the device
writes to.

## Device program

```text
__main__.py ── builds ──> Hardware (rpi.py  |  simulated.py  |  tests/fakes.py)
     │                        ▲
     └── runs ──> GlobeApp (session.py) ──uses──> adaptive.py (pure DDA rules)
                       │
                       └── ApiClient (api_client.py) ──HTTP──> PHP API
```

- **`hardware/base.py`** defines what the session needs from the hardware as small
  protocols: `TouchSensors`, `Leds`, `Buttons`, `RfidReader`, `Microphone`,
  `Speaker`, `Clock`. A `Hardware` dataclass bundles one of each.
- **`hardware/rpi.py`** implements them with RPi.GPIO (BCM numbering), `mfrc522`,
  SpeechRecognition (Google, `id-ID`), gTTS and pygame. These libraries are imported
  only here, so the rest of the package runs on any computer.
- **`hardware/simulated.py`** implements them with a terminal: keys `1`–`6` are the
  touch sensors, `b`/`m` the buttons, `tap <uid>` the RFID reader, `say <text>` the
  microphone; LED changes and speech are printed.
- **`session.py`** (`GlobeApp`) holds the behaviour of the thesis program — card
  check, learn mode, quiz — written only against the protocols. Timing goes through
  `Clock`, so tests run the 10-second touch window instantly.
- **`adaptive.py`** contains the pure rules: next level, question choice, voice match.
- **`power.py`** classifies a power-button press: released after 0.1–3 s → shut down,
  held ≥ 3 s → reboot.
- **`config.py`** holds the pins, timings and quiz constants from the thesis; the API
  URL can be set with `GLOBE_API_URL`.

GPIO pins (BCM): enable 25 (driven high at start), learn button 12, quiz button 17,
power button 24 (pull-up). Touch-sensor and LED pins come from `tb_materi_benua`:

| Continent | Touch pin | LED pin |
| --- | --- | --- |
| Asia | 5 | 20 |
| Eropa | 6 | 21 |
| Afrika | 13 | 27 |
| Amerika | 19 | 22 |
| Australia | 26 | 23 |
| Antartika | 16 | 18 |

## A session, step by step

```text
start ─ load continents + questions (levels 1–3) from the API ─ fail? → speak error, exit
  │
  └─> wait for card ──(admin pressed "Baca" in the web)──> read card, send to web, back
          │ known card
          v
      greet by name ── blue button ──> LEARN: touch → LED on, read description,
          │                                   LED off, log; red button → back to start
          └──────────── red button ──> QUIZ: 10 questions
                                         each: ask → touch (10 s) or voice
                                               up to 3 attempts, +10 if correct
                                               LED 2 s (correct) / 3 s (show answer)
                                               level +1 / −1
                                         speak score, save result → back to start
```

## Web admin

PHP pages for teachers and admins: dashboard, students (with RFID card
registration), classes, teachers (admin only), continent texts, question bank,
learning log and quiz history with per-question details and charts. Card
registration works through `tb_scan_rfid`: the browser sets the status to
`menunggu`, the device sees it on its next poll, reads one card and writes the UID
back with status `selesai`, and the page fills in the field.

## Database

| Table | Content |
| --- | --- |
| `tb_materi_benua` | 6 continents: name, pins, description (spoken in learn mode) |
| `tb_soal` | question bank: continent, level 1–3, answer type `sentuh`/`suara`, voice keyword, `status_led` |
| `tb_siswa` | students: RFID UID, NIS, name, class |
| `tb_kelas`, `tb_guru` | classes; teacher/admin accounts (hashed passwords, role) |
| `tb_log_belajar` | one row per continent touched in learn mode |
| `tb_riwayat_soal`, `tb_detail_soal` | quiz sessions and the result of each question |
| `tb_scan_rfid` | single row used for card registration from the web |
