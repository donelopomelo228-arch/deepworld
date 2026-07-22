#!/usr/bin/env python3
"""DeepWorld Modpack Importer.

Imports a ready Minecraft instance or a CurseForge/Modrinth/Prism export into a
clean DeepWorld client/server workspace. The tool never trusts paths from the
archive, does not copy player data by default, inventories every JAR and writes
human- and machine-readable audit reports.

The script uses only the Python standard library so it can be run on Windows
without installing extra packages.
"""
from __future__ import annotations

import argparse
import contextlib
import dataclasses
import fnmatch
import hashlib
import json
import os
import pathlib
import re
import shutil
import sys
import tempfile
import time
import tomllib
import urllib.request
import zipfile
from collections import defaultdict
from typing import Any, Iterable, Iterator

TOOL_VERSION = "1.0.0"
DEFAULT_MAX_FILES = 200_000
DEFAULT_MAX_UNPACKED = 20 * 1024**3
CHUNK_SIZE = 1024 * 1024

# Conservative list. Unknown mods remain on the server; a false positive is
# more damaging than leaving a harmless client mod in the server package.
KNOWN_CLIENT_ONLY_IDS = {
    "embeddium", "rubidium", "oculus", "entityculling", "entity_culling",
    "immediatelyfast", "controlling", "configured", "xaerominimap",
    "xaeroworldmap", "xaero_minimap", "xaero_world_map", "betterf3",
    "mouse_tweaks", "mousetweaks", "jei", "justenoughitems", "rei", "emi",
    "notenoughanimations", "dynamic_fps", "sound_physics_remastered",
    "catalogue", "cloth_config", "shulkerboxtooltip", "appleskin",
}

ROOT_CONTENT_DIRS = {
    "mods", "config", "defaultconfigs", "kubejs", "scripts", "patchouli_books",
    "resourcepacks", "shaderpacks", "global_packs", "openloader", "crafttweaker",
    "groovy", "local", "serverconfig", "customnpcs", "schematics",
}
RUNTIME_DIRS = {"assets", "libraries", "versions", "natives"}
ROOT_CONTENT_FILES = {
    "options.txt", "optionsof.txt", "servers.dat", "servers.dat_old",
    "packmenuresources.json", "fml.toml", "splash.properties",
}

EXCLUDED_DIR_NAMES = {
    ".git", ".idea", ".vscode", "logs", "crash-reports", "crash_reports",
    "screenshots", "saves", "backups", "backup", "dumps", "debug",
    "webcache", "webcache2", "cache", "caches", "temp", "tmp", "run",
    "journeymap", "xaero", "xaeroworldmap", "xaerominimap", "localcache",
}
EXCLUDED_FILE_PATTERNS = {
    "*.log", "*.log.gz", "*.tmp", "*.temp", "*.bak", "*.old", "*.part",
    "hs_err_pid*.log", "replay_pid*.log", "launcher_profiles*.json",
    "launcher_accounts*.json", "usercache.json", "usernamecache.json",
    "knownkeys.txt", "*.lock", ".DS_Store", "Thumbs.db", "desktop.ini",
    ".env", ".env.*", "accessToken.json", "accounts.json",
}
SENSITIVE_NAME_PARTS = {"token", "secret", "credential", "password", "session"}


@dataclasses.dataclass(slots=True)
class Hashes:
    sha256: str
    sha1: str
    sha512: str


@dataclasses.dataclass(slots=True)
class ModInfo:
    filename: str
    path: str
    size: int
    hashes: Hashes
    mod_ids: list[str]
    names: list[str]
    versions: list[str]
    loader: str
    side: str
    source: str = "local"
    project_id: str = ""
    version_id: str = ""
    warnings: list[str] = dataclasses.field(default_factory=list)


@dataclasses.dataclass(slots=True)
class Detection:
    format: str = "raw"
    root: str = ""
    minecraft: str = ""
    loader: str = ""
    loader_version: str = ""
    pack_name: str = ""
    pack_version: str = ""
    overrides: str = ""
    metadata: dict[str, Any] = dataclasses.field(default_factory=dict)


