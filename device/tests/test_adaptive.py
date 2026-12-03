import random

from globe_sentuh.adaptive import next_level, pick_question, voice_matches
from globe_sentuh.models import AnswerRecord, Question


def q(qid: int, level: int = 1) -> Question:
    return Question(
        id=qid,
        continent_id=1,
        continent_name="Asia",
        level=level,
        answer_type="sentuh",
        text="?",
        voice_key="",
        led_enabled=True,
    )


def test_next_level_up_capped():
    assert next_level(1, True) == 2
    assert next_level(3, True) == 3


def test_next_level_down_floored():
    assert next_level(2, False) == 1
    assert next_level(1, False) == 1


def test_pick_question_avoids_answered():
    pool = {1: [q(1), q(2)], 2: [], 3: []}
    for seed in range(100):
        assert pick_question(pool, 1, {1}, random.Random(seed)).id == 2


def test_pick_question_reuses_when_exhausted():
    pool = {1: [q(1), q(2)], 2: [], 3: []}
    assert pick_question(pool, 1, {1, 2}, random.Random(0)).id in {1, 2}


def test_pick_question_empty_level_falls_back():
    q1 = q(1)
    pool = {1: [q1], 2: [], 3: []}
    assert pick_question(pool, 3, set(), random.Random(0)) is q1


def test_pick_question_fallback_prefers_lower_then_higher():
    pool = {1: [], 2: [q(2, 2)], 3: [q(3, 3)]}
    assert pick_question(pool, 1, set(), random.Random(0)).id == 2
    pool = {1: [q(1)], 2: [], 3: [q(3, 3)]}
    assert pick_question(pool, 2, set(), random.Random(0)).id == 1


def test_voice_matches_substring_case_insensitive():
    assert voice_matches("asia", "Benua ASIA")
    assert not voice_matches("asia", "eropa")
    assert not voice_matches("asia", "")


def test_answer_record_payload():
    assert AnswerRecord(5, 1, True).to_payload() == {
        "id_soal": 5,
        "jumlah_salah": 1,
        "status_akhir": "benar",
        "poin_didapat": 10,
    }
    assert AnswerRecord(5, 3, False).to_payload() == {
        "id_soal": 5,
        "jumlah_salah": 3,
        "status_akhir": "salah_3_kali",
        "poin_didapat": 0,
    }


def test_question_from_api_defaults_led_on():
    row = {
        "id_soal": "7",
        "id_benua": "2",
        "nama_benua": "Eropa",
        "tipe_jawaban": "suara",
        "teks_soal": "Apa ibu kota Prancis?",
        "kunci_jawaban_suara": "Paris",
    }
    question = Question.from_api(row, level=2)
    assert question.led_enabled is True
    assert question.voice_key == "paris"
    assert (question.id, question.continent_id, question.level) == (7, 2, 2)
    assert Question.from_api({**row, "status_led": "off"}, 2).led_enabled is False
    assert Question.from_api({**row, "kunci_jawaban_suara": None}, 2).voice_key == "none"


def test_pick_question_same_seed_same_pick_whatever_the_server_order():
    # The PHP API returns questions in ORDER BY RAND(); a fixed seed must
    # still give the same question, so the simulation demo is repeatable.
    qs = [q(i) for i in range(1, 9)]
    a = pick_question({1: qs}, 1, set(), random.Random(7))
    b = pick_question({1: list(reversed(qs))}, 1, set(), random.Random(7))
    assert a.id == b.id


def test_reproduces_thesis_table_3_9():
    # Journal Table 3.9: 10 rounds, the level of each round and whether it was
    # answered correctly within 3 attempts; the "points" column sums to 70.
    rounds = [(1, True), (2, True), (3, False), (2, False), (1, True),
              (2, True), (3, True), (3, False), (2, True), (3, True)]  # fmt: skip
    level, score = 1, 0
    for expected_level, correct in rounds:
        assert level == expected_level
        score += 10 if correct else 0
        level = next_level(level, correct)
    assert score == 70
