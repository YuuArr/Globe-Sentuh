"""Dynamic Difficulty Adjustment (DDA) rules used by the quiz.

Correct answer: level goes up by one (max 3). Question failed after all
attempts: level goes down by one (min 1).
"""

from __future__ import annotations

import random

from .models import Question


def next_level(level: int, correct: bool, max_level: int = 3) -> int:
    if correct:
        return min(level + 1, max_level)
    return max(level - 1, 1)


def _fallback_levels(level: int, pool: dict[int, list[Question]]) -> list[int]:
    """Levels to try, nearest first; on a tie the lower (easier) level wins."""
    return sorted(pool, key=lambda lv: (abs(lv - level), lv))


def pick_question(
    pool: dict[int, list[Question]], level: int, answered: set[int], rng: random.Random
) -> Question:
    """Pick a random question at ``level`` that was not asked yet in this session.

    If every question at that level was asked, questions are reused (thesis
    behaviour). If the level has no questions at all, the nearest level that
    has questions is used instead.
    """
    for lv in _fallback_levels(level, pool):
        candidates = pool.get(lv) or []
        if not candidates:
            continue
        candidates = sorted(candidates, key=lambda q: q.id)
        fresh = [q for q in candidates if q.id not in answered]
        return rng.choice(fresh or candidates)
    raise ValueError("question pool is empty")


def voice_matches(key: str, heard: str) -> bool:
    """A spoken answer is correct when it contains the answer keyword."""
    return bool(heard) and key.lower() in heard.lower()