@dataclasses.dataclass(slots=True)
class ImportResult:
    source: pathlib.Path
    detection: Detection
    client_dir: pathlib.Path
    server_dir: pathlib.Path
    inventory: list[ModInfo]
    copied_files: int
    copied_bytes: int
    excluded: list[str]
    warnings: list[str]
    unresolved: list[dict[str, Any]]
    duplicates: dict[str, Any]


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Import a Minecraft modpack into DeepWorld format")
    parser.add_argument("source", type=pathlib.Path, help="ZIP archive or instance directory")
    parser.add_argument("--output", type=pathlib.Path, default=pathlib.Path("build/imported"))
    parser.add_argument("--slug", default="deepworld-industrial")
    parser.add_argument("--name", default="DeepWorld Industrial")
    parser.add_argument("--version", default="0.1.0-alpha")
    parser.add_argument("--minecraft", default="1.20.1")
    parser.add_argument("--loader", default="forge", choices=("forge", "neoforge", "fabric", "quilt"))
    parser.add_argument("--loader-version", default="47.4.10")
    parser.add_argument("--resolve-downloads", action="store_true", help="Download files referenced by Modrinth index")
    parser.add_argument("--include-runtime", action="store_true", help="Copy assets/libraries/versions from a full instance")
    parser.add_argument("--include-user-settings", action="store_true", help="Keep options.txt and servers.dat")
    parser.add_argument("--strict", action="store_true", help="Exit non-zero when duplicates or unresolved required files exist")
    parser.add_argument("--max-files", type=int, default=DEFAULT_MAX_FILES)
    parser.add_argument("--max-unpacked-gib", type=float, default=20.0)
    return parser.parse_args()


def normalize_rel(value: str) -> str:
    value = value.replace("\\", "/").lstrip("/")
    parts = []
    for part in value.split("/"):
        if part in ("", "."):
            continue
        if part == ".." or "\x00" in part:
            raise ValueError(f"Unsafe path: {value!r}")
        parts.append(part)
    if not parts:
        raise ValueError("Empty relative path")
    return "/".join(parts)


def safe_target(root: pathlib.Path, relative: str) -> pathlib.Path:
    relative = normalize_rel(relative)
    target = (root / pathlib.PurePosixPath(relative)).resolve()
    base = root.resolve()
    if target != base and base not in target.parents:
        raise ValueError(f"Path leaves extraction root: {relative}")
    return target


def safe_extract_zip(archive: pathlib.Path, destination: pathlib.Path, max_files: int, max_unpacked: int) -> None:
    with zipfile.ZipFile(archive) as bundle:
        entries = bundle.infolist()
        if len(entries) > max_files:
            raise RuntimeError(f"Archive has too many entries: {len(entries)} > {max_files}")
        total = sum(max(0, item.file_size) for item in entries)
        if total > max_unpacked:
            raise RuntimeError(f"Unpacked archive exceeds limit: {format_size(total)} > {format_size(max_unpacked)}")
        for item in entries:
            # Unix symlinks have file type 0o120000 in the upper mode bits.
            if ((item.external_attr >> 16) & 0o170000) == 0o120000:
                raise RuntimeError(f"Symlinks are not allowed in modpack archives: {item.filename}")
            if item.is_dir():
                with contextlib.suppress(ValueError):
                    safe_target(destination, item.filename).mkdir(parents=True, exist_ok=True)
                continue
            target = safe_target(destination, item.filename)
            target.parent.mkdir(parents=True, exist_ok=True)
            with bundle.open(item) as source, target.open("wb") as output:
                shutil.copyfileobj(source, output, CHUNK_SIZE)


def collapse_single_root(path: pathlib.Path) -> pathlib.Path:
    entries = [item for item in path.iterdir() if item.name not in {"__MACOSX", ".DS_Store"}]
    if len(entries) == 1 and entries[0].is_dir():
        return entries[0]
    return path


def json_file(path: pathlib.Path) -> dict[str, Any]:
    try:
        data = json.loads(path.read_text("utf-8-sig"))
        return data if isinstance(data, dict) else {}
    except (OSError, UnicodeError, json.JSONDecodeError):
        return {}


