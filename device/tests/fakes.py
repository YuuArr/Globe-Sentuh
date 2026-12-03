"""Deterministic test doubles for the hardware interfaces."""

from __future__ import annotations

from globe_sentuh.hardware.base import Hardware


class FakeClock:
    def __init__(self) -> None:
        self.t = 0.0

    def now(self) -> float:
        return self.t

    def sleep(self, seconds: float) -> None:
        self.t = round(self.t + seconds, 6)


class _Timeline:
    """Events that fire once when the clock reaches their time."""

    def __init__(self, clock: FakeClock, times: list[float]) -> None:
        self.clock = clock
        self.times = sorted(times)

    def fire(self) -> bool:
        if self.times and self.times[0] <= self.clock.now():
            self.times.pop(0)
            return True
        return False


class ScriptedTouch:
    def __init__(self, clock: FakeClock, events: list[tuple[float, int]] | None = None) -> None:
        self.clock = clock
        self.events = sorted(events or [])
        self.pins: list[int] = []

    def configure(self, pins: list[int]) -> None:
        self.pins = list(pins)

    def touched_pin(self) -> int | None:
        if self.events and self.events[0][0] <= self.clock.now():
            return self.events.pop(0)[1]
        return None


class FakeLeds:
    def __init__(self, clock: FakeClock) -> None:
        self.clock = clock
        self.history: list[tuple[str, int, float]] = []
        self.pins: list[int] = []

    def configure(self, pins: list[int]) -> None:
        self.pins = list(pins)

    def on(self, pin: int) -> None:
        self.history.append(("on", pin, self.clock.now()))

    def off(self, pin: int) -> None:
        self.history.append(("off", pin, self.clock.now()))

    def all_off(self) -> None:
        self.history.append(("all_off", -1, self.clock.now()))


class FakeButtons:
    def __init__(self, clock: FakeClock, learn_at=(), quiz_at=()) -> None:
        self.learn = _Timeline(clock, list(learn_at))
        self.quiz = _Timeline(clock, list(quiz_at))

    def learn_pressed(self) -> bool:
        return self.learn.fire()

    def quiz_pressed(self) -> bool:
        return self.quiz.fire()


class FakeRfid:
    def __init__(self, uids: list[str] | None = None, blocking_uids: list[str] | None = None):
        self.uids = list(uids or [])
        self.blocking_uids = list(blocking_uids or [])

    def read_uid_nonblocking(self) -> str | None:
        return self.uids.pop(0) if self.uids else None

    def read_uid_blocking(self) -> str:
        return self.blocking_uids.pop(0)


class FakeMic:
    def __init__(self, answers: list[str] | None = None) -> None:
        self.answers = list(answers or [])
        self.calls: list[tuple[float, float]] = []

    def listen(self, timeout_s: float, phrase_limit_s: float) -> str:
        self.calls.append((timeout_s, phrase_limit_s))
        return self.answers.pop(0) if self.answers else ""


class RecordingSpeaker:
    def __init__(self) -> None:
        self.said: list[tuple[str, str]] = []

    def say(self, key: str, text: str) -> None:
        self.said.append((key, text))

    @property
    def keys(self) -> list[str]:
        return [k for k, _ in self.said]


def make_hardware(clock: FakeClock | None = None, **overrides) -> Hardware:
    clock = clock or FakeClock()
    parts = {
        "touch": ScriptedTouch(clock),
        "leds": FakeLeds(clock),
        "buttons": FakeButtons(clock),
        "rfid": FakeRfid(),
        "mic": FakeMic(),
        "speaker": RecordingSpeaker(),
        "clock": clock,
    }
    parts.update(overrides)
    return Hardware(**parts)
