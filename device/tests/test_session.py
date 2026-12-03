import random
from dataclasses import replace

from fakes import FakeButtons, FakeClock, FakeMic, FakeRfid, ScriptedTouch, make_hardware

from globe_sentuh.api_client import ApiError
from globe_sentuh.config import Config
from globe_sentuh.models import Continent, Question
from globe_sentuh.session import GlobeApp

CONTINENTS = [
    Continent(i, name, sensor_pin=10 + i, led_pin=20 + i, description=f"Tentang {name}.")
    for i, name in enumerate(["Asia", "Afrika", "Eropa", "Amerika", "Australia", "Antartika"], 1)
]
PIN = {c.name: c.sensor_pin for c in CONTINENTS}
LED = {c.name: c.led_pin for c in CONTINENTS}


def touch_q(qid, level, continent=1, led=True):
    c = CONTINENTS[continent - 1]
    return Question(qid, c.id, c.name, level, "sentuh", f"Sentuh {c.name}", "none", led)


def voice_q(qid, level, key="asia"):
    return Question(qid, 1, "Asia", level, "suara", f"Soal suara {qid}", key, True)


class FakeApi:
    def __init__(self, questions=None, students=None, admin_pending=0, fail_load=False):
        self.questions = (
            questions
            if questions is not None
            else {lv: [voice_q(lv * 100 + i, lv) for i in range(5)] for lv in (1, 2, 3)}
        )
        self.students = students or {"111": "Budi"}
        self.admin_pending = admin_pending
        self.fail_load = fail_load
        self.learn_logs, self.quizzes, self.admin_cards = [], [], []
        self.down = False

    def get_continents(self):
        if self.fail_load:
            raise ApiError("down")
        return list(CONTINENTS)

    def get_questions(self, level, limit=100):
        return list(self.questions.get(level, []))

    def check_student(self, uid):
        if self.down:
            raise ApiError("down")
        return self.students.get(uid)

    def admin_scan_pending(self):
        if self.admin_pending:
            self.admin_pending -= 1
            return True
        return False

    def save_admin_card(self, uid):
        self.admin_cards.append(uid)

    def save_learn_log(self, uid, continent_id):
        self.learn_logs.append((uid, continent_id))
        return True

    def save_quiz(self, uid, score, details):
        self.quizzes.append((uid, score, list(details)))
        return True


def make_app(api=None, cfg=None, **hw):
    clock = hw.pop("clock", None) or FakeClock()
    hardware = make_hardware(clock, **hw)
    app = GlobeApp(hardware, api or FakeApi(), cfg or Config(), rng=random.Random(0))
    return app, hardware


def loaded_app(api=None, cfg=None, **hw):
    app, hardware = make_app(api, cfg, **hw)
    assert app.load_data()
    return app, hardware


def said_text(hardware, key):
    return dict(hardware.speaker.said)[key]


# ---------- load ----------


def test_load_data_failure_speaks_and_returns_false():
    app, hw = make_app(FakeApi(fail_load=True))
    assert app.load_data() is False
    assert hw.speaker.said == [
        ("error_db", "Gagal terhubung ke server database. Periksa koneksi internet.")
    ]


def test_load_data_without_any_question_fails():
    app, hw = make_app(FakeApi(questions={}))
    assert app.load_data() is False
    assert hw.speaker.keys == ["error_db"]


def test_load_drops_orphan_questions():
    orphan = Question(9, 99, "Atlantis", 1, "sentuh", "?", "none", True)
    app, _ = loaded_app(FakeApi(questions={1: [touch_q(1, 1), orphan]}))
    assert [q.id for q in app.questions[1]] == [1]


def test_load_configures_pins():
    app, hw = loaded_app()
    assert sorted(hw.touch.pins) == sorted(PIN.values())
    assert sorted(hw.leds.pins) == sorted(LED.values())


# ---------- quiz ----------


def test_quiz_all_correct_climbs_levels_scores_100():
    app, hw = loaded_app(mic=FakeMic(["benua asia"] * 10))
    result = app.run_quiz_mode("111")
    assert result.score == 100
    assert result.levels == [1, 2, 3, 3, 3, 3, 3, 3, 3, 3]
    assert len(result.records) == 10 and all(
        r.correct and r.wrong_count == 0 for r in result.records
    )
    assert hw.speaker.keys[0] == "start_soal"
    assert ("selesai_100", "Kuis selesai. Total skor Anda adalah 100.") in hw.speaker.said
    assert ("nomor_soal_10", "Soal nomor 10.") in hw.speaker.said