def detect_pack(root: pathlib.Path) -> Detection:
    curse = root / "manifest.json"
    if curse.is_file():
        data = json_file(curse)
        mc = data.get("minecraft") if isinstance(data.get("minecraft"), dict) else {}
        loaders = mc.get("modLoaders") if isinstance(mc.get("modLoaders"), list) else []
        primary = next((item for item in loaders if isinstance(item, dict) and item.get("primary")), loaders[0] if loaders else {})
        loader_id = str(primary.get("id", "")) if isinstance(primary, dict) else ""
        loader, _, loader_version = loader_id.partition("-")
        overrides = str(data.get("overrides") or "overrides")
        return Detection(
            format="curseforge", root=str(root), minecraft=str(mc.get("version") or ""),
            loader=loader, loader_version=loader_version, pack_name=str(data.get("name") or ""),
            pack_version=str(data.get("version") or ""), overrides=overrides,
            metadata=data,
        )

    mr = root / "modrinth.index.json"
    if mr.is_file():
        data = json_file(mr)
        deps = data.get("dependencies") if isinstance(data.get("dependencies"), dict) else {}
        loader = next((name for name in ("forge", "neoforge", "fabric-loader", "quilt-loader") if name in deps), "")
        normalized_loader = {"fabric-loader": "fabric", "quilt-loader": "quilt"}.get(loader, loader)
        return Detection(
            format="modrinth", root=str(root), minecraft=str(deps.get("minecraft") or ""),
            loader=normalized_loader, loader_version=str(deps.get(loader) or ""),
            pack_name=str(data.get("name") or ""), pack_version=str(data.get("versionId") or ""),
            metadata=data,
        )

    mmc = root / "mmc-pack.json"
    if mmc.is_file() or (root / "instance.cfg").is_file():
        data = json_file(mmc) if mmc.is_file() else {}
        components = data.get("components") if isinstance(data.get("components"), list) else []
        versions: dict[str, str] = {}
        for component in components:
            if not isinstance(component, dict):
                continue
            uid = str(component.get("uid") or "")
            version = str(component.get("version") or "")
            versions[uid] = version
        minecraft = versions.get("net.minecraft", "")
        loader = ""
        loader_version = ""
        for uid, value in versions.items():
            lowered = uid.lower()
            if "forge" in lowered:
                loader = "neoforge" if "neoforge" in lowered else "forge"
                loader_version = value
            elif "fabric-loader" in lowered:
                loader, loader_version = "fabric", value
            elif "quilt-loader" in lowered:
                loader, loader_version = "quilt", value
        instance_cfg = parse_simple_properties(root / "instance.cfg")
        return Detection(
            format="prism", root=str(root), minecraft=minecraft, loader=loader,
            loader_version=loader_version, pack_name=instance_cfg.get("name", ""),
            pack_version=instance_cfg.get("ManagedPackVersionName", ""), metadata=data,
        )

    return Detection(format="raw", root=str(root))


def parse_simple_properties(path: pathlib.Path) -> dict[str, str]:
    result: dict[str, str] = {}
    if not path.is_file():
        return result
    with contextlib.suppress(OSError, UnicodeError):
        for line in path.read_text("utf-8-sig", errors="replace").splitlines():
            line = line.strip()
            if not line or line.startswith(("#", ";")) or "=" not in line:
                continue
            key, value = line.split("=", 1)
            result[key.strip()] = value.strip()
    return result


def find_content_root(root: pathlib.Path, detection: Detection) -> pathlib.Path:
    if detection.format == "prism":
        for candidate in (root / ".minecraft", root / "minecraft"):
            if candidate.is_dir():
                return candidate
    if detection.format == "curseforge":
        candidate = root / normalize_rel(detection.overrides or "overrides")
        if candidate.is_dir():
            return candidate
    return root


def is_excluded(relative: pathlib.PurePosixPath, include_user_settings: bool, include_runtime: bool) -> tuple[bool, str]:
    parts_lower = [part.lower() for part in relative.parts]
    name_lower = relative.name.lower()
    if any(part in EXCLUDED_DIR_NAMES for part in parts_lower[:-1]):
        return True, "user/runtime directory"
    if not include_runtime and parts_lower and parts_lower[0] in RUNTIME_DIRS:
        return True, "runtime directory"
    if not include_user_settings and name_lower in {item.lower() for item in ROOT_CONTENT_FILES}:
        return True, "user-specific setting"
    for pattern in EXCLUDED_FILE_PATTERNS:
        if fnmatch.fnmatch(name_lower, pattern.lower()):
            return True, f"excluded pattern {pattern}"
    # Only flag likely secret configuration files outside known mod config dirs.
    if any(part in name_lower for part in SENSITIVE_NAME_PARTS) and relative.suffix.lower() in {".json", ".txt", ".properties", ".yml", ".yaml"}:
        if not parts_lower or parts_lower[0] not in {"config", "defaultconfigs", "kubejs"}:
            return True, "potential secret/session file"
    return False, ""


def iter_content_files(root: pathlib.Path, include_runtime: bool) -> Iterator[tuple[pathlib.Path, pathlib.PurePosixPath]]:
    allowed_roots = set(ROOT_CONTENT_DIRS)
    if include_runtime:
        allowed_roots |= RUNTIME_DIRS
    for path in sorted(root.rglob("*")):
        if not path.is_file() or path.is_symlink():
            continue
        rel = pathlib.PurePosixPath(path.relative_to(root).as_posix())
        if rel.parts and (rel.parts[0].lower() in allowed_roots or len(rel.parts) == 1):
            yield path, rel


