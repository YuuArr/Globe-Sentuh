# Adaptive quiz (Dynamic Difficulty Adjustment)

Code: [`device/globe_sentuh/adaptive.py`](../device/globe_sentuh/adaptive.py) (rules)
and `GlobeApp.run_quiz_mode` in [`session.py`](../device/globe_sentuh/session.py)
(flow). Tests: `device/tests/test_adaptive.py`, `device/tests/test_session.py`.

## Rules

| Item | Value |
| --- | --- |
| Questions per quiz | 10 |
| Levels | 1 (mudah / easy), 2 (sedang / medium), 3 (sulit / hard) |
| Starting level | 1 |
| Attempts per question | 3 |
| Points | 10 per question answered correctly (on any attempt) |
| After a correct answer | level + 1, at most 3 |
| After 3 wrong attempts | level − 1, at least 1; the correct continent is spoken and its LED lights |

**Choosing a question.** A random question of the current level that has not been
asked in this quiz. If all of them were asked, questions of that level are reused.
(Refactor addition: if a level has no questions at all, the nearest level that has
some is used, preferring the easier one.)

**Answer types.**
- `sentuh` (touch): the student has 10 seconds to touch a continent; the touched
  sensor must belong to the question's continent. No touch counts as a wrong attempt.
- `suara` (voice): the microphone listens; the answer is correct if the recognised
  text contains the question's keyword (case-insensitive), e.g. keyword `everest`
  matches "gunung everest".

## Worked example (thesis journal, Table 3.9)

| Round | Level | Result | Points | Next level |
| --- | --- | --- | --- | --- |
| 1 | 1 easy | correct (1st try) | 10 | 2 |
| 2 | 2 medium | correct | 10 | 3 |
| 3 | 3 hard | wrong ×3 | 0 | 2 |
| 4 | 2 medium | wrong ×3 | 0 | 1 |
| 5 | 1 easy | correct | 10 | 2 |
| 6 | 2 medium | correct | 10 | 3 |
| 7 | 3 hard | correct | 10 | 3 (max) |
| 8 | 3 hard | wrong ×3 | 0 | 2 |
| 9 | 2 medium | correct | 10 | 3 |
| 10 | 3 hard | correct | 10 | — |

`test_reproduces_thesis_table_3_9` replays this table against `next_level`.

## Why these rules

A student who keeps answering correctly reaches harder questions within two
questions; a student who struggles drops back to easy ones instead of failing hard
questions repeatedly. The rules are simple enough for a teacher to explain and for
the session to be reconstructed from the saved per-question results.
