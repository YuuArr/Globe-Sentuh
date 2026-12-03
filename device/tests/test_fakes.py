from fakes import FakeClock, FakeLeds, ScriptedTouch, make_hardware

from globe_sentuh.hardware.base import Hardware


def test_fake_clock_sleep_advances():
    clock = FakeClock()
    clock.sleep(1.5)
    clock.sleep(0.5)
    assert clock.now() == 2.0


def test_scripted_touch_fires_once_at_time():
    clock = FakeClock()
    touch = ScriptedTouch(clock, [(1.0, 4)])
    assert touch.touched_pin() is None
    clock.sleep(1.0)
    assert touch.touched_pin() == 4
    assert touch.touched_pin() is None


def test_fake_leds_record_time():
    clock = FakeClock()
    leds = FakeLeds(clock)
    leds.on(5)
    clock.sleep(2)
    leds.off(5)
    assert leds.history == [("on", 5, 0.0), ("off", 5, 2.0)]


def test_make_hardware_returns_hardware():
    assert isinstance(make_hardware(), Hardware)