def copy_stream(source: pathlib.Path, target: pathlib.Path) -> int:
    target.parent.mkdir(parents=True, exist_ok=True)
    with source.open("rb") as src, target.open("wb") as dst:
        shutil.copyfileobj(src, dst, CHUNK_SIZE)
    with contextlib.suppress(OSError):
        shutil.copystat(source, target, follow_symlinks=False)
    return target.stat().st_size


def stream_hashes(path: pathlib.Path) -> Hashes:
    sha256 = hashlib.sha256()
    sha1 = hashlib.sha1()
    sha512 = hashlib.sha512()
    with path.open("rb") as file:
        while chunk := file.read(CHUNK_SIZE):
            sha256.update(chunk)
            sha1.update(chunk)
            sha512.update(chunk)
    return Hashes(sha256.hexdigest(), sha1.hexdigest(), sha512.hexdigest())


def read_zip_text(bundle: zipfile.ZipFile, name: str, max_bytes: int = 2_000_000) -> str:
    try:
        info = bundle.getinfo(name)
        if info.file_size > max_bytes:
            return ""
        return bundle.read(info).decode("utf-8-sig", errors="replace")
    except (KeyError, OSError, RuntimeError):
        return ""


def manifest_properties(bundle: zipfile.ZipFile) -> dict[str, str]:
    text = read_zip_text(bundle, "META-INF/MANIFEST.MF", 300_000)
    result: dict[str, str] = {}
    current = ""
    for raw in text.splitlines():
        if raw.startswith(" ") and current:
            result[current] = result.get(current, "") + raw[1:]
            continue
        if ":" not in raw:
            continue
        key, value = raw.split(":", 1)
        current = key.strip()
        result[current] = value.strip()
    return result


def normalize_version(value: Any, manifest: dict[str, str]) -> str:
    version = str(value or "").strip()
    if not version or version in {"${file.jarVersion}", "${file.version}"}:
        version = manifest.get("Implementation-Version") or manifest.get("Specification-Version") or "unknown"
    return version[:150]


