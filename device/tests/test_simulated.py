import pytest

from globe_sentuh.hardware.simulated import (
    EndOfInput,
    SimulatedInput,
    bind_continents,
    build_simulated_hardware,
)
from globe_sentuh.models import Continent

CONTINENTS = [
    Continent(2, "Afrika", 6, 26, "-"),
    Continent(1, "Asia", 5, 21, "-"),
]


def make(lines):
    out = []
    inp = SimulatedInput(lines, out=out.append)
    hw = build_simulated_hardware(inp, clock_scale=0.0)
    bind_continents(hw, CONTINENTS)
    return hw, out


def test_touch_key_maps_to_sensor_pin():
    hw, out = make(["1", "2"])
    assert hw.touch.touched_pin() == 5  # key 1 = lowest continent id (Asia)
    assert hw.touch.touched_pin() == 6
    assert any("1 = Asia" in line for line in out)


def test_tap_command_returns_uid():
    hw, _ = make(["tap 100000000001"])
    assert hw.rfid.read_uid_nonblocking() == "100000000001"


def test_reads_only_consume_their_own_kind():
    hw, _ = make(["b", "1"])
    assert hw.touch.touched_pin() is None
    assert hw.buttons.quiz_pressed() is False
    assert hw.buttons.learn_pressed() is True
    assert hw.touch.touched_pin() == 5


def test_say_command_feeds_microphone():
    hw, _ = make(["say Benua Asia"])
    assert hw.mic.listen(4, 4) == "benua asia"


def test_microphone_times_out_with_empty_string():
    out = []
    inp = SimulatedInput(None, out=out.append, read_stdin=False)
    hw = build_simulated_hardware(inp, clock_scale=0.0)
    assert hw.mic.listen(0.05, 0.05) == ""


def test_simulated_ignores_unknown_commands():
    hw, out = make(["9", "", "xyz", "m"])
    assert hw.buttons.quiz_pressed() is True
    assert sum("Perintah tidak dikenal" in line for line in out) == 2  # "9" and "xyz"


def test_speaker_and_leds_print():
    hw, out = make([])
    hw.speaker.say("k", "Halo")
    hw.leds.on(21)
    assert "[SUARA] Halo" in out
    assert "[LED] Asia NYALA" in out


def test_end_of_script_raises():
    hw, _ = make(["tap 1"])
    hw.rfid.read_uid_nonblocking()
    with pytest.raises(EndOfInput):
        hw.rfid.read_uid_nonblocking()


def test_quit_raises():
    hw, _ = make(["quit"])
    with pytest.raises(EndOfInput):
        hw.buttons.learn_pressed()


def test_comment_lines_are_ignored_silently():
    hw, out = make(["# a comment", "  # indented", "m"])
    assert hw.buttons.quiz_pressed() is True
    assert not any("Perintah tidak dikenal" in line for line in out)


def test_card_reader_drops_commands_that_do_nothing_while_waiting_for_a_card():
    # On the real device, pressing a button or touching the globe while it
    # waits for a card has no effect; the command must not block the reader.
    hw, out = make(["m", "say asia", "1", "tap 100000000001"])
    assert hw.rfid.read_uid_nonblocking() == "100000000001"
    assert sum("diabaikan" in line for line in out) == 3


def test_script_with_leftover_commands_still_ends():
    hw, _ = make(["say asia"])
    with pytest.raises(EndOfInput):
        hw.rfid.read_uid_nonblocking()


def test_microphone_drops_non_voice_commands():
    hw, out = make(["1", "b", "say eropa"])
    assert hw.mic.listen(4, 4) == "eropa"
    assert sum("diabaikan" in line for line in out) == 2


def test_button_prompt_skips_a_stale_command():
    # A second card tap at the "blue or red button" prompt does nothing on the
    # real globe; it must not block the buttons forever.
    hw, out = make(["tap 100000000001", "b"])
    for _ in range(3):
        if hw.buttons.learn_pressed() or hw.buttons.quiz_pressed():
            break
    else:
        pytest.fail("button press never arrived")
    assert any("diabaikan: tap 100000000001" in line for line in out)


def test_learn_mode_skips_a_stale_command():
    hw, out = make(["say asia", "b", "m"])
    pressed = False
    for _ in range(5):
        hw.touch.touched_pin()
        if hw.buttons.quiz_pressed():
            pressed = True
            break
    assert pressed
    assert sum("diabaikan" in line for line in out) == 2  # "say asia" and "b"


def test_command_for_another_device_in_same_poll_is_not_dropped():
    hw, out = make(["m"])
    assert hw.touch.touched_pin() is None
    assert hw.buttons.quiz_pressed() is True
    assert not any("diabaikan" in line for line in out)
