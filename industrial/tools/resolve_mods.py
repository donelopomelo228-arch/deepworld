#!/usr/bin/env python3
"""Resolve and download approved Modrinth projects for MC 1.20.1 Forge.

Also pulls required Modrinth dependencies recursively, verifies SHA-512,
and writes mods.lock.json.
"""
from __future__ import annotations

import hashlib
import json
import pathlib
import sys
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parents[1]
CONFIG = json.loads((ROOT / "mods.json").read_text("utf-8"))
BUILD = ROOT / "build"
CLIENT_MODS = BUILD / "client" / "mods"
SERVER_MODS = BUILD / "server" / "mods"
API = "https://api.modrinth.com/v2"
UA = "DeepWorldIndustrial/0.2.0 (https://deepworld.site)"


def api_json(path: str):
    req = urllib.request.Request(API + path, headers={"User-Agent": UA})
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    with opener.open(req, timeout=45) as r:
        return json.load(r)


def download(url: str, dest: pathlib.Path, expected_sha512: str):
    dest.parent.mkdir(parents=True, exist_ok=True)
    tmp = dest.with_suffix(dest.suffix + ".part")
    h = hashlib.sha512()
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    with opener.open(req, timeout=180) as r, tmp.open("wb") as f:
        while chunk := r.read(1024 * 1024):
            f.write(chunk)
            h.update(chunk)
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


def project_slug(project_id: str) -> str:
    data = api_json(f"/project/{project_id}")
    return str(data["slug"])


def main():
    CLIENT_MODS.mkdir(parents=True, exist_ok=True)
    SERVER_MODS.mkdir(parents=True, exist_ok=True)

    queue: list[tuple[str, str, bool]] = []
    for entry in CONFIG["required"] + CONFIG.get("optional", []):
        optional = entry in CONFIG.get("optional", [])
        queue.append((entry["slug"], entry.get("side", "both"), optional))

    seen: set[str] = set()
    lock = {
        "schema": 2,
        "minecraft": CONFIG["minecraft"],
        "loader": CONFIG["loader"],
        "mods": [],
        "failures": [],
    }

    while queue:
        slug, side, optional = queue.pop(0)
        if slug in seen:
            continue
        seen.add(slug)
        try:
            version = choose_version(slug)
            file = next((f for f in version["files"] if f.get("primary")), version["files"][0])
            record = {
                "slug": slug,
                "project_id": version["project_id"],
                "version_id": version["id"],
                "version": version["version_number"],
                "filename": file["filename"],
                "url": file["url"],
                "sha512": file["hashes"]["sha512"],
                "sha1": file["hashes"].get("sha1"),
                "size": file["size"],
                "side": side,
                "dependency": slug not in {e["slug"] for e in CONFIG["required"] + CONFIG.get("optional", [])},
            }
            download(file["url"], CLIENT_MODS / file["filename"], record["sha512"])
            if side in ("both", "server"):
                target = SERVER_MODS / file["filename"]
                if not target.exists() or target.stat().st_size != (CLIENT_MODS / file["filename"]).stat().st_size:
                    target.write_bytes((CLIENT_MODS / file["filename"]).read_bytes())
            lock["mods"].append(record)
            print(f"OK {slug}: {record['version']}")

            for dep in version.get("dependencies") or []:
                if dep.get("dependency_type") != "required":
                    continue
                dep_slug = dep.get("project_id") or dep.get("version_id")
                if not dep_slug:
                    continue
                # dependencies usually reference project_id
                try:
                    child = project_slug(str(dep["project_id"])) if dep.get("project_id") else None
                except Exception:
                    child = None
                if child and child not in seen:
                    queue.append((child, side, optional))
        except Exception as exc:
            lock["failures"].append({"slug": slug, "error": str(exc), "optional": optional})
            print(f"FAIL {slug}: {exc}", file=sys.stderr)

    (ROOT / "mods.lock.json").write_text(json.dumps(lock, ensure_ascii=False, indent=2), "utf-8")
    if any(not f["optional"] for f in lock["failures"]):
        raise SystemExit("Some required projects could not be resolved; inspect mods.lock.json")


if __name__ == "__main__":
    main()