def inspect_mod_jar(path: pathlib.Path, rel: pathlib.PurePosixPath, known_side: str = "") -> ModInfo:
    hashes = stream_hashes(path)
    mod_ids: list[str] = []
    names: list[str] = []
    versions: list[str] = []
    loader = "unknown"
    warnings: list[str] = []
    side = known_side or "both"
    try:
        with zipfile.ZipFile(path) as bundle:
            members = set(bundle.namelist())
            manifest = manifest_properties(bundle)
            if "META-INF/mods.toml" in members:
                loader = "forge"
                text = read_zip_text(bundle, "META-INF/mods.toml")
                try:
                    data = tomllib.loads(text)
                    mods = data.get("mods") if isinstance(data.get("mods"), list) else []
                    for item in mods:
                        if not isinstance(item, dict):
                            continue
                        mod_id = str(item.get("modId") or "").strip().lower()
                        if mod_id:
                            mod_ids.append(mod_id)
                            names.append(str(item.get("displayName") or mod_id).strip()[:150])
                            versions.append(normalize_version(item.get("version"), manifest))
                        display_test = str(item.get("displayTest") or data.get("displayTest") or "").upper()
                        if display_test in {"IGNORE_ALL_VERSION", "IGNORE_SERVER_VERSION"} and side == "both":
                            warnings.append(f"Forge displayTest={display_test}; verify server-side requirement manually")
                except tomllib.TOMLDecodeError as exc:
                    warnings.append(f"Invalid META-INF/mods.toml: {exc}")
            elif "META-INF/neoforge.mods.toml" in members:
                loader = "neoforge"
                text = read_zip_text(bundle, "META-INF/neoforge.mods.toml")
                try:
                    data = tomllib.loads(text)
                    mods = data.get("mods") if isinstance(data.get("mods"), list) else []
                    for item in mods:
                        if isinstance(item, dict):
                            mod_id = str(item.get("modId") or "").strip().lower()
                            if mod_id:
                                mod_ids.append(mod_id)
                                names.append(str(item.get("displayName") or mod_id).strip()[:150])
                                versions.append(normalize_version(item.get("version"), manifest))
                except tomllib.TOMLDecodeError as exc:
                    warnings.append(f"Invalid META-INF/neoforge.mods.toml: {exc}")
            elif "fabric.mod.json" in members:
                loader = "fabric"
                data = json.loads(read_zip_text(bundle, "fabric.mod.json") or "{}")
                if isinstance(data, dict):
                    mod_id = str(data.get("id") or "").strip().lower()
                    if mod_id:
                        mod_ids.append(mod_id)
                        names.append(str(data.get("name") or mod_id).strip()[:150])
                        versions.append(normalize_version(data.get("version"), manifest))
                    environment = str(data.get("environment") or "*")
                    if environment == "client":
                        side = "client"
                    elif environment == "server":
                        side = "server"
            elif "quilt.mod.json" in members:
                loader = "quilt"
                data = json.loads(read_zip_text(bundle, "quilt.mod.json") or "{}")
                metadata = data.get("quilt_loader") if isinstance(data, dict) else {}
                if isinstance(metadata, dict):
                    mod_id = str(metadata.get("id") or "").strip().lower()
                    if mod_id:
                        mod_ids.append(mod_id)
                        meta = metadata.get("metadata") if isinstance(metadata.get("metadata"), dict) else {}
                        names.append(str(meta.get("name") or mod_id).strip()[:150])
                        versions.append(normalize_version(metadata.get("version"), manifest))
            elif "mcmod.info" in members:
                loader = "forge-legacy"
                data = json.loads(read_zip_text(bundle, "mcmod.info") or "[]")
                for item in data if isinstance(data, list) else [data]:
                    if isinstance(item, dict):
                        mod_id = str(item.get("modid") or "").strip().lower()
                        if mod_id:
                            mod_ids.append(mod_id)
                            names.append(str(item.get("name") or mod_id).strip()[:150])
                            versions.append(normalize_version(item.get("version"), manifest))
            else:
                auto_module = manifest.get("Automatic-Module-Name", "").strip().lower()
                title = manifest.get("Implementation-Title", "").strip()
                if auto_module:
                    mod_ids.append(auto_module)
                    names.append(title or auto_module)
                    versions.append(normalize_version(manifest.get("Implementation-Version"), manifest))
                    loader = "library"
                else:
                    warnings.append("No supported mod metadata found")
    except (zipfile.BadZipFile, OSError, RuntimeError, json.JSONDecodeError) as exc:
        warnings.append(f"Unreadable JAR: {exc}")

    mod_ids = list(dict.fromkeys(filter(None, mod_ids)))
    names = list(dict.fromkeys(filter(None, names)))
    versions = list(dict.fromkeys(filter(None, versions)))
    if side == "both" and any(mod_id in KNOWN_CLIENT_ONLY_IDS for mod_id in mod_ids):
        side = "client"
    return ModInfo(
        filename=path.name, path=rel.as_posix(), size=path.stat().st_size, hashes=hashes,
        mod_ids=mod_ids, names=names, versions=versions, loader=loader, side=side,
        warnings=warnings,
    )


def side_from_modrinth_env(entry: dict[str, Any]) -> str:
    env = entry.get("env") if isinstance(entry.get("env"), dict) else {}
    client = str(env.get("client") or "required")
    server = str(env.get("server") or "required")
    if client == "required" and server == "unsupported":
        return "client"
    if server == "required" and client == "unsupported":
        return "server"
    return "both"


def verify_named_hash(path: pathlib.Path, hashes: dict[str, Any]) -> bool:
    supported = [("sha512", hashlib.sha512), ("sha256", hashlib.sha256), ("sha1", hashlib.sha1)]
    for name, constructor in supported:
        expected = str(hashes.get(name) or "").lower()
        if not expected:
            continue
        digest = constructor()
        with path.open("rb") as file:
            while chunk := file.read(CHUNK_SIZE):
                digest.update(chunk)
        return digest.hexdigest().lower() == expected
    return True


def download_file(urls: Iterable[str], target: pathlib.Path, expected_hashes: dict[str, Any]) -> None:
    errors: list[str] = []
    target.parent.mkdir(parents=True, exist_ok=True)
    temp = target.with_suffix(target.suffix + ".part")
    for url in urls:
        url = str(url).strip()
        if not url.startswith("https://"):
            continue
        try:
            request = urllib.request.Request(url, headers={"User-Agent": f"DeepWorld-Modpack-Importer/{TOOL_VERSION}"})
            with urllib.request.urlopen(request, timeout=90) as response, temp.open("wb") as output:
                shutil.copyfileobj(response, output, CHUNK_SIZE)
            if not verify_named_hash(temp, expected_hashes):
                raise RuntimeError("hash mismatch")
            temp.replace(target)
            return
        except Exception as exc:  # Network errors are reported per mirror.
            errors.append(f"{url}: {exc}")
            temp.unlink(missing_ok=True)
    raise RuntimeError("; ".join(errors) or "no usable HTTPS download URL")


