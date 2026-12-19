#!/usr/bin/env python3
"""The Terminal Cross standalone launcher: starts the PHP desk server and opens it in the browser.

    python run-standalone.py            # start and open http://127.0.0.1:43362/
    python run-standalone.py --no-open  # start without opening a browser

Needs PHP 8 or newer (php on PATH, or set SDK_IMPORT_PHP to the php executable).
Set TTC_PORT to use a different port. Press Ctrl+C, or send SIGTERM, to stop.
No Deck Host is needed, and nothing creates a .mypi/ folder.
"""

from __future__ import annotations

import os
import shutil
import signal
import subprocess
import sys
import threading
import time
import urllib.request
import webbrowser
from pathlib import Path

ROOT = Path(__file__).resolve().parent
sys.path.insert(0, str(ROOT))
from serve_rom import find_php  # noqa: E402

PUBLIC = ROOT / "public"
ROUTER = PUBLIC / "router.php"
PORT = os.environ.get("TTC_PORT", os.environ.get("SDK_IMPORT_PORT", "43362"))
URL = f"http://127.0.0.1:{PORT}/"
HEALTH = f"http://127.0.0.1:{PORT}/api/health"


def healthy() -> bool:
    try:
        with urllib.request.urlopen(HEALTH, timeout=2) as r:
            return r.status == 200
    except Exception:
        return False


def main() -> int:
    php = find_php()
    if not (Path(php).is_file() or shutil.which(php)):
        print(f"PHP not found: {php}", file=sys.stderr)
        print("Install PHP 8+ and put it on PATH, or set SDK_IMPORT_PHP to php(.exe).", file=sys.stderr)
        return 1
    if healthy():
        print(f"The Terminal Cross is already running at {URL}")
        if "--no-open" not in sys.argv:
            webbrowser.open(URL)
        return 0

    env = os.environ.copy()
    env.setdefault("GLASS_LOGS_ROOT", "")
    if not env["GLASS_LOGS_ROOT"]:
        env.pop("GLASS_LOGS_ROOT")
    argv = [php, "-S", f"127.0.0.1:{PORT}", "-t", str(PUBLIC), str(ROUTER)]
    print("The Terminal Cross  mira.ttc")
    print(f"  url:   {URL}")
    print(f"  glass: {env.get('GLASS_LOGS_ROOT', str(ROOT / 'glass'))}")
    proc = subprocess.Popen(argv, cwd=str(ROOT), env=env)

    def stop(*_: object) -> None:
        if proc.poll() is None:
            proc.terminate()

    signal.signal(signal.SIGINT, stop)
    signal.signal(signal.SIGTERM, stop)

    for _ in range(50):
        if healthy() or proc.poll() is not None:
            break
        time.sleep(0.2)
    if healthy():
        print(f"  ready: {HEALTH}")
        if "--no-open" not in sys.argv:
            threading.Thread(target=webbrowser.open, args=(URL,), daemon=True).start()
    try:
        return int(proc.wait() or 0)
    except KeyboardInterrupt:
        stop()
        return 0


if __name__ == "__main__":
    raise SystemExit(main())
