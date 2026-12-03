import importlib

import pytest
import test_session as ts

from globe_sentuh import __main__ as cli


def test_rpi_module_imports_without_rpi_libs():
    importlib.import_module("globe_sentuh.hardware.rpi")


def test_main_exit_code_on_api_down(tmp_path):
    script = tmp_path / "empty.txt"
    script.write_text("")
    code = cli.main(
        ["--simulate", "--fast", "--script", str(script), "--api-url", "http://127.0.0.1:9/globe3"]
    )
    assert code == 1


def test_main_simulated_script_runs(tmp_path, monkeypatch, capsys):
    api = ts.FakeApi()
    monkeypatch.setattr(cli, "ApiClient", lambda url: api)
    script = tmp_path / "demo.txt"
    script.write_text(
        "\n".join(["tap 999", "tap 111", "b", "1", "2", "m", "tap 111", "m"] + ["say asia"] * 10)
    )
    assert cli.main(["--simulate", "--fast", "--script", str(script)]) == 0
    out = capsys.readouterr().out
    assert "Identitas tidak dikenali" in out
    assert "[LED] Asia NYALA" in out
    assert api.learn_logs == [("111", 1), ("111", 2)]
    assert api.quizzes[0][1] == 100


def test_seed_makes_question_order_repeatable(monkeypatch):
    seen = []
    monkeypatch.setattr(cli, "GlobeApp", lambda hw, api, cfg, rng=None: seen.append(rng) or 1 / 0)
    with pytest.raises(ZeroDivisionError):
        cli.main(["--simulate", "--fast", "--seed", "7", "--script", "/dev/null"])
    assert seen[0].random() == __import__("random").Random(7).random()


@pytest.mark.parametrize(
    ("argv", "env", "expected"),
    [
        ([], {}, "http://localhost:8080/globe3"),
        ([], {"GLOBE_API_URL": "http://pi.local/globe3"}, "http://pi.local/globe3"),
        (["--api-url", "http://x:9/g/"], {}, "http://x:9/g"),
    ],
)
def test_simulation_defaults_to_docker_port(monkeypatch, argv, env, expected):
    urls = []
    monkeypatch.setattr(cli, "ApiClient", lambda url: urls.append(url) or 1 / 0)
    monkeypatch.setattr(cli.os, "environ", env)
    with pytest.raises(ZeroDivisionError):
        cli.main(["--simulate", "--fast", "--script", "/dev/null", *argv])
    assert urls == [expected]
