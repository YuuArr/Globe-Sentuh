import pytest
import requests

from globe_sentuh.api_client import ApiClient, ApiError
from globe_sentuh.models import AnswerRecord

BASE = "http://pi/globe3"


class Resp:
    def __init__(self, body):
        self.body = body

    def json(self):
        if isinstance(self.body, Exception):
            raise self.body
        return self.body


class StubHttp:
    def __init__(self, routes=None, fail=False):
        self.routes = routes or {}
        self.fail = fail
        self.calls = []

    def _handle(self, method, url, **kw):
        self.calls.append((method, url, kw))
        if self.fail:
            raise requests.ConnectionError("down")
        return Resp(self.routes.get(url, {"status": "success"}))

    def get(self, url, **kw):
        return self._handle("GET", url, **kw)

    def post(self, url, **kw):
        return self._handle("POST", url, **kw)


MATERI = {
    "status": "success",
    "data": [
        {
            "id_benua": "1",
            "nama_benua": "Asia",
            "pin_sensor": "5",
            "pin_led": "6",
            "deskripsi": "Benua terbesar.",
        },
    ],
}


def test_get_continents_parses():
    http = StubHttp({f"{BASE}/api_belajar.php?action=get_materi": MATERI})
    continents = ApiClient(BASE, http).get_continents()
    assert [(c.id, c.name, c.sensor_pin, c.led_pin) for c in continents] == [(1, "Asia", 5, 6)]
    assert http.calls[0][2]["timeout"] == 5


def test_get_questions_sets_level():
    row = {
        "id_soal": "3",
        "id_benua": "1",
        "nama_benua": "Asia",
        "tipe_jawaban": "sentuh",
        "teks_soal": "Sentuh Asia",
        "kunci_jawaban_suara": None,
    }
    url = f"{BASE}/api_soal.php?action=get_soal&level=2&limit=100"
    questions = ApiClient(
        BASE, StubHttp({url: {"status": "success", "data": [row]}})
    ).get_questions(2)
    assert questions[0].level == 2 and questions[0].id == 3


def test_check_student_registered_and_unknown():
    http = StubHttp(
        {
            f"{BASE}/api_cek_siswa.php?rfid=111": {"status": "terdaftar", "nama_siswa": "Budi"},
            f"{BASE}/api_cek_siswa.php?rfid=222": {"status": "tidak_terdaftar"},
        }
    )
    api = ApiClient(BASE, http)
    assert api.check_student("111") == "Budi"
    assert api.check_student("222") is None


def test_check_student_raises_when_server_down():
    with pytest.raises(ApiError):
        ApiClient(BASE, StubHttp(fail=True)).check_student("111")


def test_save_quiz_payload_shape():
    http = StubHttp()
    ok = ApiClient(BASE, http).save_quiz(
        "111", 20, [AnswerRecord(4, 0, True), AnswerRecord(9, 3, False)]
    )
    method, url, kw = http.calls[0]
    assert ok and method == "POST"
    assert url == f"{BASE}/api_soal.php?action=save_riwayat"
    assert kw["timeout"] == 5
    assert kw["json"] == {
        "rfid_tag": "111",
        "skor_total": 20,
        "detail_soal": [
            {"id_soal": 4, "jumlah_salah": 0, "status_akhir": "benar", "poin_didapat": 10},
            {"id_soal": 9, "jumlah_salah": 3, "status_akhir": "salah_3_kali", "poin_didapat": 0},
        ],
    }


def test_save_learn_log_is_form_encoded():
    http = StubHttp()
    assert ApiClient(BASE, http).save_learn_log("111", 2)
    method, url, kw = http.calls[0]
    assert url == f"{BASE}/api_belajar.php?action=save_log"
    assert kw["data"] == {"rfid_tag": "111", "id_benua": 2} and "json" not in kw
    assert kw["timeout"] == 3


def test_save_methods_return_false_on_error():
    api = ApiClient(BASE, StubHttp(fail=True))
    assert api.save_learn_log("111", 2) is False
    assert api.save_quiz("111", 0, []) is False


def test_admin_scan_pending_false_on_error():
    assert ApiClient(BASE, StubHttp(fail=True)).admin_scan_pending() is False
    http = StubHttp({f"{BASE}/api_scan.php?action=cek_status": {"status": "menunggu"}})
    assert ApiClient(BASE, http).admin_scan_pending() is True
    assert http.calls[0][2]["timeout"] == 1


def test_save_admin_card_posts_json():
    http = StubHttp()
    ApiClient(BASE, http).save_admin_card("999")
    assert http.calls[0][1] == f"{BASE}/api_scan.php?action=simpan_kartu"
    assert http.calls[0][2]["json"] == {"rfid_tag": "999"}


def test_get_raises_api_error_on_failure():
    with pytest.raises(ApiError):
        ApiClient(BASE, StubHttp(fail=True)).get_continents()
    with pytest.raises(ApiError):
        ApiClient(
            BASE, StubHttp({f"{BASE}/api_belajar.php?action=get_materi": {"status": "error"}})
        ).get_continents()
