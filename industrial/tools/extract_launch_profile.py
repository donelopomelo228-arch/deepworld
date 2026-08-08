#!/usr/bin/env python3
"""Extract a DeepWorld launcher profile from a working Minecraft instance.

Run this against an instance that already launches successfully in Prism,
CurseForge or the official launcher. The script merges inherited version JSON,
selects libraries for one target platform and extracts native libraries into a
stable directory that can be shipped by DeepWorld Launcher.
"""
from __future__ import annotations

import argparse
import json
import os
import pathlib
import re
import shutil
import sys
import zipfile
from typing import Any, Iterable

PLATFORM_NAMES = {"windows": "windows", "linux": "linux", "macos": "osx", "osx": "osx"}


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Extract launcher profile from an installed Minecraft instance")
    parser.add_argument("instance", type=pathlib.Path)
    parser.add_argument("--version-id", default="", help="Version directory name; auto-detected when omitted")
    parser.add_argument("--platform", choices=("windows", "linux", "macos"), default="windows")
    parser.add_argument("--arch", choices=("x64", "arm64"), default="x64")
    parser.add_argument("--output", type=pathlib.Path, default=pathlib.Path("build/imported/launch-profile.json"))
    parser.add_argument("--copy-runtime-to", type=pathlib.Path, default=None,
                        help="Copy selected libraries/assets/versions and extracted natives into this directory")
    parser.add_argument("--server-host", default="")
    parser.add_argument("--server-port", type=int, default=25565)
    return parser.parse_args()


def read_json(path: pathlib.Path) -> dict[str, Any]:
    try:
        value = json.loads(path.read_text("utf-8-sig"))
    except (OSError, UnicodeError, json.JSONDecodeError) as exc:
        raise RuntimeError(f"Cannot read JSON {path}: {exc}") from exc
    if not isinstance(value, dict):
        raise RuntimeError(f"Expected object in {path}")
    return value


def locate_minecraft_root(instance: pathlib.Path) -> pathlib.Path:
    instance = instance.expanduser().resolve()
    for candidate in (instance, instance / ".minecraft", instance / "minecraft"):
        if (candidate / "versions").is_dir() and (candidate / "libraries").is_dir():
            return candidate
    raise RuntimeError("Could not find versions/ and libraries/ in the instance")


def auto_version(root: pathlib.Path) -> str:
    candidates: list[tuple[float, str]] = []
    for directory in (root / "versions").iterdir():
        if not directory.is_dir():
            continue
        json_path = directory / f"{directory.name}.json"
        if not json_path.is_file():
            continue
        data = read_json(json_path)
        score = json_path.stat().st_mtime
        text = f"{directory.name} {data.get('id', '')} {data.get('mainClass', '')}".lower()
        if "forge" in text or "neoforge" in text:
            score += 10_000_000_000
        candidates.append((score, directory.name))
    if not candidates:
        raise RuntimeError("No Minecraft version JSON found")
    return max(candidates)[1]


def version_json(root: pathlib.Path, version_id: str) -> tuple[pathlib.Path, dict[str, Any]]:
    path = root / "versions" / version_id / f"{version_id}.json"
    if not path.is_file():
        raise RuntimeError(f"Version JSON not found: {path}")
    return path, read_json(path)


def merge_version(root: pathlib.Path, version_id: str, seen: set[str] | None = None) -> dict[str, Any]:
    seen = seen or set()
    if version_id in seen:
        raise RuntimeError(f"Version inheritance cycle: {version_id}")
    seen.add(version_id)
    _, child = version_json(root, version_id)
    parent_id = str(child.get("inheritsFrom") or "")
    if not parent_id:
        child["_version_chain"] = [version_id]
        return child
    parent = merge_version(root, parent_id, seen)
    merged = dict(parent)
    for key, value in child.items():
        if key in {"libraries"}:
            merged[key] = list(parent.get(key) or []) + list(value or [])
        elif key == "arguments":
            parent_args = parent.get("arguments") if isinstance(parent.get("arguments"), dict) else {}
            child_args = value if isinstance(value, dict) else {}
            merged[key] = {
                "jvm": list(parent_args.get("jvm") or []) + list(child_args.get("jvm") or []),
                "game": list(parent_args.get("game") or []) + list(child_args.get("game") or []),
            }
        else:
            merged[key] = value
    merged["_version_chain"] = list(parent.get("_version_chain") or [parent_id]) + [version_id]
    return merged


