#!/usr/bin/env python3
"""Generate a DeepWorld Launcher manifest (schema=2) from a prepared client directory."""
from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
from pathlib import Path
from urllib.parse import quote

EXCLUDED_NAMES = {"manifest.json", "installed.json", ".DS_Store", "Thumbs.db", "desktop.ini"}
EXCLUDED_PARTS = {"logs", "crash-reports", "screenshots", "saves", "resourcepacks-local", ".git"}
VALID_SLUG = re.compile(r"^[a-z0-9-]{2,100}$")
VALID_VERSION = re.compile(r"^[A-Za-z0-9._-]{1,50}$")
PLATFORMS = {"windows-x64", "windows-arm64", "linux-x64", "linux-arm64", "macos-x64", "macos-arm64"}


def sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def read_object(path: Path | None, label: str) -> dict:
    if path is None:
        return {}
    value = json.loads(path.read_text(encoding="utf-8"))
    if not isinstance(value, dict):
        raise SystemExit(f"{label} must contain a JSON object")
    return value


def encoded_url(base: str, relative: Path) -> str:
    encoded = "/".join(quote(part, safe="@()+[]-._~") for part in relative.parts)
    return base.rstrip("/") + "/" + encoded


def main() -> None:
    parser = argparse.ArgumentParser(description="Generate DeepWorld Launcher manifest schema=2")
    parser.add_argument("directory", type=Path, help="Prepared Minecraft client directory")
    parser.add_argument("--slug", required=True)
    parser.add_argument("--version", required=True)
    parser.add_argument("--channel", choices=["stable", "beta", "alpha"], default="stable")
    parser.add_argument("--base-url", required=True, help="HTTPS directory containing the prepared files")
    parser.add_argument("--mirror-url", action="append", default=[], help="Optional mirror base URL; repeatable")
    parser.add_argument("--launch-profile", type=Path, required=True, help="JSON with main_class/classpath/jvm_args/game_args")
    parser.add_argument("--java-profile", type=Path, help="JSON with Java major/vendor/packages")
    parser.add_argument("--delete-list", type=Path, help="UTF-8 file with obsolete paths, one per line")
    parser.add_argument("--output", type=Path, default=Path("manifest.json"))
    args = parser.parse_args()

    root = args.directory.resolve()
    if not root.is_dir():
        raise SystemExit(f"Directory not found: {root}")
    if not VALID_SLUG.fullmatch(args.slug):
        raise SystemExit("--slug must match [a-z0-9-]{2,100}")
    if not VALID_VERSION.fullmatch(args.version):
        raise SystemExit("Invalid --version")
    all_bases = [args.base_url, *args.mirror_url]
    if any(not value.startswith("https://") for value in all_bases):
        raise SystemExit("All base URLs must use HTTPS")

    launch = read_object(args.launch_profile, "launch profile")
    if not launch.get("main_class") or not isinstance(launch.get("classpath"), list) or not launch["classpath"]:
        raise SystemExit("launch profile requires main_class and non-empty classpath")
    launch.setdefault("jvm_args", [])
    launch.setdefault("game_args", [])
    launch.setdefault("working_directory", ".")
    launch.setdefault("natives_directory", "")
    launch.setdefault("environment", {})

    java = read_object(args.java_profile, "Java profile") or {"major": 21, "vendor": "", "packages": {}}
    java.setdefault("major", 21)
    java.setdefault("vendor", "")
    java.setdefault("packages", {})
    for platform, package in java["packages"].items():
        if platform not in PLATFORMS:
            raise SystemExit(f"Unsupported Java platform: {platform}")
        if not isinstance(package, dict):
            raise SystemExit(f"Java package {platform} must be an object")
        for field in ("url", "sha256", "size", "archive", "executable"):
            if field not in package:
                raise SystemExit(f"Java package {platform} misses {field}")
        package.setdefault("mirrors", [])

    files: list[dict] = []
    total_size = 0
    for path in sorted(root.rglob("*")):
        if not path.is_file() or path.name in EXCLUDED_NAMES:
            continue
        relative = path.relative_to(root)
        if any(part in EXCLUDED_PARTS for part in relative.parts):
            continue
        size = path.stat().st_size
        total_size += size
        files.append({
            "path": relative.as_posix(),
            "url": encoded_url(args.base_url, relative),
            "mirrors": [encoded_url(base, relative) for base in args.mirror_url],
            "size": size,
            "sha256": sha256(path),
            "executable": os.access(path, os.X_OK),
        })

    delete: list[str] = []
    if args.delete_list:
        for line in args.delete_list.read_text(encoding="utf-8").splitlines():
            value = line.strip().replace("\\", "/")
            if value and not value.startswith("#"):
                delete.append(value)

    manifest = {
        "schema": 2,
        "slug": args.slug,
        "version": args.version,
        "channel": args.channel,
        "java": java,
        "files": files,
        "delete": sorted(set(delete)),
        "launch": launch,
        "total_files": len(files),
        "total_size": total_size,
    }
    args.output.parent.mkdir(parents=True, exist_ok=True)
    args.output.write_text(json.dumps(manifest, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"Written {args.output}: {len(files)} files, {total_size / 1024 / 1024:.1f} MiB")


if __name__ == "__main__":
    main()
