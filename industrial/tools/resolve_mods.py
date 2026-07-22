#!/usr/bin/env python3
"""Resolve and download approved Modrinth projects for MC 1.20.1 Forge.

The script chooses the newest release compatible with the configured game version
and loader, verifies SHA-512 supplied by Modrinth, and writes mods.lock.json.
"""
from __future__ import annotations
import hashlib, json, pathlib, sys, urllib.parse, urllib.request

ROOT = pathlib.Path(__file__).resolve().parents[1]
CONFIG = json.loads((ROOT / "mods.json").read_text("utf-8"))
BUILD = ROOT / "build"
CLIENT_MODS = BUILD / "client" / "mods"
SERVER_MODS = BUILD / "server" / "mods"
API = "https://api.modrinth.com/v2"
UA = "DeepWorldIndustrial/0.1.0 (launcher@deepworld.example)"


def api_json(path: str):
    req = urllib.request.Request(API + path, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, timeout=45) as r:
        return json.load(r)


def download(url: str, dest: pathlib.Path, expected_sha512: str):
    dest.parent.mkdir(parents=True, exist_ok=True)
    tmp = dest.with_suffix(dest.suffix + ".part")
    h = hashlib.sha512()
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, timeout=120) as r, tmp.open("wb") as f:
        while chunk := r.read(1024 * 1024):
            f.write(chunk); h.update(chunk)
    if h.hexdigest().lower() != expected_sha512.lower():
        tmp.unlink(missing_ok=True)
        raise RuntimeError(f"SHA-512 mismatch for {dest.name}")
    tmp.replace(dest)


def choose_version(slug: str):
    game = urllib.parse.quote(json.dumps([CONFIG["minecraft"]]))
    loaders = urllib.parse.quote(json.dumps([CONFIG["loader"]]))
    versions = api_json(f"/project/{slug}/version?game_versions={game}&loaders={loaders}")
    versions = [v for v in versions if v.get("version_type") == "release"] or versions
    if not versions:
        raise RuntimeError(f"No compatible version: {slug}")
    return versions[0]


def main():
    CLIENT_MODS.mkdir(parents=True, exist_ok=True)
    SERVER_MODS.mkdir(parents=True, exist_ok=True)
    lock = {"schema": 1, "minecraft": CONFIG["minecraft"], "loader": CONFIG["loader"], "mods": []}
    failures = []
    for entry in CONFIG["required"] + CONFIG.get("optional", []):
        slug, side = entry["slug"], entry.get("side", "both")
        try:
            version = choose_version(slug)
            file = next((f for f in version["files"] if f.get("primary")), version["files"][0])
            record = {
                "slug": slug, "project_id": version["project_id"], "version_id": version["id"],
                "version": version["version_number"], "filename": file["filename"], "url": file["url"],
                "sha512": file["hashes"]["sha512"], "sha1": file["hashes"].get("sha1"),
                "size": file["size"], "side": side
            }
            download(file["url"], CLIENT_MODS / file["filename"], record["sha512"])
            if side in ("both", "server"):
                target = SERVER_MODS / file["filename"]
                if not target.exists(): target.write_bytes((CLIENT_MODS / file["filename"]).read_bytes())
            lock["mods"].append(record)
            print(f"OK {slug}: {record['version']}")
        except Exception as exc:
            failures.append({"slug": slug, "error": str(exc), "optional": entry in CONFIG.get("optional", [])})
            print(f"FAIL {slug}: {exc}", file=sys.stderr)
    lock["failures"] = failures
    (ROOT / "mods.lock.json").write_text(json.dumps(lock, ensure_ascii=False, indent=2), "utf-8")
    if any(not f["optional"] for f in failures):
        raise SystemExit("Some required projects could not be resolved; inspect mods.lock.json")

if __name__ == "__main__": main()