def os_context(target: str, arch: str) -> dict[str, str]:
    return {
        "name": PLATFORM_NAMES[target],
        "arch": "x86_64" if arch == "x64" else "aarch64",
        "version": "",
    }


def rule_matches(rule: dict[str, Any], context: dict[str, str]) -> bool:
    os_rule = rule.get("os") if isinstance(rule.get("os"), dict) else None
    if os_rule:
        name = str(os_rule.get("name") or "")
        arch = str(os_rule.get("arch") or "")
        version = str(os_rule.get("version") or "")
        if name and name != context["name"]:
            return False
        if arch and arch not in {context["arch"], "x86_64" if context["arch"] == "x86_64" else context["arch"]}:
            return False
        if version:
            try:
                if not re.search(version, context["version"]):
                    return False
            except re.error:
                return False
    features = rule.get("features")
    if isinstance(features, dict) and any(bool(value) for value in features.values()):
        # Launcher currently does not enable demo/custom-resolution/quick-play features.
        return False
    return True


def rules_allow(rules: Any, context: dict[str, str]) -> bool:
    if not isinstance(rules, list) or not rules:
        return True
    allowed = False
    for rule in rules:
        if not isinstance(rule, dict) or not rule_matches(rule, context):
            continue
        allowed = str(rule.get("action") or "allow") == "allow"
    return allowed


def flatten_arguments(items: Any, context: dict[str, str]) -> list[str]:
    result: list[str] = []
    if not isinstance(items, list):
        return result
    for item in items:
        if isinstance(item, str):
            result.append(item)
            continue
        if not isinstance(item, dict) or not rules_allow(item.get("rules"), context):
            continue
        value = item.get("value")
        if isinstance(value, str):
            result.append(value)
        elif isinstance(value, list):
            result.extend(str(part) for part in value if isinstance(part, (str, int, float)))
    return result


def maven_path(name: str) -> str:
    parts = name.split(":")
    if len(parts) < 3:
        return ""
    group, artifact, version = parts[:3]
    classifier = parts[3] if len(parts) > 3 else ""
    extension = "jar"
    if "@" in version:
        version, extension = version.split("@", 1)
    filename = f"{artifact}-{version}{'-' + classifier if classifier else ''}.{extension}"
    return f"{group.replace('.', '/')}/{artifact}/{version}/{filename}"


def artifact_path(library: dict[str, Any]) -> str:
    downloads = library.get("downloads") if isinstance(library.get("downloads"), dict) else {}
    artifact = downloads.get("artifact") if isinstance(downloads.get("artifact"), dict) else {}
    path = str(artifact.get("path") or "")
    return path or maven_path(str(library.get("name") or ""))


def native_classifier(library: dict[str, Any], target: str, arch: str) -> str:
    natives = library.get("natives") if isinstance(library.get("natives"), dict) else {}
    value = str(natives.get(PLATFORM_NAMES[target]) or "")
    return value.replace("${arch}", "64" if arch == "x64" else "arm64")


def native_artifact_path(library: dict[str, Any], classifier: str) -> str:
    downloads = library.get("downloads") if isinstance(library.get("downloads"), dict) else {}
    classifiers = downloads.get("classifiers") if isinstance(downloads.get("classifiers"), dict) else {}
    value = classifiers.get(classifier) if isinstance(classifiers.get(classifier), dict) else {}
    path = str(value.get("path") or "") if isinstance(value, dict) else ""
    if path:
        return path
    name = str(library.get("name") or "")
    parts = name.split(":")
    if len(parts) >= 3:
        return maven_path(":".join(parts[:3] + [classifier]))
    return ""


def copy_file(root: pathlib.Path, source: pathlib.Path, destination_root: pathlib.Path, rel: str) -> None:
    target = destination_root / pathlib.PurePosixPath(rel)
    target.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, target)


