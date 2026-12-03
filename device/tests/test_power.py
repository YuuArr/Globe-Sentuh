from fakes import FakeClock

from globe_sentuh.config import Config
from globe_sentuh.power import classify_press, measure_press

CFG = Config()


def test_classify_press_table():
    assert classify_press(0.05, True, CFG) == "ignore"
    assert classify_press(0.1, True, CFG) == "shutdown"
    assert classify_press(2.9, True, CFG) == "shutdown"
    assert classify_press(3.0, False, CFG) == "reboot"
    assert classify_press(3.0, True, CFG) == "ignore"


def test_measure_press_released_early():
    clock = FakeClock()
    states = iter([False, False, False, True, True])  # released on the 4th check, confirmed
    held, released = measure_press(lambda: next(states), clock, CFG)
    assert released is True
    assert 0.1 <= held < 3.0


def test_measure_press_held_until_reboot():
    clock = FakeClock()
    held, released = measure_press(lambda: False, clock, CFG)
    assert released is False and held >= 3.0


def test_measure_press_bounce_is_not_release():
    clock = FakeClock()
    states = iter([True, False] + [False] * 100)  # brief HIGH then LOW again = bounce
    held, released = measure_press(lambda: next(states), clock, CFG)
    assert released is False
