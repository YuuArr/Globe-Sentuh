# Field test (thesis results)

Summary of the testing chapter of the thesis and the journal article. The tested
version is the code in [`legacy/`](../legacy) (tag `v1.0-skripsi`).

## Functional tests on the device

| Test | Result |
| --- | --- |
| RFID (MFRC522) | 10 registered student cards read and identified correctly (100 %) |
| Learn / quiz buttons | responded to every press in 10 trials each |
| Power button | short press shut down, hold ≥ 3 s rebooted, as designed |
| Touch sensors + LEDs | all 6 TTP223B sensors detected touches through the globe surface and lit the matching LED |
| Microphone | voice recognised up to 310 cm; not detected from 315 cm |
| Text to speech | all continent narrations and instructions converted and played |
| Data sync | 10 of 10 quiz results sent from the Pi were stored in MySQL, no data lost |
| Web admin | all pages and role-based access (admin / teacher) worked |
| Adaptive quiz | level changes followed the DDA rules in all 10 rounds (see [adaptive-algorithm.md](adaptive-algorithm.md)) |

## Feasibility (user acceptance)

- **Where:** SDN Kencana Indah 02, grade 6.
- **Instrument:** questionnaire, 4-point Likert scale, covering fit of the material,
  ease of use, understanding of the material, interest, and usefulness for evaluating
  learning.

| Respondents | Score | Category |
| --- | --- | --- |
| 7 teachers | **92.14 %** | Sangat Baik (very good) |
| 28 students | **90.54 %** | Sangat Baik (very good) |

No photos from the test are published here because they show the children.

## Source

Yudis Jalu Wicaksono, Mochamad Fajar Wicaksono, *Media Pembelajaran Benua Menggunakan
Globe Sentuh Berbasis Raspberry Pi 4 dengan Algoritma Soal Adaptif*, article prepared
for Komputika: Jurnal Sistem Komputer, Universitas Komputer Indonesia; and the
author's undergraduate thesis (2026).