def materialize_modrinth_index(root: pathlib.Path, detection: Detection, content_root: pathlib.Path, resolve: bool, unresolved: list[dict[str, Any]], side_hints: dict[str, str]) -> None:
    files = detection.metadata.get("files") if isinstance(detection.metadata.get("files"), list) else []
    for entry in files:
        if not isinstance(entry, dict):
            continue
        try:
            rel = normalize_rel(str(entry.get("path") or ""))
        except ValueError as exc:
            unresolved.append({"path": str(entry.get("path") or ""), "reason": str(exc)})
            continue
        side_hints[rel.lower()] = side_from_modrinth_env(entry)
        target = safe_target(content_root, rel)
        if target.is_file() and verify_named_hash(target, entry.get("hashes") if isinstance(entry.get("hashes"), dict) else {}):
            continue
        downloads = entry.get("downloads") if isinstance(entry.get("downloads"), list) else []
        if not resolve:
            unresolved.append({"path": rel, "downloads": downloads, "reason": "download disabled"})
            continue
        try:
            download_file(downloads, target, entry.get("hashes") if isinstance(entry.get("hashes"), dict) else {})
        except Exception as exc:
            unresolved.append({"path": rel, "downloads": downloads, "reason": str(exc)})

    # Modrinth exports may have generic and side-specific override directories.
    for directory in ("overrides", "client-overrides"):
        source = root / directory
        if source.is_dir():
            merge_tree(source, content_root)
    server_overrides = root / "server-overrides"
    if server_overrides.is_dir():
        # Kept for later merge into server output.
        detection.metadata["_server_overrides"] = str(server_overrides)


def merge_tree(source: pathlib.Path, target: pathlib.Path) -> None:
    for path in source.rglob("*"):
        if not path.is_file() or path.is_symlink():
            continue
        rel = path.relative_to(source).as_posix()
        copy_stream(path, safe_target(target, rel))


