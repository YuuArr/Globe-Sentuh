"""Hardware interfaces. The session logic only talks to these, so it runs the
same on a Raspberry Pi, in the keyboard simulator and in unit tests."""

from __future__ import annotations

from collections.abc import Callable
from dataclasses import dataclass, field
from typing import Protocol


class TouchSensors(Protocol):
    def configure(self, pins: list[int]) -> None: ...

    def touched_pin(self) -> int | None:
        """First configured sensor pin that is touched right now, else None."""


class Leds(Protocol):
    def configure(self, pins: list[int]) -> None: ...
    def on(self, pin: int) -> None: ...
    def off(self, pin: int) -> None: ...
    def all_off(self) -> None: ...


class Buttons(Protocol):
    def learn_pressed(self) -> bool: ...
    def quiz_pressed(self) -> bool: ...


class RfidReader(Protocol):
    def read_uid_nonblocking(self) -> str | None: ...
    def read_uid_blocking(self) -> str: ...


class Microphone(Protocol):
    def listen(self, timeout_s: float, phrase_limit_s: float) -> str:
        """Recognised speech in lower case, or "" on timeout/any error."""


class Speaker(Protocol):
    def say(self, key: str, text: str) -> None:
        """Speak ``text``; ``key`` names the cached audio file. Blocks until done."""


class Clock(Protocol):
    def now(self) -> float: ...
    def sleep(self, seconds: float) -> None: ...


@dataclass
class Hardware:
    touch: TouchSensors
    leds: Leds
    buttons: Buttons
    rfid: RfidReader
    mic: Microphone
    speaker: Speaker
    clock: Clock
    cleanup: Callable[[], None] = field(default=lambda: None)
