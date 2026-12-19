#!/usr/bin/env python3
"""
The Terminal Cross (mira.ttc) → The Deck Host

Spawns serve_rom.py (PHP), opens Deck Host, stops with the window.
"""

from __future__ import annotations

import os
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent
# Two levels up is the Pocket ROM collection root, when this ROM sits inside one.
ROM_HOME = ROOT.parents[1]
DECK_HOST_PY = ROM_HOME / "Maker_CC" / "ROM_DECK" / "shell" / "deck_host.py"
PORT = os.environ.get("TTC_PORT", os.environ.get("SDK_IMPORT_PORT", "43362"))
URL = os.environ.get("SDK_IMPORT_URL", f"http://127.0.0.1:{PORT}/")
HEALTH = os.environ.get("SDK_IMPORT_HEALTH", f"http://127.0.0.1:{PORT}/api/health")


def _glass_root() -> str:
    """GLASS_LOGS_ROOT: env, then the Glass Compost setting inside a Pocket ROM collection,
    then a local ./glass folder in this ROM (standalone checkout)."""
    if os.environ.get("GLASS_LOGS_ROOT"):
        return os.environ["GLASS_LOGS_ROOT"]
    local = ROM_HOME / "Maker_ELLE" / "GLASS-COMPOST" / "data-root.local"
    if local.is_file():
        for line in local.read_text(encoding="utf-8").splitlines():
            k, _, v = line.strip().partition("=")
            if k.strip() == "GLASS_LOGS_ROOT" and v.strip():
                return v.strip()
    return str(ROOT / "glass")


GLASS = _glass_root()
from serve_rom import find_php  # noqa: E402

PHP = find_php()


def main() -> int:
    if not (ROOT / "serve_rom.py").is_file():
        print(f"serve_rom.py missing under {ROOT}", file=sys.stderr)
        return 1
    if not DECK_HOST_PY.is_file():
        print(f"The Deck Host not found: {DECK_HOST_PY}", file=sys.stderr)
        return 1
    if not (Path(PHP).is_file() or __import__("shutil").which(PHP)):
        print(f"PHP not found: {PHP}", file=sys.stderr)
        print("Set SDK_IMPORT_PHP to your php.exe", file=sys.stderr)
        return 1

    if not (ROOT / "work" / "catalog.json").is_file():
        print("[sdk-import] no work/catalog.json yet — run run-catalog.bat if desk is empty")

    env = os.environ.copy()
    env["GLASS_LOGS_ROOT"] = GLASS
    env["TTC_PORT"] = PORT
    env["SDK_IMPORT_PORT"] = PORT
    env["SDK_IMPORT_PHP"] = PHP

    # Same shape as loreBOX: python + one script (no path-in-quotes spawn hell)
    server_cmd = f"{sys.executable} serve_rom.py"

    cmd = [
        sys.executable,
        str(DECK_HOST_PY),
        "--title",
        "The Terminal Cross",
        "--url",
        URL,
        "--health",
        HEALTH,
        "--health-timeout",
        "25",
        "--spawn",
        server_cmd,
        "--spawn-cwd",
        str(ROOT),
    ]
    print("The Terminal Cross · mira.ttc · The Deck Host")
    print(f"  url:   {URL}")
    print(f"  glass: {GLASS}")
    print(f"  php:   {PHP}")
    print(f"  spawn: {server_cmd}")
    return subprocess.call(cmd, env=env)


if __name__ == "__main__":
    raise SystemExit(main())