def process_pack(source: pathlib.Path, output: pathlib.Path, args: argparse.Namespace) -> ImportResult:
    if not source.exists():
        raise FileNotFoundError(source)
    max_unpacked = int(max(1.0, args.max_unpacked_gib) * 1024**3)
    warnings: list[str] = []
    unresolved: list[dict[str, Any]] = []
    excluded: list[str] = []
    side_hints: dict[str, str] = {}

    with tempfile.TemporaryDirectory(prefix="deepworld-modpack-") as temp_name:
        temp = pathlib.Path(temp_name)
        if source.is_file():
            if not zipfile.is_zipfile(source):
                raise RuntimeError("Only ZIP archives and directories are supported")
            extract_root = temp / "source"
            extract_root.mkdir()
            safe_extract_zip(source, extract_root, args.max_files, max_unpacked)
            root = collapse_single_root(extract_root)
        elif source.is_dir():
            root = source.resolve()
        else:
            raise RuntimeError("Unsupported source type")

        detection = detect_pack(root)
        content_root = find_content_root(root, detection)
        if detection.format == "curseforge":
            # Standard exports keep overrides separately and reference JARs by
            # numeric IDs. Some hand-made exports also include a real mods/
            # directory at the archive root, so merge both layouts.
            staged = temp / "materialized"
            staged.mkdir()
            if content_root.is_dir():
                merge_tree(content_root, staged)
            for directory in ROOT_CONTENT_DIRS | (RUNTIME_DIRS if args.include_runtime else set()):
                candidate = root / directory
                if candidate.is_dir() and candidate.resolve() != content_root.resolve():
                    merge_tree(candidate, staged / directory)
            content_root = staged
        elif detection.format == "modrinth":
            # Work on a temporary materialized copy so source folders are not changed.
            staged = temp / "materialized"
            staged.mkdir()
            if content_root == root:
                for directory in ROOT_CONTENT_DIRS | (RUNTIME_DIRS if args.include_runtime else set()):
                    candidate = root / directory
                    if candidate.is_dir():
                        merge_tree(candidate, staged / directory)
            content_root = staged
            materialize_modrinth_index(root, detection, content_root, args.resolve_downloads, unresolved, side_hints)

        output = output.resolve()
        if output.exists():
            shutil.rmtree(output)
        client_dir = output / "client"
        server_dir = output / "server"
        reports = output / "reports"
        client_dir.mkdir(parents=True)
        server_dir.mkdir(parents=True)
        reports.mkdir(parents=True)

        copied_files = 0
        copied_bytes = 0
        inventory: list[ModInfo] = []
        client_paths: list[tuple[pathlib.Path, pathlib.PurePosixPath]] = []
        for path, rel in iter_content_files(content_root, args.include_runtime):
            skip, reason = is_excluded(rel, args.include_user_settings, args.include_runtime)
            if skip:
                excluded.append(f"{rel.as_posix()} — {reason}")
                continue
            target = safe_target(client_dir, rel.as_posix())
            size = copy_stream(path, target)
            copied_files += 1
            copied_bytes += size
            client_paths.append((target, rel))
            if rel.parts and rel.parts[0].lower() == "mods" and rel.suffix.lower() == ".jar":
                hint = side_hints.get(rel.as_posix().lower(), "")
                inventory.append(inspect_mod_jar(target, rel, hint))

        # Merge Modrinth server-only overrides before server inventory is finalized.
        server_override_value = detection.metadata.get("_server_overrides")
        if isinstance(server_override_value, str) and pathlib.Path(server_override_value).is_dir():
            merge_tree(pathlib.Path(server_override_value), server_dir)

        by_path = {item.path.lower(): item for item in inventory}
        for client_path, rel in client_paths:
            if rel.parts and rel.parts[0].lower() in {"resourcepacks", "shaderpacks"}:
                continue
            mod = by_path.get(rel.as_posix().lower())
            if mod and mod.side == "client":
                continue
            copy_stream(client_path, safe_target(server_dir, rel.as_posix()))

        # CurseForge metadata identifies files by numeric IDs, but the public API
        # needs a key. We preserve the unresolved list instead of silently omitting.
        if detection.format == "curseforge":
            files = detection.metadata.get("files") if isinstance(detection.metadata.get("files"), list) else []
            if files and not inventory:
                for item in files:
                    if isinstance(item, dict):
                        unresolved.append({
                            "project_id": item.get("projectID"), "file_id": item.get("fileID"),
                            "required": bool(item.get("required", True)),
                            "reason": "CurseForge export references IDs; include the mods folder or import with a CurseForge-capable client first",
                        })

        duplicates = find_duplicates(inventory)
        if duplicates["mod_ids"]:
            warnings.append("Duplicate mod IDs found; the game may refuse to start.")
        if duplicates["filenames"]:
            warnings.append("Case-insensitive duplicate filenames found.")
        if unresolved:
            warnings.append(f"{len(unresolved)} referenced files were not materialized.")

        expected = {"minecraft": args.minecraft, "loader": args.loader, "loader_version": args.loader_version}
        actual = {"minecraft": detection.minecraft, "loader": detection.loader, "loader_version": detection.loader_version}
        for key in ("minecraft", "loader"):
            if actual[key] and expected[key] and actual[key].lower() != expected[key].lower():
                warnings.append(f"Detected {key}={actual[key]}, expected {expected[key]}.")

        result = ImportResult(
            source=source.resolve(), detection=detection, client_dir=client_dir,
            server_dir=server_dir, inventory=inventory, copied_files=copied_files,
            copied_bytes=copied_bytes, excluded=excluded, warnings=warnings,
            unresolved=unresolved, duplicates=duplicates,
        )
        write_reports(result, reports, args)
        write_import_profile(result, output, args)
        return result


def find_duplicates(inventory: list[ModInfo]) -> dict[str, Any]:
    ids: dict[str, list[str]] = defaultdict(list)
    hashes: dict[str, list[str]] = defaultdict(list)
    filenames: dict[str, list[str]] = defaultdict(list)
    for item in inventory:
        for mod_id in item.mod_ids:
            ids[mod_id.lower()].append(item.filename)
        hashes[item.hashes.sha256].append(item.filename)
        filenames[item.filename.lower()].append(item.filename)
    return {
        "mod_ids": {key: values for key, values in ids.items() if len(set(values)) > 1},
        "content_hashes": {key: values for key, values in hashes.items() if len(values) > 1},
        "filenames": {key: values for key, values in filenames.items() if len(values) > 1},
    }


def inventory_dict(item: ModInfo) -> dict[str, Any]:
    data = dataclasses.asdict(item)
    data["hashes"] = dataclasses.asdict(item.hashes)
    return data


