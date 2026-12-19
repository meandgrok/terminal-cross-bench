# Store + sealed exports

The Terminal Cross keeps its glass import work under `work/`, apart from the station notes in `library/`.

## What is not the store

| Thing | Role |
|-------|------|
| glass folder (`GLASS_LOGS_ROOT`, or `./glass`) | Read-only chat-log exports (OT/NT). Never rewritten. |
| `work/wip/` | Scratch while cutting |
| `work/glass/` | Per-log extracts for the desk (runtime) |

## Sealed exports

Selections cut from the glass logs on the IO station's IMPORTS / EXPORTS rooms are sealed as **`.glassbox`** files: a box you can look inside.

| Piece | Form |
|--------|------|
| File | `{import_order}-{OT\|NT\|BN}-{face}[.{part}].glassbox` |
| Example | `001-OT-008.1.glassbox` |
| Message chip | `{export_id}.{bag_seq}`, e.g. `001-OT-008.1.0` |
| import_order | Minted once, 001…, at first seal |
| Testament | **OT** · **NT** · **BN** (both) |
| bag_seq | Index inside this glassbox section |
| glass_seq | Original sequence in the full log (kept for return-to-log) |

Schema: `glassbox.v1` · path: `work/exports/`

## Law

- Glass is never rewritten.
- The store holds what you sealed, not the whole glass pile.
