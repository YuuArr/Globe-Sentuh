"""HTTP client for the PHP API served by the web admin.

URLs, parameters, encodings (form vs JSON) and timeouts match probe14.py so the
refactored device works against the unchanged thesis server.
"""

from __future__ import annotations

import logging

import requests

from .models import AnswerRecord, Continent, Question

log = logging.getLogger(__name__)


class ApiError(Exception):
    """The server could not be reached or answered with an error."""


class ApiClient:
    def __init__(self, base_url: str, http: requests.Session | None = None) -> None:
        self.base = base_url.rstrip("/")
        self.http = http or requests.Session()

    def _get_json(self, url: str, timeout: float) -> dict:
        try:
            return self.http.get(url, timeout=timeout).json()
        except (requests.RequestException, ValueError) as exc:
            raise ApiError(f"GET {url} failed: {exc}") from exc

    def _get_success_data(self, url: str) -> list[dict]:
        body = self._get_json(url, timeout=5)
        if body.get("status") != "success":
            raise ApiError(f"GET {url} returned {body!r}")
        return body.get("data", [])

    def get_continents(self) -> list[Continent]:
        rows = self._get_success_data(f"{self.base}/api_belajar.php?action=get_materi")
        return [Continent.from_api(r) for r in rows]

    def get_questions(self, level: int, limit: int = 100) -> list[Question]:
        url = f"{self.base}/api_soal.php?action=get_soal&level={level}&limit={limit}"
        return [Question.from_api(r, level) for r in self._get_success_data(url)]

    def check_student(self, uid: str) -> str | None:
        """Student name for a registered card, None for an unknown card."""
        body = self._get_json(f"{self.base}/api_cek_siswa.php?rfid={uid}", timeout=5)
        return body.get("nama_siswa") if body.get("status") == "terdaftar" else None

    def admin_scan_pending(self) -> bool:
        """True when a teacher pressed "scan card" in the web admin."""
        try:
            body = self._get_json(f"{self.base}/api_scan.php?action=cek_status", timeout=1)
        except ApiError:
            return False
        return body.get("status") == "menunggu"

    def save_admin_card(self, uid: str) -> None:
        url = f"{self.base}/api_scan.php?action=simpan_kartu"
        try:
            self.http.post(url, json={"rfid_tag": uid}, timeout=3)
        except requests.RequestException as exc:
            raise ApiError(f"POST {url} failed: {exc}") from exc

    def save_learn_log(self, uid: str | None, continent_id: int) -> bool:
        url = f"{self.base}/api_belajar.php?action=save_log"
        try:
            self.http.post(url, data={"rfid_tag": uid, "id_benua": continent_id}, timeout=3)
            return True
        except requests.RequestException as exc:
            log.warning("learning log not saved: %s", exc)
            return False

    def save_quiz(self, uid: str | None, score: int, details: list[AnswerRecord]) -> bool:
        url = f"{self.base}/api_soal.php?action=save_riwayat"
        payload = {
            "rfid_tag": uid,
            "skor_total": score,
            "detail_soal": [d.to_payload() for d in details],
        }
        try:
            self.http.post(url, json=payload, timeout=5)
            return True
        except requests.RequestException as exc:
            log.warning("quiz result not saved: %s", exc)
            return False
