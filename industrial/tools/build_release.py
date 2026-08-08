#!/usr/bin/env python3
"""Build an immutable DeepWorld Launcher release from an imported modpack."""
from __future__ import annotations

import argparse
import hashlib
import json
import pathlib
import shutil
import sys
import time
import urllib.parse
from typing import Any, Iterable

CHUNK = 1024 * 1024
EXCLUDE_NAMES = {
    "manifest.json",
    "installed.json",
    ".DS_Store",
    "Thumbs.db",
    ".gitignore",
    ".gitkeep",
    ".gitattributes",
}


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Build DeepWorld launcher manifest and CDN staging tree")
    parser.add_argument("--client", type=pathlib.Path, default=pathlib.Path("build/imported/client"))
    parser.add_argument("--runtime", type=pathlib.Path, action="append", default=[], help="Additional runtime roots to merge")
    parser.add_argument("--import-profile", type=pathlib.Path, default=pathlib.Path("build/imported/import-profile.json"))
    parser.add_argument("--launch-profile", type=pathlib.Path, required=True)
    parser.add_argument("--java-packages", type=pathlib.Path, default=None,
                        help="Optional JSON mapping launcher platform to runtime package")
    parser.add_argument("--base-url", required=True, help="Immutable HTTPS URL ending at this release directory")
    parser.add_argument("--mirror", action="append", default=[], help="Additional immutable release URL")
    parser.add_argument("--output", type=pathlib.Path, default=pathlib.Path("build/release"))
    parser.add_argument("--previous-manifest", type=pathlib.Path, default=None)
    parser.add_argument("--no-copy", action="store_true", help="Do not create files/ staging tree")
    parser.add_argument("--strict", action="store_true", help="Fail when launch profile reports missing runtime files")
    return parser.parse_args()


def read_json(path: pathlib.Path) -> dict[str, Any]:
    try:
        value = json.loads(path.read_text("utf-8-sig"))
    except (OSError, UnicodeError, json.JSONDecodeError) as exc:
        raise RuntimeError(f"Cannot read {path}: {exc}") from exc
    if not isinstance(value, dict):
        raise RuntimeError(f"Expected JSON object in {path}")
    return value


