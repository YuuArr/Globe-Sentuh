"""Command line entry point.

python -m globe_sentuh                     # on the Raspberry Pi
python -m globe_sentuh --simulate          # on any computer, keyboard input
python -m globe_sentuh --simulate --script examples/demo.txt --fast
"""

from __future__ import annotations

import argparse
import logging
import os
import random
from dataclasses import replace
from pathlib import Path

from .api_client import ApiClient
from .config import load_config
from .session import GlobeApp

# Where docker compose publishes the web stack (see docker-compose.yml).
SIMULATION_API_URL = "http://localhost:8080/globe3"


def parse_args(argv: list[str] | None) -> argparse.Namespace:
    p = argparse.ArgumentParser(prog="globe-sentuh", description=__doc__.splitlines()[0])
    p.add_argument("--simulate", action="store_true", help="run without Raspberry Pi hardware")
    p.add_argument("--script", type=Path, help="(simulation) read commands from a file")
    p.add_argument(
        "--seed", type=int, help="(simulation) fixed random seed, so quiz questions repeat"
    )
    p.add_argument("--fast", action="store_true", help="(simulation) do not wait in real time")
    p.add_argument("--audio", action="store_true", help="(simulation) speak aloud with gTTS")
    p.add_argument("--api-url", help="base URL of the PHP API, e.g. http://localhost:8080/globe3")
    p.add_argument("-v", "--verbose", action="store_true", help="debug logging")
    return p.parse_args(argv)


def main(argv: list[str] | None = None) -> int:
    args = parse_args(argv)
    logging.basicConfig(
        level=logging.DEBUG if args.verbose else logging.WARNING,
        format="%(levelname)s %(name)s: %(message)s",
    )
    cfg = load_config(os.environ)
    if args.api_url:
        cfg = replace(cfg, api_base_url=args.api_url.rstrip("/"))
    elif args.simulate and "GLOBE_API_URL" not in os.environ:
        cfg = replace(cfg, api_base_url=SIMULATION_API_URL)

    if args.simulate:
        from .hardware.simulated import (
            SimulatedInput,
            bind_continents,
            build_simulated_hardware,
        )

        lines = args.script.read_text(encoding="utf-8").splitlines() if args.script else None
        speaker = None
        if args.audio:
            from .hardware.rpi import GttsSpeaker

            speaker = GttsSpeaker(cfg.tts_cache_dir)
        hw = build_simulated_hardware(
            SimulatedInput(lines), clock_scale=0.0 if args.fast else 1.0, speaker=speaker
        )
    else:
        from .hardware.rpi import build_rpi_hardware

        hw = build_rpi_hardware(cfg)

    rng = random.Random(args.seed) if args.seed is not None else None
    app = GlobeApp(hw, ApiClient(cfg.api_base_url), cfg, rng=rng)
    try:
        if not app.load_data():
            return 1
        if args.simulate:
            bind_continents(hw, list(app.continents.values()))
        else:
            from .hardware.rpi import install_power_button

            install_power_button(hw, cfg)
        while True:
            app.run_cycle()
    except KeyboardInterrupt:
        return 0
    finally:
        hw.leds.all_off()
        hw.cleanup()


if __name__ == "__main__":
    raise SystemExit(main())
