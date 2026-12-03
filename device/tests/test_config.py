from globe_sentuh.config import Config, load_config


def test_load_config_defaults_match_thesis():
    cfg = load_config({})
    assert cfg == Config()
    assert cfg.api_base_url == "http://localhost/globe3"
    assert (cfg.pin_learn, cfg.pin_quiz, cfg.pin_power, cfg.pin_enable) == (12, 17, 24, 25)


def test_load_config_env_override():
    cfg = load_config({"GLOBE_API_URL": "http://x:8080/globe3/", "GLOBE_TTS_CACHE": "/var/tts"})
    assert cfg.api_base_url == "http://x:8080/globe3"
    assert cfg.tts_cache_dir == "/var/tts"