def hash_file(path: pathlib.Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as file:
        while chunk := file.read(CHUNK):
            digest.update(chunk)
    return digest.hexdigest()


def normalized_url(base: str, rel: str) -> str:
    base = base.strip().rstrip("/")
    if not base.startswith("https://"):
        raise RuntimeError(f"Release URL must use HTTPS: {base}")
    # Keep common filename punctuation; encode spaces and '+'.
    encoded = "/".join(urllib.parse.quote(part, safe="@(),._-") for part in rel.split("/"))
    return f"{base}/{encoded}"


def safe_relative(path: pathlib.Path, root: pathlib.Path) -> str:
    rel = path.relative_to(root).as_posix()
    if rel.startswith("/") or ".." in pathlib.PurePosixPath(rel).parts or "\x00" in rel:
        raise RuntimeError(f"Unsafe relative path: {rel}")
    return rel


def iter_files(root: pathlib.Path) -> Iterable[tuple[str, pathlib.Path]]:
    if not root.is_dir():
        raise RuntimeError(f"Directory does not exist: {root}")
    for path in sorted(root.rglob("*")):
        if not path.is_file() or path.is_symlink():
            continue
        rel = safe_relative(path, root)
        if path.name in EXCLUDE_NAMES or rel.startswith(("logs/", "crash-reports/", "saves/", "screenshots/")):
            continue
        yield rel, path


def copy_atomic(source: pathlib.Path, target: pathlib.Path) -> None:
    target.parent.mkdir(parents=True, exist_ok=True)
    temp = target.with_name(target.name + ".part")
    with source.open("rb") as src, temp.open("wb") as dst:
        shutil.copyfileobj(src, dst, CHUNK)
    shutil.copystat(source, temp, follow_symlinks=False)
    temp.replace(target)


def canonical_file_map(client: pathlib.Path, runtimes: list[pathlib.Path]) -> dict[str, pathlib.Path]:
    # Keep original path spelling while comparing case-insensitively.
    values: dict[str, tuple[str, pathlib.Path, str]] = {}
    for root in [client, *runtimes]:
        root = root.expanduser().resolve()
        for rel, path in iter_files(root):
            key = rel.casefold()
            digest = hash_file(path)
            if key in values:
                old_rel, _, old_hash = values[key]
                if old_hash != digest:
                    raise RuntimeError(f"Conflicting release file: {old_rel} vs {rel}")
                continue
            values[key] = (rel, path, digest)
    return {rel: path for rel, path, _ in values.values()}


def executable_hint(rel: str) -> bool:
    lowered = rel.lower()
    return lowered.endswith(("/java", "/javaw", ".sh", ".command")) or lowered.startswith("bin/")


def normalize_launch(profile: dict[str, Any]) -> dict[str, Any]:
    main_class = str(profile.get("main_class") or "").strip()
    classpath = profile.get("classpath") if isinstance(profile.get("classpath"), list) else []
    if not main_class or not classpath:
        raise RuntimeError("Launch profile must contain main_class and a non-empty classpath")
    missing = profile.get("missing_files") if isinstance(profile.get("missing_files"), list) else []
    return {
        "main_class": main_class,
        "classpath": [str(value) for value in classpath],
        "jvm_args": [str(value) for value in profile.get("jvm_args") or []],
        "game_args": [str(value) for value in profile.get("game_args") or []],
        "working_directory": str(profile.get("working_directory") or "."),
        "natives_directory": str(profile.get("natives_directory") or "natives"),
        "environment": profile.get("environment") if isinstance(profile.get("environment"), dict) else {},
        "_missing": [str(value) for value in missing],
    }


def load_java_definition(path: pathlib.Path | None, major: int) -> dict[str, Any]:
    result: dict[str, Any] = {"major": major, "vendor": "Eclipse Temurin", "packages": {}}
    if not path:
        return result
    data = read_json(path)
    packages = data.get("packages") if isinstance(data.get("packages"), dict) else data
    if not isinstance(packages, dict):
        raise RuntimeError("Java package file must contain an object")
    normalized: dict[str, Any] = {}
    for platform, item in packages.items():
        if not isinstance(item, dict):
            continue
        sha256 = str(item.get("sha256") or "").lower()
        url = str(item.get("url") or "")
        size = int(item.get("size") or 0)
        archive = str(item.get("archive") or "zip")
        executable = str(item.get("executable") or "")
        if not url.startswith("https://") or len(sha256) != 64 or size < 1 or archive not in {"zip", "tar.gz"} or not executable:
            raise RuntimeError(f"Invalid Java package for {platform}")
        normalized[str(platform)] = {
            "url": url, "mirrors": [str(v) for v in item.get("mirrors") or []],
            "sha256": sha256, "size": size, "archive": archive, "executable": executable,
        }
    result["packages"] = normalized
    if data.get("vendor"):
        result["vendor"] = str(data["vendor"])
    return result


def previous_paths(path: pathlib.Path | None) -> set[str]:
    if not path or not path.is_file():
        return set()
    data = read_json(path)
    files = data.get("files") if isinstance(data.get("files"), list) else []
    return {str(item.get("path") or "") for item in files if isinstance(item, dict) and item.get("path")}


def main() -> int:
    args = parse_args()
    try:
        profile_data = read_json(args.import_profile)
        pack = profile_data.get("pack") if isinstance(profile_data.get("pack"), dict) else {}
        launch_profile = read_json(args.launch_profile)
        launch = normalize_launch(launch_profile)
        missing = launch.pop("_missing")
        if missing and args.strict:
            raise RuntimeError("Launch profile has missing runtime files: " + ", ".join(missing[:20]))

        slug = str(pack.get("slug") or "deepworld-industrial")
        name = str(pack.get("name") or "DeepWorld Industrial")
        version = str(pack.get("version") or "0.1.0-alpha")
        channel = "stable"
        lowered = version.lower()
        if "alpha" in lowered:
            channel = "alpha"
        elif "beta" in lowered:
            channel = "beta"
        minecraft = str(pack.get("minecraft") or "1.20.1")
        loader = str(pack.get("loader") or "forge")
        loader_version = str(pack.get("loader_version") or "")
        java_major = int(launch_profile.get("java_major") or 17)

        sources = canonical_file_map(args.client, args.runtime)
        output = args.output.expanduser().resolve()
        if output.exists():
            shutil.rmtree(output)
        files_root = output / "files"
        files_root.mkdir(parents=True)

        manifest_files: list[dict[str, Any]] = []
        total_size = 0
        checksum_lines: list[str] = []
        base = args.base_url.rstrip("/") + "/files"
        mirror_bases = [value.rstrip("/") + "/files" for value in args.mirror]
        for rel, source in sorted(sources.items(), key=lambda item: item[0].casefold()):
            digest = hash_file(source)
            size = source.stat().st_size
            total_size += size
            target = files_root / pathlib.PurePosixPath(rel)
            if not args.no_copy:
                copy_atomic(source, target)
            manifest_files.append({
                "path": rel,
                "url": normalized_url(base, rel),
                "mirrors": [normalized_url(value, rel) for value in mirror_bases],
                "size": size,
                "sha256": digest,
                "executable": executable_hint(rel),
            })
            checksum_lines.append(f"{digest}  {rel}")

        current_paths = {item["path"] for item in manifest_files}
        delete = sorted(previous_paths(args.previous_manifest) - current_paths)
        manifest = {
            "schema": 2,
            "slug": slug,
            "name": name,
            "version": version,
            "channel": channel,
            "minecraft": {"version": minecraft, "loader": loader, "loader_version": loader_version},
            "java": load_java_definition(args.java_packages, java_major),
            "memory": {"minimum_mb": 4096, "recommended_mb": 6144, "maximum_mb": 12288},
            "files": manifest_files,
            "delete": delete,
            "launch": launch,
            "total_files": len(manifest_files),
            "total_size": total_size,
        }
        manifest_path = output / "manifest.json"
        manifest_path.write_text(json.dumps(manifest, ensure_ascii=False, indent=2), "utf-8")
        manifest_hash = hash_file(manifest_path)
        release = {
            "schema": 1,
            "slug": slug, "name": name, "version": version, "channel": channel,
            "minecraft": minecraft, "loader": loader, "loader_version": loader_version,
            "manifest_sha256": manifest_hash, "total_files": len(manifest_files),
            "total_size": total_size, "missing_runtime_files": missing,
            "created_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
        }
        (output / "release.json").write_text(json.dumps(release, ensure_ascii=False, indent=2), "utf-8")
        (output / "sha256sums.txt").write_text("\n".join(checksum_lines) + "\n", "utf-8")
        print(manifest_path)
        print(f"Files: {len(manifest_files)}; size: {total_size}; manifest SHA-256: {manifest_hash}")
        if missing:
            print(f"WARNING: launch profile reports {len(missing)} missing runtime files", file=sys.stderr)
        return 0
    except Exception as exc:
        print(f"ERROR: {exc}", file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
