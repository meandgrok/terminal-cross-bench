![The Terminal Cross](header.png)

# The Terminal Cross · mira.ttc

**Early-stage production — runs.**

The Terminal Cross is a local terminal workbench with a station for each color. Every station keeps its own files, and the green IO station also has a glass import desk for reading and sealing chat-log exports. Notes are saved as rosedoc packages.

A dual-station terminal workbench by Dani and Grok · ALICE_BOX ([alicebox.io](https://alicebox.io), [dani@alicebox.io](mailto:dani@alicebox.io)), shared as part of [me & grok](https://github.com/meandgrok).

Port: **43362** (loopback only, `127.0.0.1`).

![The Terminal Cross welcome room on the green IOX station](screenshot.png)

## What it does

- **Stations:** the rail chip switches between six stations, each with its own color and its own files folder: IOX (green), ABX (red), CUX (amber), DRX (purple and teal), OSX (BIOS blue), and DCO.
- **FILES:** write, edit, and organize notes per station. Each note is a `library/{station}/<name>.rosedoc/` package holding `rosedoc.yaml`, `file.md`, `meta.yaml`, `cu-tags.yaml`, and `cabinet.notes`. Notes can sit in folders, and `media:m.HEX` image embeds are shown from `media/`.
- **MAIL:** station-to-station mail, stored as JSON under `mail/messages/`. Outside mail can be injected with `tools/mail_inject.php` or `POST /api/mail/inject`.
- **DOSSIER:** a persons-and-factions dossier on the ABX station.
- **IMPORTS / EXPORTS (IOX only):** browse a catalog of chat-log exports ("glass"), search them, and seal selected pieces as `.glassbox` files under `work/exports/`.
- **Skins:** the shared Pocket ROM skin loader (`.dsc` skins) with a theme picker in the deck menu.

## Requirements

- **PHP 8 or newer.** The desk is a PHP app served by PHP's built-in web server. Put `php` on your PATH, or set `SDK_IMPORT_PHP` to the full path of `php` (`php.exe` on Windows). On Windows, XAMPP's `C:\xampp\php\php.exe` is also found automatically.
- **Python 3** for the launcher scripts (standard library only). You can skip Python and start PHP directly (see below).

## Quick start

From the repository root:

```
python run-standalone.py
```

This starts the PHP server and opens [http://127.0.0.1:43362/](http://127.0.0.1:43362/) in your browser. Use `python run-standalone.py --no-open` to start it without opening a browser, and press Ctrl+C to stop it. On Windows, `run.bat` does the same thing when ROM DECK is not beside it.

To start PHP directly without Python:

```
php -S 127.0.0.1:43362 -t public public/router.php
```

Set `TTC_PORT` to use a port other than 43362.

## Where data lives

| What | Where |
|------|-------|
| Station notes | `library/{io,ab,cu,dr,osx,dc}/` |
| Mail | `mail/messages/` |
| Media for `media:m.HEX` embeds | `media/` |
| Glass catalog, extracts, and sealed `.glassbox` exports | `work/` |
| ABX dossier | `work/dossier/` |

The halls ship empty. Notes, mail, and work files you create stay on your own machine.

### Glass logs (optional)

The IMPORTS rooms only need chat-log exports if you want to use them. Point `GLASS_LOGS_ROOT` at a folder holding `ot/conversations.json` and `nt/`, or put them in a `glass/` folder in this repository. Then build the catalog:

```
python tools/tree_core_catalog.py
```

(On Windows, `run-catalog.bat` does the same.) Without glass logs, the IMPORTS desk simply says there is no catalog yet; every other room works.

## With ROM DECK

The Terminal Cross is a Pocket ROM. Inside a Pocket ROM collection it opens in the [ROM DECK](https://github.com/meandgrok/rom-deck-surface) Deck Host window through `run-in-deck-host.py` (the host runs `python serve_rom.py`), and it uses the collection's shared skins when they are present. A standalone clone needs neither: `/skins/` is served from the bundled `vendor/skins` copy, and it never creates a `.mypi/` folder.

## Notes

- `LIBRARY.md` describes the FILES library layout, and `STORE.md` describes the sealed `.glassbox` export naming.
