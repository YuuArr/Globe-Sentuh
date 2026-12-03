"""Keyboard simulation of the globe, so the system runs without a Raspberry Pi.

Type commands in the terminal (or pass a script file):

    tap <uid>    tap an RFID card
    1..6         touch a continent (the legend is printed at start)
    b            blue button  (learning mode)
    m            red button   (quiz mode; also leaves learning mode)
    say <text>   answer a voice question
    # ...        comment (ignored)
    help         show this list
    quit         stop
"""

from __future__ import annotations

import sys
import threading
import time
from collections import deque
from collections.abc import Callable, Iterable

from ..models import Continent
from .base import Hardware, Speaker

HELP = __doc__.split("\n\n", 1)[1].rstrip()
UNKNOWN = "Perintah tidak dikenal. Ketik 'help'."


class EndOfInput(KeyboardInterrupt):
    """The user typed ``quit`` or the script ran out of commands."""


class SimulatedInput:
    def __init__(
        self,
        lines: Iterable[str] | None = None,
        out: Callable[[str], None] = print,
        read_stdin: bool | None = None,
    ) -> None:
        self.out = out
        self.keymap: dict[int, int] = {}  # key number -> sensor pin
        self._queue: deque[str] = deque()
        self._lock = threading.Lock()
        self.finished = False
        # Kinds asked for while the current head command waited. When a device
        # asks a second time and nobody took the head, no device in this state
        # reads that command: it is dropped, as the real globe ignores it.
        self._asked: set[str] = set()
        if lines is not None:
            self._queue.extend(line.strip() for line in lines)
            self.finished = True
        elif read_stdin is not False:
            threading.Thread(target=self._read_stdin, daemon=True).start()

    def _read_stdin(self) -> None:
        for line in sys.stdin:
            with self._lock:
                self._queue.append(line.strip())
        self.finished = True

    def _parse(self, line: str) -> tuple[str, object]:
        word, _, rest = line.partition(" ")
        word = word.lower()
        if not line or line.startswith("#"):
            return ("empty", None)
        if word == "tap" and rest.strip():
            return ("tap", rest.strip())
        if word == "say":
            return ("say", rest.strip().lower())
        if word in ("b", "m", "help", "quit"):
            return (word, None)
        if word.isdigit() and int(word) in self.keymap:
            return ("touch", self.keymap[int(word)])
        return ("unknown", None)

    def take(self, kind: str, drop_others: bool = False) -> object | None:
        """Consume the next command if it is of ``kind``; otherwise return None.

        Commands are handled strictly in order, so a script behaves the same
        every time it runs. With ``drop_others`` a command of another kind is
        thrown away instead, for devices that wait while every other input
        has no effect (the card reader at idle, the microphone during a
        voice question).
        """
        with self._lock:
            while True:
                if not self._queue:
                    self._asked.clear()
                    if self.finished:
                        raise EndOfInput
                    return None
                found, value = self._parse(self._queue[0])
                if found == "quit":
                    raise EndOfInput
                if found in ("empty", "unknown", "help"):
                    self._queue.popleft()
                    self._asked.clear()
                    if found == "unknown":
                        self.out(UNKNOWN)
                    elif found == "help":
                        self.out(HELP)
                    continue
                if found != kind:
                    stale = kind in self._asked and found not in self._asked
                    if not (drop_others or stale):
                        self._asked.add(kind)
                        return None
                    self.out(f"(diabaikan: {self._queue.popleft()})")
                    self._asked.clear()
                    continue
                self._queue.popleft()
                self._asked.clear()
                return value if value is not None else True


class SimClock:
    """Virtual time that advances by every sleep; ``scale`` sets how much of it
    is really waited (0 = run as fast as possible)."""

    def __init__(self, scale: float = 1.0) -> None:
        self.scale = scale
        self.t = 0.0

    def now(self) -> float:
        return self.t

    def sleep(self, seconds: float) -> None:
        self.t += seconds
        if self.scale:
            time.sleep(seconds * self.scale)


class SimTouch:
    def __init__(self, inp: SimulatedInput) -> None:
        self.inp = inp

    def configure(self, pins: list[int]) -> None:
        pass

    def touched_pin(self) -> int | None:
        return self.inp.take("touch")


class SimLeds:
    def __init__(self, inp: SimulatedInput) -> None:
        self.inp = inp
        self.names: dict[int, str] = {}
        self.pins: list[int] = []

    def configure(self, pins: list[int]) -> None:
        self.pins = list(pins)

    def on(self, pin: int) -> None:
        self.inp.out(f"[LED] {self.names.get(pin, pin)} NYALA")

    def off(self, pin: int) -> None:
        self.inp.out(f"[LED] {self.names.get(pin, pin)} PADAM")

    def all_off(self) -> None:
        pass


class SimButtons:
    def __init__(self, inp: SimulatedInput) -> None:
        self.inp = inp

    def learn_pressed(self) -> bool:
        return bool(self.inp.take("b"))

    def quiz_pressed(self) -> bool:
        return bool(self.inp.take("m"))


class SimRfid:
    def __init__(self, inp: SimulatedInput) -> None:
        self.inp = inp

    def read_uid_nonblocking(self) -> str | None:
        return self.inp.take("tap", drop_others=True)

    def read_uid_blocking(self) -> str:
        while (uid := self.inp.take("tap", drop_others=True)) is None:
            time.sleep(0.05)
        return uid


class SimMicrophone:
    def __init__(self, inp: SimulatedInput) -> None:
        self.inp = inp

    def listen(self, timeout_s: float, phrase_limit_s: float) -> str:
        self.inp.out("[MIC] menunggu jawaban suara... (ketik: say <jawaban>)")
        deadline = time.monotonic() + timeout_s + phrase_limit_s
        while time.monotonic() < deadline:
            heard = self.inp.take("say", drop_others=True)
            if heard is not None:
                return heard
            time.sleep(0.05)
        return ""


class PrintSpeaker:
    def __init__(self, inp: SimulatedInput) -> None:
        self.inp = inp

    def say(self, key: str, text: str) -> None:
        self.inp.out(f"[SUARA] {text}")


def build_simulated_hardware(
    inp: SimulatedInput, clock_scale: float = 1.0, speaker: Speaker | None = None
) -> Hardware:
    return Hardware(
        touch=SimTouch(inp),
        leds=SimLeds(inp),
        buttons=SimButtons(inp),
        rfid=SimRfid(inp),
        mic=SimMicrophone(inp),
        speaker=speaker or PrintSpeaker(inp),
        clock=SimClock(clock_scale),
    )


def bind_continents(hw: Hardware, continents: list[Continent]) -> None:
    """Map keys 1..N to continents (ordered by id) and print the legend."""
    ordered = sorted(continents, key=lambda c: c.id)
    inp: SimulatedInput = hw.touch.inp  # type: ignore[attr-defined]
    inp.keymap = {i: c.sensor_pin for i, c in enumerate(ordered, 1)}
    if isinstance(hw.leds, SimLeds):
        hw.leds.names = {c.led_pin: c.name for c in continents}
    legend = ", ".join(f"{i} = {c.name}" for i, c in enumerate(ordered, 1))
    inp.out(f"Tombol benua: {legend}")
    inp.out(HELP)
