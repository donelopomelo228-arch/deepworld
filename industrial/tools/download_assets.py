#!/usr/bin/env python3
"""Download Minecraft asset objects referenced by an asset index.

Use this when building a DeepWorld client release: Forge installer often leaves
assets/indexes in place but does not populate assets/objects. Without objects
the game shows purple/black missing textures and can fail to open worlds.
"""
from __future__ import annotations

import argparse
import concurrent.futures
import json
import pathlib
import re
import sys
import urllib.error
import urllib.request


HASH_RE = re.compile(r"^[a-f0-9]{40}$")
DEFAULT_BASE = "https://resources.download.minecraft.net"


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Download Minecraft assets for a client root")
    parser.add_argument("root", type=pathlib.Path, help="Minecraft root containing assets/indexes")
    parser.add_argument("--index", default="", help="Asset index id (default: auto-detect)")
    parser.add_argument("--base-url", default=DEFAULT_BASE)
    parser.add_argument("--workers", type=int, default=24)
    parser.add_argument("--dry-run", action="store_true")
    return parser.parse_args()


def load_index(root: pathlib.Path, index_id: str) -> tuple[str, dict]:
    indexes = root / "assets" / "indexes"
    if index_id:
        path = indexes / f"{index_id}.json"
        if not path.is_file():
            raise RuntimeError(f"Asset index not found: {path}")
        return index_id, json.loads(path.read_text("utf-8"))
    candidates = sorted(indexes.glob("*.json")) if indexes.is_dir() else []
    if not candidates:
        raise RuntimeError(f"No asset indexes under {indexes}")
    path = max(candidates, key=lambda item: item.stat().st_mtime)
    return path.stem, json.loads(path.read_text("utf-8"))


def main() -> int:
    args = parse_args()
    root = args.root.expanduser().resolve()
    try:
        index_id, data = load_index(root, args.index.strip())
    except Exception as exc:
        print(f"ERROR: {exc}", file=sys.stderr)
        return 2

    objects = data.get("objects") if isinstance(data.get("objects"), dict) else {}
    out = root / "assets" / "objects"
    pending: list[tuple[str, str, int, pathlib.Path]] = []
    for name, meta in objects.items():
        if not isinstance(meta, dict):
            continue
        digest = str(meta.get("hash") or "").lower()
        if not HASH_RE.fullmatch(digest):
            continue
        size = int(meta.get("size") or 0)
        dest = out / digest[:2] / digest
        if dest.is_file() and (size == 0 or dest.stat().st_size == size):
            continue
        pending.append((str(name), digest, size, dest))

    print(f"index={index_id} total={len(objects)} missing={len(pending)}")
    if args.dry_run or not pending:
        return 0

    ok = 0
    failed: list[str] = []

    def fetch(item: tuple[str, str, int, pathlib.Path]) -> tuple[bool, str]:
        name, digest, size, dest = item
        url = f"{args.base_url.rstrip('/')}/{digest[:2]}/{digest}"
        dest.parent.mkdir(parents=True, exist_ok=True)
        tmp = dest.with_suffix(".part")
        try:
            with urllib.request.urlopen(url, timeout=90) as response:
                payload = response.read()
            if size and len(payload) != size:
                raise RuntimeError(f"size mismatch for {name}")
            tmp.write_bytes(payload)
            tmp.replace(dest)
            return True, name
        except (urllib.error.URLError, TimeoutError, OSError, RuntimeError) as exc:
            if tmp.exists():
                tmp.unlink(missing_ok=True)
            return False, f"{name}: {exc}"

    workers = max(1, min(64, args.workers))
    with concurrent.futures.ThreadPoolExecutor(max_workers=workers) as pool:
        for success, detail in pool.map(fetch, pending):
            if success:
                ok += 1
            else:
                failed.append(detail)

    print(f"downloaded={ok} failed={len(failed)}")
    for item in failed[:30]:
        print(f"  - {item}", file=sys.stderr)
    return 1 if failed else 0


if __name__ == "__main__":
    raise SystemExit(main())