def write_import_profile(result: ImportResult, output: pathlib.Path, args: argparse.Namespace) -> None:
    profile = {
        "schema": 1,
        "tool": {"name": "DeepWorld Modpack Importer", "version": TOOL_VERSION},
        "pack": {
            "slug": args.slug, "name": args.name, "version": args.version,
            "minecraft": result.detection.minecraft or args.minecraft,
            "loader": result.detection.loader or args.loader,
            "loader_version": result.detection.loader_version or args.loader_version,
            "source_format": result.detection.format,
        },
        "paths": {"client": "client", "server": "server", "reports": "reports"},
        "summary": {
            "files": result.copied_files, "bytes": result.copied_bytes,
            "mods": len(result.inventory), "unresolved": len(result.unresolved),
            "warnings": len(result.warnings),
        },
        "created_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
    }
    (output / "import-profile.json").write_text(json.dumps(profile, ensure_ascii=False, indent=2), "utf-8")


def write_reports(result: ImportResult, reports: pathlib.Path, args: argparse.Namespace) -> None:
    inventory = [inventory_dict(item) for item in result.inventory]
    audit = {
        "schema": 1,
        "tool_version": TOOL_VERSION,
        "source": str(result.source),
        "detected": dataclasses.asdict(result.detection),
        "requested": {
            "slug": args.slug, "name": args.name, "version": args.version,
            "minecraft": args.minecraft, "loader": args.loader,
            "loader_version": args.loader_version,
        },
        "summary": {
            "copied_files": result.copied_files, "copied_bytes": result.copied_bytes,
            "mod_jars": len(result.inventory), "client_only_mods": sum(item.side == "client" for item in result.inventory),
            "server_only_mods": sum(item.side == "server" for item in result.inventory),
            "unidentified_jars": sum(not item.mod_ids for item in result.inventory),
        },
        "warnings": result.warnings,
        "unresolved": result.unresolved,
        "duplicates": result.duplicates,
        "excluded": result.excluded,
    }
    (reports / "mod-inventory.json").write_text(json.dumps(inventory, ensure_ascii=False, indent=2), "utf-8")
    (reports / "audit.json").write_text(json.dumps(audit, ensure_ascii=False, indent=2), "utf-8")

    lines = [
        "# DeepWorld Modpack Audit", "",
        f"- Source: `{result.source}`",
        f"- Detected format: **{result.detection.format}**",
        f"- Minecraft: **{result.detection.minecraft or args.minecraft}**",
        f"- Loader: **{result.detection.loader or args.loader} {result.detection.loader_version or args.loader_version}**",
        f"- Copied: **{result.copied_files} files / {format_size(result.copied_bytes)}**",
        f"- Mod JARs: **{len(result.inventory)}**",
        f"- Client-only JARs: **{sum(item.side == 'client' for item in result.inventory)}**",
        f"- Unresolved references: **{len(result.unresolved)}**", "",
        "## Warnings", "",
    ]
    lines.extend(f"- {item}" for item in result.warnings or ["No high-level warnings."])
    lines += ["", "## Duplicate mod IDs", ""]
    if result.duplicates["mod_ids"]:
        for mod_id, files in result.duplicates["mod_ids"].items():
            lines.append(f"- `{mod_id}`: {', '.join(f'`{name}`' for name in files)}")
    else:
        lines.append("- None detected.")
    lines += ["", "## Mod inventory", "", "| File | Mod IDs | Version | Loader | Side |", "|---|---|---|---|---|"]
    for item in result.inventory:
        ids = ", ".join(item.mod_ids) or "unknown"
        versions = ", ".join(item.versions) or "unknown"
        lines.append(f"| `{item.filename}` | `{ids}` | `{versions}` | {item.loader} | {item.side} |")
    if result.unresolved:
        lines += ["", "## Unresolved files", ""]
        for item in result.unresolved[:200]:
            lines.append(f"- `{item.get('path') or item.get('project_id') or 'unknown'}` — {item.get('reason', 'unresolved')}")
    (reports / "AUDIT.md").write_text("\n".join(lines) + "\n", "utf-8")


def format_size(value: int) -> str:
    size = float(value)
    for unit in ("B", "KiB", "MiB", "GiB", "TiB"):
        if size < 1024 or unit == "TiB":
            return f"{size:.1f} {unit}" if unit != "B" else f"{int(size)} B"
        size /= 1024
    return f"{value} B"


def main() -> int:
    args = parse_args()
    try:
        result = process_pack(args.source.expanduser(), args.output.expanduser(), args)
    except Exception as exc:
        print(f"ERROR: {exc}", file=sys.stderr)
        return 2
    print(f"Imported {result.copied_files} files ({format_size(result.copied_bytes)})")
    print(f"Detected {len(result.inventory)} mod JARs; reports: {args.output / 'reports'}")
    if result.warnings:
        for warning in result.warnings:
            print(f"WARNING: {warning}", file=sys.stderr)
    if args.strict and (result.unresolved or result.duplicates["mod_ids"]):
        return 3
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
