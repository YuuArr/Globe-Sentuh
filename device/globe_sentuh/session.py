"""Device behaviour: card login, learning mode and adaptive quiz.

A one-to-one translation of the thesis program (probe14.py) onto the hardware
interfaces in ``hardware.base``. Timings, phrases and API calls are unchanged.
"""

from __future__ import annotations

import logging
import random
from dataclasses import dataclass, field

from . import phrases
from .adaptive import next_level, pick_question, voice_matches
from .api_client import ApiClient, ApiError
from .config import Config
from .hardware.base import Hardware
from .models import AnswerRecord, Continent, Question

log = logging.getLogger(__name__)

POLL_S = 0.1  # button/sensor polling interval
CARD_POLL_S = 0.5  # card reader polling interval
AFTER_TOUCH_S = 1.0  # pause after a continent was explained
AFTER_ERROR_S = 2.0  # pause after an error phrase
LED_CORRECT_S = 2.0
LED_REVEAL_S = 3.0
AFTER_SESSION_S = 1.0  # pause before waiting for the next card


@dataclass
class QuizResult:
    score: int = 0
    records: list[AnswerRecord] = field(default_factory=list)
    levels: list[int] = field(default_factory=list)  # level of each question asked


class GlobeApp:
    def __init__(
        self, hw: Hardware, api: ApiClient, cfg: Config, rng: random.Random | None = None
    ) -> None:
        self.hw = hw
        self.api = api
        self.cfg = cfg
        self.rng = rng or random.Random()
        self.continents: dict[int, Continent] = {}  # keyed by touch sensor pin
        self.questions: dict[int, list[Question]] = {}

    # ---- helpers -------------------------------------------------------
    def _say(self, key: str, text: str | None = None) -> None:
        self.hw.speaker.say(key, text if text is not None else phrases.PHRASES[key])

    def _flash(self, led_pin: int, seconds: float) -> None:
        self.hw.leds.on(led_pin)
        self.hw.clock.sleep(seconds)
        self.hw.leds.off(led_pin)

    def _continent_by_id(self, continent_id: int) -> Continent | None:
        return next((c for c in self.continents.values() if c.id == continent_id), None)

    # ---- startup -------------------------------------------------------
    def load_data(self) -> bool:
        """Download continents and questions, then configure the GPIO pins."""
        try:
            continents = self.api.get_continents()
            pool = {
                lv: self.api.get_questions(lv, self.cfg.question_fetch_limit)
                for lv in range(1, self.cfg.max_level + 1)
            }
        except ApiError as exc:
            log.error("cannot load data: %s", exc)
            self._say("error_db")
            return False

        self.continents = {c.sensor_pin: c for c in continents}
        known_ids = {c.id for c in continents}
        for lv, questions in pool.items():
            orphans = [q.id for q in questions if q.continent_id not in known_ids]
            if orphans:
                log.warning("level %d: dropping questions with unknown continent %s", lv, orphans)
            pool[lv] = [q for q in questions if q.continent_id in known_ids]
        self.questions = pool

        if not any(pool.values()):
            log.error("no questions available")
            self._say("error_db")
            return False

        self.hw.touch.configure(list(self.continents))
        self.hw.leds.configure([c.led_pin for c in continents])
        log.info(
            "loaded %d continents and %d questions",
            len(continents),
            sum(len(v) for v in pool.values()),
        )
        return True

    # ---- card login ----------------------------------------------------
    def wait_for_card(self) -> str:
        """Wait for a registered student card; also serves card registration
        requests coming from the web admin. Returns the card UID."""
        self._say("tap_rfid")
        while True:
            if self.api.admin_scan_pending():
                self._say("mode_admin")
                uid = self.hw.rfid.read_uid_blocking()
                try:
                    self.api.save_admin_card(uid)
                except ApiError as exc:
                    log.error("card registration failed: %s", exc)
                    continue
                self._say("admin_sukses")
                self.hw.clock.sleep(1.0)
                self._say("tap_rfid_kembali")
                continue

            uid = self.hw.rfid.read_uid_nonblocking()
            if uid:
                try:
                    name = self.api.check_student(uid)
                except ApiError as exc:
                    log.error("student lookup failed: %s", exc)
                    self._say("error_koneksi")
                    self.hw.clock.sleep(AFTER_ERROR_S)
                else:
                    if name is not None:
                        self._say(f"sapa_{uid}", phrases.greeting(name))
                        return uid
                    self._say("rfid_tidak_dikenal")
                    self.hw.clock.sleep(AFTER_ERROR_S)
                    self._say("tap_rfid_ulang")
            self.hw.clock.sleep(CARD_POLL_S)

    # ---- learning mode -------------------------------------------------
    def run_learn_mode(self, uid: str) -> None:
        """Touch a continent to hear its description. The red (quiz) button exits."""
        self._say("start_belajar")
        while True:
            pin = self.hw.touch.touched_pin()
            if pin in self.continents:
                continent = self.continents[pin]
                self.hw.leds.on(continent.led_pin)
                self._say(f"materi_{continent.id}", continent.description)
                self.hw.leds.off(continent.led_pin)
                self.api.save_learn_log(uid, continent.id)
                self.hw.clock.sleep(AFTER_TOUCH_S)
            if self.hw.buttons.quiz_pressed():
                self._say("pindah")
                return
            self.hw.clock.sleep(POLL_S)

    # ---- adaptive quiz -------------------------------------------------
    def _wait_for_touch(self) -> int | None:
        start = self.hw.clock.now()
        while self.hw.clock.now() - start < self.cfg.touch_timeout_s:
            pin = self.hw.touch.touched_pin()
            if pin is not None:
                return pin
            self.hw.clock.sleep(POLL_S)
        return None

    def _ask(self, question: Question, number: int) -> AnswerRecord:
        target = self._continent_by_id(question.continent_id)
        self._say(f"nomor_soal_{number}", phrases.question_number(number))
        self._say(f"soal_teks_{question.id}", question.text)

        attempts, correct = 0, False
        while attempts < self.cfg.max_attempts and not correct:
            attempts += 1
            if question.answer_type == "suara":
                if attempts == 1:
                    self._say("inst_suara")
                heard = self.hw.mic.listen(self.cfg.voice_timeout_s, self.cfg.voice_phrase_limit_s)
                correct = voice_matches(question.voice_key, heard)
            else:
                if attempts == 1:
                    self._say("inst_sentuh")
                correct = self._wait_for_touch() == target.sensor_pin

            if correct:
                self._say("benar")
                if question.led_enabled:
                    self._flash(target.led_pin, LED_CORRECT_S)
            elif attempts < self.cfg.max_attempts:
                self._say("salah_coba")
            else:
                answer = (
                    question.voice_key.title()
                    if question.answer_type == "suara"
                    else question.continent_name
                )
                self._say(f"salah_habis_{question.id}", phrases.reveal_answer(answer))
                if question.led_enabled:
                    self._flash(target.led_pin, LED_REVEAL_S)

        return AnswerRecord(question.id, attempts - 1 if correct else attempts, correct)

    def run_quiz_mode(self, uid: str) -> QuizResult:
        """Ten questions; difficulty goes up after a correct answer and down
        after a question is failed three times. The result is sent to the server."""
        self._say("start_soal")
        result = QuizResult()
        level = 1
        answered: set[int] = set()
        for number in range(1, self.cfg.questions_per_quiz + 1):
            question = pick_question(self.questions, level, answered, self.rng)
            answered.add(question.id)
            result.levels.append(level)
            record = self._ask(question, number)
            result.records.append(record)
            if record.correct:
                result.score += self.cfg.points_per_correct
            level = next_level(level, record.correct, self.cfg.max_level)

        self._say(f"selesai_{result.score}", phrases.quiz_finished(result.score))
        self.api.save_quiz(uid, result.score, result.records)
        return result

    # ---- main loop -----------------------------------------------------
    def run_cycle(self) -> None:
        """One student session: card, then the blue (learn) or red (quiz) button."""
        uid = self.wait_for_card()
        while True:
            if self.hw.buttons.learn_pressed():
                self.run_learn_mode(uid)
                break
            if self.hw.buttons.quiz_pressed():
                self.run_quiz_mode(uid)
                break
            self.hw.clock.sleep(POLL_S)
        self.hw.clock.sleep(AFTER_SESSION_S)
