"""Data objects exchanged between the API, the quiz logic and the hardware."""

from __future__ import annotations

from dataclasses import dataclass
from typing import Literal

AnswerType = Literal["sentuh", "suara"]

POINTS_CORRECT = 10


@dataclass(frozen=True)
class Continent:
    id: int
    name: str
    sensor_pin: int
    led_pin: int
    description: str

    @classmethod
    def from_api(cls, row: dict) -> Continent:
        return cls(
            id=int(row["id_benua"]),
            name=row["nama_benua"],
            sensor_pin=int(row["pin_sensor"]),
            led_pin=int(row["pin_led"]),
            description=row["deskripsi"],
        )


@dataclass(frozen=True)
class Question:
    id: int
    continent_id: int
    continent_name: str
    level: int
    answer_type: AnswerType
    text: str
    voice_key: str
    led_enabled: bool

    @classmethod
    def from_api(cls, row: dict, level: int) -> Question:
        return cls(
            id=int(row["id_soal"]),
            continent_id=int(row["id_benua"]),
            continent_name=row.get("nama_benua", ""),
            level=level,
            answer_type=row["tipe_jawaban"],
            text=row["teks_soal"],
            # str() mirrors probe14.py, which turns a NULL key into "none".
            voice_key=str(row.get("kunci_jawaban_suara")).lower(),
            led_enabled=row.get("status_led", "on") == "on",
        )


@dataclass(frozen=True)
class AnswerRecord:
    question_id: int
    wrong_count: int
    correct: bool

    def to_payload(self) -> dict:
        return {
            "id_soal": self.question_id,
            "jumlah_salah": self.wrong_count,
            "status_akhir": "benar" if self.correct else "salah_3_kali",
            "poin_didapat": POINTS_CORRECT if self.correct else 0,
        }