def extract_natives(jar: pathlib.Path, target: pathlib.Path, excludes: Iterable[str]) -> int:
    count = 0
    exclude_prefixes = tuple(str(value).replace("\\", "/") for value in excludes)
    with zipfile.ZipFile(jar) as bundle:
        for item in bundle.infolist():
            name = item.filename.replace("\\", "/")
            upper = name.upper()
            if item.is_dir() or upper.startswith("META-INF/") or any(name.startswith(prefix) for prefix in exclude_prefixes):
                continue
            if name.endswith((".dll", ".so", ".dylib", ".jnilib")):
                destination = target / pathlib.PurePosixPath(name).name
                destination.parent.mkdir(parents=True, exist_ok=True)
                with bundle.open(item) as src, destination.open("wb") as dst:
                    shutil.copyfileobj(src, dst)
                count += 1
    return count


def translate_placeholder(value: str) -> str:
    replacements = {
        "${auth_player_name}": "${username}",
        "${auth_uuid}": "${uuid}",
        "${auth_access_token}": "${access_token}",
        "${game_directory}": "${game_directory}",
        "${assets_root}": "${assets_root}",
        "${natives_directory}": "${natives_directory}",
        "${launcher_name}": "${launcher_name}",
        "${launcher_version}": "${launcher_version}",
        "${version_name}": "${version_name}",
        "${classpath_separator}": os.pathsep,
        "${library_directory}": "${game_directory}/libraries",
        "${user_type}": "legacy",
        "${version_type}": "DeepWorld",
        "${auth_xuid}": "",
        "${clientid}": "",
    }
    for old, new in replacements.items():
        value = value.replace(old, new)
    return value


def filter_jvm_args(args: list[str]) -> list[str]:
    result: list[str] = []
    skip_next = False
    for arg in args:
        if skip_next:
            skip_next = False
            continue
        if arg in {"-cp", "-classpath", "--class-path"}:
            skip_next = True
            continue
        if arg == "${classpath}" or "java.library.path" in arg:
            continue
        translated = translate_placeholder(arg)
        if "${classpath}" in translated:
            continue
        if translated:
            result.append(translated)
    return result



def copy_assets(root: pathlib.Path, target_runtime: pathlib.Path | None, merged: dict[str, Any], missing: list[str], runtime_files: list[str]) -> tuple[str, int]:
    asset_index = merged.get("assetIndex") if isinstance(merged.get("assetIndex"), dict) else {}
    asset_id = str(asset_index.get("id") or merged.get("assets") or "")
    if not asset_id:
        return "", 0
    index_source = root / "assets" / "indexes" / f"{asset_id}.json"
    index_rel = f"assets/indexes/{asset_id}.json"
    if not index_source.is_file():
        missing.append(index_rel)
        return asset_id, 0
    try:
        index_data = read_json(index_source)
    except RuntimeError:
        missing.append(index_rel)
        return asset_id, 0
    if target_runtime:
        copy_file(root, index_source, target_runtime, index_rel)
    runtime_files.append(index_rel)
    objects = index_data.get("objects") if isinstance(index_data.get("objects"), dict) else {}
    copied = 0
    seen: set[str] = set()
    for entry in objects.values():
        if not isinstance(entry, dict):
            continue
        digest = str(entry.get("hash") or "").lower()
        if not re.fullmatch(r"[a-f0-9]{40}", digest) or digest in seen:
            continue
        seen.add(digest)
        rel = f"assets/objects/{digest[:2]}/{digest}"
        source = root / pathlib.PurePosixPath(rel)
        if source.is_file():
            if target_runtime:
                copy_file(root, source, target_runtime, rel)
            runtime_files.append(rel)
            copied += 1
        else:
            missing.append(rel)
    return asset_id, copied


def copy_logging_config(root: pathlib.Path, target_runtime: pathlib.Path | None, merged: dict[str, Any], missing: list[str], runtime_files: list[str]) -> str:
    logging = merged.get("logging") if isinstance(merged.get("logging"), dict) else {}
    client = logging.get("client") if isinstance(logging.get("client"), dict) else {}
    file_data = client.get("file") if isinstance(client.get("file"), dict) else {}
    file_id = str(file_data.get("id") or "")
    argument = str(client.get("argument") or "")
    if not file_id:
        return ""
    rel = f"assets/log_configs/{file_id}"
    source = root / pathlib.PurePosixPath(rel)
    if source.is_file():
        if target_runtime:
            copy_file(root, source, target_runtime, rel)
        runtime_files.append(rel)
        return argument.replace("${path}", "${assets_root}/log_configs/" + file_id)
    missing.append(rel)
    return ""

