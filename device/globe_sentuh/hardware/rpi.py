"""Raspberry Pi 4 implementation of the hardware interfaces.

Pi-only libraries are imported inside the functions, so this module can be
imported (and the rest of the package tested) on any computer.

Wiring (BCM): pin 25 = output kept HIGH (enables the RFID module), pin 12 =
blue button (learn), pin 17 = red button (quiz), pin 24 = power button. Touch
sensors (TTP223B, active HIGH) and LEDs use the pins stored in the database.
"""

from __future__ import annotations

import logging
import os
import subprocess
import time
from collections.abc import Callable

from ..config import Config
from ..power import classify_press, measure_press
from .base import Hardware

log = logging.getLogger(__name__)


class RealClock:
    def now(self) -> float:
        return time.monotonic()

    def sleep(self, seconds: float) -> None:
        time.sleep(seconds)


class GpioTouch:
    def __init__(self, gpio) -> None:
        self.gpio = gpio
        self.pins: list[int] = []

    def configure(self, pins: list[int]) -> None:
        self.pins = list(pins)
        for pin in self.pins:
            self.gpio.setup(pin, self.gpio.IN, pull_up_down=self.gpio.PUD_UP)

    def touched_pin(self) -> int | None:
        return next((pin for pin in self.pins if self.gpio.input(pin)), None)


class GpioLeds:
    def __init__(self, gpio) -> None:
        self.gpio = gpio
        self.pins: list[int] = []

    def configure(self, pins: list[int]) -> None:
        self.pins = list(pins)
        for pin in self.pins:
            self.gpio.setup(pin, self.gpio.OUT)
            self.gpio.output(pin, self.gpio.LOW)

    def on(self, pin: int) -> None:
        self.gpio.output(pin, self.gpio.HIGH)

    def off(self, pin: int) -> None:
        self.gpio.output(pin, self.gpio.LOW)

    def all_off(self) -> None:
        for pin in self.pins:
            try:
                self.gpio.output(pin, self.gpio.LOW)
            except Exception:  # GPIO may already be cleaned up
                pass


class GpioButtons:
    """Buttons use pull-ups, so a pressed button reads LOW."""

    def __init__(self, gpio, cfg: Config) -> None:
        self.gpio = gpio
        self.cfg = cfg
        for pin in (cfg.pin_learn, cfg.pin_quiz):
            gpio.setup(pin, gpio.IN, pull_up_down=gpio.PUD_UP)

    def learn_pressed(self) -> bool:
        return self.gpio.input(self.cfg.pin_learn) == self.gpio.LOW

    def quiz_pressed(self) -> bool:
        return self.gpio.input(self.cfg.pin_quiz) == self.gpio.LOW


class Mfrc522Reader:
    def __init__(self, reader) -> None:
        self.reader = reader

    def read_uid_nonblocking(self) -> str | None:
        uid = self.reader.read_id_no_block()
        return str(uid) if uid else None

    def read_uid_blocking(self) -> str:
        uid, _text = self.reader.read()
        return str(uid)


class GoogleMicrophone:
    """Speech recognition (Google Web Speech, Bahasa Indonesia)."""

    def listen(self, timeout_s: float, phrase_limit_s: float) -> str:
        import speech_recognition as sr

        recognizer = sr.Recognizer()
        try:
            with sr.Microphone() as source:
                recognizer.adjust_for_ambient_noise(source, duration=0.5)
                audio = recognizer.listen(
                    source, timeout=timeout_s, phrase_time_limit=phrase_limit_s
                )
            return recognizer.recognize_google(audio, language="id-ID").lower()
        except Exception as exc:  # timeout, no speech, no internet...
            log.info("speech not recognised: %s", exc)
            return ""


class GttsSpeaker:
    """Text-to-speech with gTTS; audio is cached per key and played with pygame."""

    def __init__(self, cache_dir: str) -> None:
        import pygame

        self.cache_dir = cache_dir
        self.pygame = pygame
        pygame.mixer.init()

    def say(self, key: str, text: str) -> None:
        path = os.path.join(self.cache_dir, f"instruksi_{key}.mp3")
        try:
            if not os.path.exists(path):
                from gtts import gTTS

                gTTS(text=text, lang="id").save(path)
            self.pygame.mixer.music.load(path)
            self.pygame.mixer.music.play()
            while self.pygame.mixer.music.get_busy():
                self.pygame.time.Clock().tick(10)
        except Exception as exc:
            log.error("cannot play speech %r: %s", key, exc)


def build_rpi_hardware(cfg: Config) -> Hardware:
    import RPi.GPIO as GPIO
    from mfrc522 import SimpleMFRC522

    GPIO.setwarnings(False)
    GPIO.setmode(GPIO.BCM)
    # Must be HIGH before the RFID reader is created (as on the thesis device).
    GPIO.setup(cfg.pin_enable, GPIO.OUT)
    GPIO.output(cfg.pin_enable, GPIO.HIGH)
    reader = SimpleMFRC522()

    def cleanup() -> None:
        GPIO.cleanup()
        try:
            import pygame

            pygame.mixer.quit()
        except Exception:
            pass

    return Hardware(
        touch=GpioTouch(GPIO),
        leds=GpioLeds(GPIO),
        buttons=GpioButtons(GPIO, cfg),
        rfid=Mfrc522Reader(reader),
        mic=GoogleMicrophone(),
        speaker=GttsSpeaker(cfg.tts_cache_dir),
        clock=RealClock(),
        cleanup=cleanup,
    )


def install_power_button(
    hw: Hardware, cfg: Config, run: Callable[[list[str]], object] = subprocess.run
) -> None:
    import RPi.GPIO as GPIO

    from ..phrases import PHRASES

    def on_press(_channel: int) -> None:
        held, released = measure_press(
            lambda: GPIO.input(cfg.pin_power) == GPIO.HIGH, hw.clock, cfg
        )
        action = classify_press(held, released, cfg)
        log.info("power button held %.1f s -> %s", held, action)
        if action == "reboot":
            hw.speaker.say("reboot_sistem", PHRASES["reboot_sistem"])
            hw.clock.sleep(1)
            hw.leds.all_off()
            run(["sudo", "reboot"])
        elif action == "shutdown":
            hw.speaker.say("shutdown_sistem", PHRASES["shutdown_sistem"])
            hw.clock.sleep(1)
            hw.leds.all_off()
            run(["sudo", "shutdown", "-h", "now"])

    GPIO.setup(cfg.pin_power, GPIO.IN, pull_up_down=GPIO.PUD_UP)
    GPIO.add_event_detect(cfg.pin_power, GPIO.FALLING, callback=on_press, bouncetime=300)
