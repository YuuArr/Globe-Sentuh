"""Runtime configuration. Defaults reproduce the thesis device (probe14.py)."""

from __future__ import annotations

from collections.abc import Mapping
from dataclasses import dataclass, replace


@dataclass(frozen=True)
class Config:
    api_base_url: str = "http://localhost/globe3"
    # GPIO (BCM numbering). Touch sensor and LED pins come from the database.
    pin_enable: int = 25
    pin_learn: int = 12
    pin_quiz: int = 17
    pin_power: int = 24
    # Quiz rules
    questions_per_quiz: int = 10
    max_attempts: int = 3
    points_per_correct: int = 10
    max_level: int = 3
    question_fetch_limit: int = 100
    # Timing (seconds)
    touch_timeout_s: float = 10.0
    voice_timeout_s: float = 4.0
    voice_phrase_limit_s: float = 4.0
    reboot_hold_s: float = 3.0
    min_press_s: float = 0.1
    # Audio cache for generated speech
    tts_cache_dir: str = "/tmp"


def load_config(env: Mapping[str, str]) -> Config:
    """Build a Config, letting environment variables override the defaults."""
    cfg = Config()
    if url := env.get("GLOBE_API_URL"):
        cfg = replace(cfg, api_base_url=url.rstrip("/"))
    if cache := env.get("GLOBE_TTS_CACHE"):
        cfg = replace(cfg, tts_cache_dir=cache)
    return cfg