def main() -> int:
    args = parse_args()
    try:
        root = locate_minecraft_root(args.instance)
        version_id = args.version_id or auto_version(root)
        merged = merge_version(root, version_id)
        context = os_context(args.platform, args.arch)
        libraries: list[str] = []
        missing: list[str] = []
        runtime_files: list[str] = []
        target_runtime = args.copy_runtime_to.expanduser().resolve() if args.copy_runtime_to else None
        natives_rel = f"natives/{args.platform}-{args.arch}"
        natives_target = (target_runtime / natives_rel) if target_runtime else (root / natives_rel)
        native_count = 0

        for library in merged.get("libraries") or []:
            if not isinstance(library, dict) or not rules_allow(library.get("rules"), context):
                continue
            rel = artifact_path(library)
            if rel:
                source = root / "libraries" / pathlib.PurePosixPath(rel)
                classpath_rel = f"libraries/{rel}"
                if source.is_file():
                    libraries.append(classpath_rel)
                    runtime_files.append(classpath_rel)
                    if target_runtime:
                        copy_file(root, source, target_runtime, classpath_rel)
                else:
                    missing.append(classpath_rel)
            classifier = native_classifier(library, args.platform, args.arch)
            if classifier:
                native_rel = native_artifact_path(library, classifier)
                native_source = root / "libraries" / pathlib.PurePosixPath(native_rel)
                if native_source.is_file():
                    extracts = library.get("extract") if isinstance(library.get("extract"), dict) else {}
                    excludes = extracts.get("exclude") if isinstance(extracts.get("exclude"), list) else []
                    native_count += extract_natives(native_source, natives_target, excludes)
                    if target_runtime:
                        class_rel = f"libraries/{native_rel}"
                        copy_file(root, native_source, target_runtime, class_rel)
                        runtime_files.append(class_rel)
                else:
                    missing.append(f"libraries/{native_rel}")

        # The client JAR normally belongs to the oldest/base version in the chain.
        # For Forge/NeoForge, FML loads the patched client from libraryDirectory
        # (client-*-srg/extra + forge-*-client). Putting vanilla versions/*.jar on
        # -cp creates a duplicate module (`_1._20._1`) and crashes at launch.
        chain = list(merged.get("_version_chain") or [version_id])
        main_class = str(merged.get("mainClass") or "")
        is_mod_loader = "forge" in version_id.lower() or "neoforge" in version_id.lower() \
            or "bootstraplauncher" in main_class.lower()
        client_jar_rel = ""
        for candidate_id in chain:
            candidate = root / "versions" / candidate_id / f"{candidate_id}.jar"
            if candidate.is_file():
                client_jar_rel = f"versions/{candidate_id}/{candidate_id}.jar"
                runtime_files.append(client_jar_rel)
                if target_runtime:
                    copy_file(root, candidate, target_runtime, client_jar_rel)
                if not is_mod_loader and client_jar_rel not in libraries:
                    libraries.append(client_jar_rel)
                break
        if not client_jar_rel and not is_mod_loader:
            missing.append("Minecraft client JAR")

        # Safety net: never put vanilla version jars on Forge/NeoForge classpath.
        if is_mod_loader:
            libraries[:] = [
                item for item in libraries
                if not (
                    item.replace("\\", "/").lower().startswith("versions/")
                    and item.lower().endswith(".jar")
                    and "forge" not in item.lower()
                    and "neoforge" not in item.lower()
                )
            ]

        # Forge installer outputs that FML discovers via -DlibraryDirectory.
        forge_runtime_patterns = (
            "libraries/net/minecraft/client/",
            "libraries/net/minecraftforge/forge/",
            "libraries/net/minecraftforge/fmlcore/",
            "libraries/net/minecraftforge/javafmllanguage/",
            "libraries/net/minecraftforge/lowcodelanguage/",
            "libraries/net/minecraftforge/mclanguage/",
        )
        for pattern in forge_runtime_patterns:
            source_root = root / pathlib.PurePosixPath(pattern)
            if not source_root.is_dir():
                continue
            for jar in source_root.rglob("*.jar"):
                rel = str(jar.relative_to(root)).replace("\\", "/")
                runtime_files.append(rel)
                if target_runtime:
                    copy_file(root, jar, target_runtime, rel)

        # Copy version JSON chain for diagnostics and future migrations.
        for candidate_id in chain:
            json_path = root / "versions" / candidate_id / f"{candidate_id}.json"
            if json_path.is_file() and target_runtime:
                rel = f"versions/{candidate_id}/{candidate_id}.json"
                copy_file(root, json_path, target_runtime, rel)
                runtime_files.append(rel)

        # Always ship extracted natives with the runtime tree.
        if target_runtime and natives_target.is_dir():
            for native in natives_target.rglob("*"):
                if native.is_file():
                    rel = str(native.relative_to(target_runtime)).replace("\\", "/")
                    runtime_files.append(rel)

        arguments = merged.get("arguments") if isinstance(merged.get("arguments"), dict) else {}
        jvm = flatten_arguments(arguments.get("jvm"), context)
        game = flatten_arguments(arguments.get("game"), context)
        if not game and merged.get("minecraftArguments"):
            # Legacy profiles use a space-separated string. 1.20.1 should not.
            game = str(merged["minecraftArguments"]).split()
        jvm = filter_jvm_args(jvm)
        game = [translate_placeholder(value) for value in game if translate_placeholder(value) != ""]

        asset_id, asset_objects = copy_assets(root, target_runtime, merged, missing, runtime_files)
        logging_argument = copy_logging_config(root, target_runtime, merged, missing, runtime_files)
        if logging_argument:
            jvm.append(logging_argument)
        game = [arg.replace("${assets_index_name}", asset_id) for arg in game]
        # Minecraft 1.20+ ignores --server/--port; use quickPlay for auto-join.
        cleaned: list[str] = []
        skip = False
        for arg in game:
            if skip:
                skip = False
                continue
            if arg in ("--server", "--port", "--quickPlayMultiplayer"):
                skip = True
                continue
            cleaned.append(arg)
        game = cleaned
        if args.server_host:
            port = max(1, min(65535, args.server_port))
            address = args.server_host if port == 25565 else f"{args.server_host}:{port}"
            game += ["--quickPlayMultiplayer", address]
        elif "${server_host}" not in " ".join(game):
            # Leave placeholders for the DeepWorld launcher to fill at runtime.
            game += ["--quickPlayMultiplayer", "${server_host}:${server_port}"]

        profile = {
            "schema": 1,
            "source_version_id": version_id,
            "version_chain": chain,
            "target": {"platform": args.platform, "arch": args.arch},
            "main_class": str(merged.get("mainClass") or ""),
            "classpath": list(dict.fromkeys(libraries)),
            "jvm_args": jvm,
            "game_args": game,
            "working_directory": ".",
            "natives_directory": natives_rel,
            "environment": {},
            "asset_index": asset_id,
            "java_major": int((merged.get("javaVersion") or {}).get("majorVersion") or 17),
            "runtime_files": list(dict.fromkeys(runtime_files)),
            "native_files_extracted": native_count,
            "asset_objects_copied": asset_objects,
            "missing_files": missing,
        }
        if not profile["main_class"]:
            raise RuntimeError("Merged version profile has no mainClass")
        args.output.parent.mkdir(parents=True, exist_ok=True)
        args.output.write_text(json.dumps(profile, ensure_ascii=False, indent=2), "utf-8")
        print(args.output)
        print(f"Version: {version_id}; classpath: {len(libraries)}; natives: {native_count}; assets: {asset_objects}; missing: {len(missing)}")
        if missing:
            print("Missing runtime files:", file=sys.stderr)
            for item in missing:
                print(f"  - {item}", file=sys.stderr)
            return 3
        return 0
    except Exception as exc:
        print(f"ERROR: {exc}", file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
