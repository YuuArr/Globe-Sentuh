"""Power button: a short press shuts the Pi down, holding it 3 s reboots it."""

from __future__ import annotations

from collections.abc import Callable
from typing import Literal

from .config import Config
from .hardware.base import Clock

Action = Literal["reboot", "shutdown", "ignore"]

DEBOUNCE_S = 0.05
CHECK_S = 0.1


def measure_press(is_released: Callable[[], bool], clock: Clock, cfg: Config) -> tuple[float, bool]:
    """Watch the button for up to ``cfg.reboot_hold_s``.

    Returns (seconds held, released?). A release only counts if it is still
    released after a 50 ms debounce delay.
    """
    start = clock.now()
    released = False
    while clock.now() - start < cfg.reboot_hold_s:
        if is_released():
            clock.sleep(DEBOUNCE_S)
            if is_released():
                released = True
                break
        clock.sleep(CHECK_S)
    return clock.now() - start, released


def classify_press(held_s: float, released: bool, cfg: Config) -> Action:
    if not released and held_s >= cfg.reboot_hold_s:
        return "reboot"
    if released and cfg.min_press_s <= held_s < cfg.reboot_hold_s:
        return "shutdown"
    return "ignore"  # too short: noise or an accidental bump