def test_quiz_three_wrong_drops_level_and_reveals_answer():
    api = FakeApi(
        questions={1: [voice_q(1, 1)], 2: [voice_q(2, 2, key="great barrier reef")], 3: []}
    )
    cfg = replace(Config(), questions_per_quiz=2)
    app, hw = loaded_app(api, cfg, mic=FakeMic(["asia", "salah", "salah", "salah"]))
    result = app.run_quiz_mode("111")
    assert result.levels == [1, 2]
    assert result.records[1].wrong_count == 3 and not result.records[1].correct
    assert said_text(hw, "salah_habis_2") == (
        "Kesempatan habis. Jawaban yang benar adalah Great Barrier Reef."
    )
    assert hw.speaker.keys.count("salah_coba") == 2
    assert result.score == 10


def test_touch_question_reveal_uses_continent_name():
    api = FakeApi(questions={1: [touch_q(1, 1, continent=3)]})
    cfg = replace(Config(), questions_per_quiz=1)
    app, hw = loaded_app(api, cfg)
    hw.touch.events = [(0, PIN["Asia"])] * 3
    result = app.run_quiz_mode("111")
    assert not result.records[0].correct
    assert said_text(hw, "salah_habis_1") == "Kesempatan habis. Jawaban yang benar adalah Eropa."


def test_touch_correct_answer():
    api = FakeApi(questions={1: [touch_q(1, 1, continent=2)]})
    cfg = replace(Config(), questions_per_quiz=1)
    app, hw = loaded_app(api, cfg)
    hw.touch.events = [(0, PIN["Afrika"])]
    result = app.run_quiz_mode("111")
    assert result.records[0].correct and result.score == 10
    assert "inst_sentuh" in hw.speaker.keys and "benar" in hw.speaker.keys


def test_touch_timeout_counts_wrong():
    api = FakeApi(questions={1: [touch_q(1, 1)]})
    cfg = replace(Config(), questions_per_quiz=1)
    clock = FakeClock()
    app, hw = loaded_app(api, cfg, clock=clock)
    result = app.run_quiz_mode("111")
    assert result.records[0].wrong_count == 3
    assert clock.now() >= 30.0


def test_led_flash_durations():
    api = FakeApi(questions={1: [touch_q(1, 1, continent=1)], 2: [touch_q(2, 2, continent=2)]})
    cfg = replace(Config(), questions_per_quiz=2)
    app, hw = loaded_app(api, cfg)
    hw.touch.events = [(0, PIN["Asia"])] + [(0, PIN["Asia"])] * 3
    app.run_quiz_mode("111")
    events = [(a, p, t) for a, p, t in hw.leds.history if p in (LED["Asia"], LED["Afrika"])]
    (on1, p1, t1), (off1, _, t2), (on2, p2, t3), (off2, _, t4) = events
    assert (on1, off1, p1, round(t2 - t1, 3)) == ("on", "off", LED["Asia"], 2.0)
    assert (on2, off2, p2, round(t4 - t3, 3)) == ("on", "off", LED["Afrika"], 3.0)


def test_led_disabled_question_does_not_flash():
    api = FakeApi(questions={1: [touch_q(1, 1, continent=1, led=False)]})
    app, hw = loaded_app(api, replace(Config(), questions_per_quiz=1))
    hw.touch.events = [(0, PIN["Asia"])]
    app.run_quiz_mode("111")
    assert [h for h in hw.leds.history if h[0] == "on"] == []


def test_voice_error_counts_as_wrong():
    api = FakeApi(questions={1: [voice_q(1, 1)]})
    app, hw = loaded_app(api, replace(Config(), questions_per_quiz=1), mic=FakeMic(["", "", ""]))
    result = app.run_quiz_mode("111")
    assert result.records[0].wrong_count == 3
    assert hw.mic.calls == [(4.0, 4.0)] * 3
    assert hw.speaker.keys.count("inst_suara") == 1


def test_quiz_posts_payload_once():
    api = FakeApi()
    app, _ = loaded_app(api, mic=FakeMic(["asia"] * 10))
    app.run_quiz_mode("111")
    assert len(api.quizzes) == 1
    uid, score, details = api.quizzes[0]
    assert (uid, score, len(details)) == ("111", 100, 10)


