#!/usr/bin/env python3
"""Offline validation for DeepWorld Launcher schema=2 manifests."""
from __future__ import annotations
import argparse, json, re
from pathlib import PurePosixPath, Path

HASH = re.compile(r"^[a-f0-9]{64}$")
SLUG = re.compile(r"^[a-z0-9-]{2,100}$")
VERSION = re.compile(r"^[A-Za-z0-9._-]{1,50}$")
PLATFORMS = {"windows-x64", "windows-arm64", "linux-x64", "linux-arm64", "macos-x64", "macos-arm64"}

def safe_path(value: object, label: str) -> str:
    text = str(value).replace("\\", "/").strip()
    path = PurePosixPath(text)
    if not text or text.startswith("/") or ".." in path.parts or "\0" in text:
        raise ValueError(f"Unsafe {label}: {text}")
    return text

def url(value: object, label: str) -> str:
    text = str(value).strip()
    if not (text.startswith("https://") or text.startswith("/")):
        raise ValueError(f"Invalid {label}: {text}")
    return text

def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("manifest", type=Path)
    args = parser.parse_args()
    data = json.loads(args.manifest.read_text(encoding="utf-8"))
    if data.get("schema") != 2: raise ValueError("schema must be 2")
    if not SLUG.fullmatch(str(data.get("slug", ""))): raise ValueError("invalid slug")
    if not VERSION.fullmatch(str(data.get("version", ""))): raise ValueError("invalid version")
    if data.get("channel") not in {"stable", "beta", "alpha"}: raise ValueError("invalid channel")
    seen = set(); total = 0
    files = data.get("files")
    if not isinstance(files, list) or len(files) > 150000: raise ValueError("invalid files")
    for item in files:
        path = safe_path(item.get("path"), "file path").lower()
        if path in seen: raise ValueError(f"duplicate path: {path}")
        seen.add(path); url(item.get("url"), "file url")
        for mirror in item.get("mirrors", []): url(mirror, "mirror")
        if not HASH.fullmatch(str(item.get("sha256", "")).lower()): raise ValueError(f"invalid hash: {path}")
        size = int(item.get("size", -1));
        if size < 0: raise ValueError(f"invalid size: {path}")
        total += size
    launch = data.get("launch", {})
    if not launch.get("main_class"): raise ValueError("launch.main_class is required")
    if not launch.get("classpath"): raise ValueError("launch.classpath is required")
    safe_path(launch.get("working_directory", "."), "working directory")
    for item in launch.get("classpath", []): safe_path(item, "classpath")
    java = data.get("java", {})
    if not (8 <= int(java.get("major", 0)) <= 30): raise ValueError("invalid Java major")
    for platform, package in java.get("packages", {}).items():
        if platform not in PLATFORMS: raise ValueError(f"invalid Java platform: {platform}")
        url(package.get("url"), "Java url")
        if not HASH.fullmatch(str(package.get("sha256", "")).lower()): raise ValueError("invalid Java hash")
        safe_path(package.get("executable"), "Java executable")
    if int(data.get("total_files", len(files))) != len(files): raise ValueError("total_files mismatch")
    if int(data.get("total_size", total)) != total: raise ValueError("total_size mismatch")
    print(f"OK: {args.manifest} ({len(files)} files, {total} bytes)")

if __name__ == "__main__": main()