def test_quiz_does_not_repeat_questions_while_unused_ones_remain():
    app, _ = loaded_app(mic=FakeMic(["asia"] * 10))
    ids = [r.question_id for r in app.run_quiz_mode("111").records]
    level3 = ids[2:]
    assert len(set(level3[:5])) == 5


# ---------- learn ----------


def test_learn_mode_touch_speaks_description_logs_and_exits_on_quiz_button():
    clock = FakeClock()
    app, hw = loaded_app(
        clock=clock,
        touch=ScriptedTouch(clock, [(1.0, PIN["Afrika"])]),
        buttons=FakeButtons(clock, quiz_at=[5.0]),
    )
    app.run_learn_mode("111")
    assert hw.speaker.said == [
        (
            "start_belajar",
            "Mode belajar aktif. Silakan sentuh benua pada globe untuk mendengarkan penjelasan.",
        ),
        ("materi_2", "Tentang Afrika."),
        ("pindah", "Keluar dari mode belajar."),
    ]
    assert [(a, p) for a, p, _ in hw.leds.history] == [
        ("on", LED["Afrika"]),
        ("off", LED["Afrika"]),
    ]
    assert app.api.learn_logs == [("111", 2)]


# ---------- card ----------


def test_card_unknown_then_known():
    app, hw = loaded_app(rfid=FakeRfid(["222", "111"]))
    assert app.wait_for_card() == "111"
    assert hw.speaker.said == [
        ("tap_rfid", "Sistem siap. Silakan tempelkan kartu identitas Anda."),
        (
            "rfid_tidak_dikenal",
            "Identitas tidak dikenali. Silakan hubungi guru untuk mendaftarkan kartu Anda.",
        ),
        ("tap_rfid_ulang", "Silakan tempelkan kartu identitas Anda."),
        (
            "sapa_111",
            "Identitas dikenali. Selamat datang, Budi. Tekan tombol biru untuk belajar, "
            "atau tombol merah untuk ujian.",
        ),
    ]


def test_card_server_down_speaks_error_and_keeps_waiting():
    api = FakeApi()
    app, hw = loaded_app(api, rfid=FakeRfid(["111", "111"]))
    api.down = True
    original = api.check_student

    def flaky(uid):
        api.down = False
        api.check_student = original
        raise ApiError("down")

    api.check_student = flaky
    assert app.wait_for_card() == "111"
    assert "error_koneksi" in hw.speaker.keys


def test_admin_registration_path():
    api = FakeApi(admin_pending=1)
    app, hw = loaded_app(api, rfid=FakeRfid(["111"], blocking_uids=["999"]))
    assert app.wait_for_card() == "111"
    assert api.admin_cards == ["999"]
    assert hw.speaker.keys[:4] == ["tap_rfid", "mode_admin", "admin_sukses", "tap_rfid_kembali"]
    assert (
        said_text(hw, "tap_rfid_kembali")
        == "Sistem kembali siap. Silakan tempelkan kartu identitas Anda."
    )


# ---------- cycle ----------


def test_run_cycle_learn_then_back_to_card():
    clock = FakeClock()
    app, hw = loaded_app(
        clock=clock,
        rfid=FakeRfid(["111"]),
        buttons=FakeButtons(clock, learn_at=[1.0], quiz_at=[3.0]),
    )
    app.run_cycle()
    assert hw.speaker.keys[-2:] == ["start_belajar", "pindah"]
    assert app.api.quizzes == []


def test_run_cycle_quiz():
    clock = FakeClock()
    api = FakeApi()
    app, _ = loaded_app(
        api,
        clock=clock,
        rfid=FakeRfid(["111"]),
        buttons=FakeButtons(clock, quiz_at=[1.0]),
        mic=FakeMic(["asia"] * 10),
    )
    app.run_cycle()
    assert len(api.quizzes) == 1


def test_run_cycle_pauses_one_second_before_next_card():
    # probe14: "Setelah break, sistem akan jeda sebentar lalu mengulang dari awal"
    clock = FakeClock()
    sleeps = []
    real_sleep = clock.sleep
    clock.sleep = lambda s: (sleeps.append(s), real_sleep(s))
    app, _ = loaded_app(
        clock=clock,
        rfid=FakeRfid(["111"]),
        buttons=FakeButtons(clock, learn_at=[1.0], quiz_at=[3.0]),
    )
    app.run_cycle()
    assert sleeps[-1] == 1.0
