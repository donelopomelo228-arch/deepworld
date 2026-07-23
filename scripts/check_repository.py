#!/usr/bin/env python3
"""Dependency-free repository consistency checks used locally and in CI."""
from __future__ import annotations

import json
import pathlib
import re
import subprocess
import sys

ROOT = pathlib.Path(__file__).resolve().parents[1]
ERRORS: list[str] = []


def fail(message: str) -> None:
    ERRORS.append(message)


def read(relative: str) -> str:
    path = ROOT / relative
    if not path.is_file():
        fail(f"Missing required file: {relative}")
        return ""
    return path.read_text("utf-8")


def check_json() -> int:
    count = 0
    ignored = {"node_modules", "target", "dist", "build", ".git"}
    for path in ROOT.rglob("*.json"):
        if any(part in ignored for part in path.parts):
            continue
        try:
            json.loads(path.read_text("utf-8"))
        except Exception as error:  # noqa: BLE001 - reporting all parser failures
            fail(f"Invalid JSON {path.relative_to(ROOT)}: {error}")
        count += 1
    return count


def table_names_from_schema(source: str) -> set[str]:
    return set(re.findall(r"CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?([A-Za-z0-9_]+)`?", source, re.I))


def check_database_parity() -> None:
    migrator = read("website/public_html/includes/database_schema.php")
    installer = read("website/deployment/install.sql")
    migrator_tables = table_names_from_schema(migrator)
    installer_tables = table_names_from_schema(installer)
    if migrator_tables != installer_tables:
        missing_install = sorted(migrator_tables - installer_tables)
        missing_migrator = sorted(installer_tables - migrator_tables)
        if missing_install:
            fail("Tables missing from install.sql: " + ", ".join(missing_install))
        if missing_migrator:
            fail("Tables missing from database_schema.php: " + ", ".join(missing_migrator))

    required_game_columns = {
        "connection_uuid", "validation_count", "last_validated_at", "revoked_at"
    }
    for column in required_game_columns:
        if column not in migrator:
            fail(f"Migration is missing launcher_game_sessions.{column}")
        if column not in installer:
            fail(f"Clean install is missing launcher_game_sessions.{column}")


def check_launcher_auth_contract() -> None:
    rust = read("launcher/src-tauri/src/lib.rs")
    if 'command.env("DEEPWORLD_SESSION_TOKEN", session_token)' not in rust:
        fail("Launcher does not pass the game token through the child environment")
    if 'replacements.insert("${session_token}", session_token' in rust:
        fail("Launcher exposes the game token in the Java command line")

    core_client = read("core/src/main/java/net/deepworld/core/client/DeepWorldClientEvents.java")
    core_network = read("core/src/main/java/net/deepworld/core/DeepWorldNetwork.java")
    core_service = read("core/src/main/java/net/deepworld/core/DeepWorldService.java")
    for needle, label in [
        ("DEEPWORLD_SESSION_TOKEN", "Core client environment token"),
        ("sendToServer", "Core client-to-server packet"),
        ("game-validate.php", "Core website validation endpoint"),
        ("authenticationGenerations", "reconnect generation guard"),
        ("authenticationInFlight.remove(playerId, generation)", "conditional stale-callback cleanup"),
    ]:
        if needle not in core_client + core_network + core_service:
            fail(f"Launcher authentication contract is missing: {label}")

    for relative in [
        "website/public_html/api/launcher/v1/game-session.php",
        "website/public_html/api/launcher/v1/game-validate.php",
    ]:
        if not (ROOT / relative).is_file():
            fail(f"Launcher authentication endpoint is missing: {relative}")

    profiles = [
        "launcher/examples/launch-profile.example.json",
        "website/examples/manifests/industrial-1.0.0.schema2.json",
    ]
    for relative in profiles:
        text = read(relative)
        if "${session_token}" in text:
            fail(f"Long command-line profile still contains session_token: {relative}")
        if "${access_token}" not in text:
            fail(f"Minecraft access-token placeholder is missing: {relative}")


def check_session_revocation() -> None:
    users = read("website/public_html/includes/users.php")
    change_password = read("website/public_html/api/change_password.php")
    reset_password = read("website/public_html/pages/reset_password.php")
    admin_users = read("website/public_html/pages/admin_users.php")
    account_settings = read("website/public_html/pages/account_settings.php")

    required = [
        "function user_revoke_auth_sessions",
        "launcher_auth_tokens",
        "launcher_game_sessions",
    ]
    for needle in required:
        if needle not in users:
            fail(f"Central session revocation is missing: {needle}")

    for relative, text in [
        ("api/change_password.php", change_password),
        ("pages/reset_password.php", reset_password),
        ("pages/admin_users.php", admin_users),
        ("pages/account_settings.php", account_settings),
    ]:
        if "user_revoke_auth_sessions" not in text:
            fail(f"Security-sensitive account mutation does not revoke launcher/game sessions: {relative}")


def check_versions() -> None:
    expected = {
        "VERSION": "1.8.0-dev",
        "website/VERSION": "1.5.2",
        "website/public_html/VERSION": "1.5.2",
    }
    for relative, value in expected.items():
        actual = read(relative).strip()
        if actual != value:
            fail(f"Version mismatch in {relative}: expected {value}, got {actual or '<empty>'}")

    package = json.loads(read("launcher/package.json") or "{}")
    tauri = json.loads(read("launcher/src-tauri/tauri.conf.json") or "{}")
    if package.get("version") != "1.1.0":
        fail("launcher/package.json must be version 1.1.0")
    if tauri.get("version") != "1.1.0":
        fail("tauri.conf.json must be version 1.1.0")
    if "mod_version=0.3.0-alpha" not in read("core/gradle.properties"):
        fail("DeepWorld Core version must be 0.3.0-alpha")


def check_no_generated_files() -> None:
    forbidden_names = {"node_modules", "target", "dist", "__pycache__", ".pytest_cache"}
    forbidden_suffixes = {".pyc", ".pyo"}

    tracked: list[pathlib.Path] | None = None
    if (ROOT / ".git").exists():
        result = subprocess.run(
            ["git", "-C", str(ROOT), "ls-files", "-z"],
            check=False,
            capture_output=True,
        )
        if result.returncode == 0:
            tracked = [
                pathlib.Path(item.decode("utf-8", errors="replace"))
                for item in result.stdout.split(b"\0")
                if item
            ]

    candidates = tracked if tracked is not None else [
        path.relative_to(ROOT) for path in ROOT.rglob("*") if path.is_file()
    ]
    for relative in candidates:
        if any(part in forbidden_names for part in relative.parts) or relative.suffix.lower() in forbidden_suffixes:
            fail(f"Generated file must not be committed: {relative}")


def main() -> int:
    json_count = check_json()
    check_database_parity()
    check_launcher_auth_contract()
    check_session_revocation()
    check_versions()
    check_no_generated_files()

    if ERRORS:
        print("Repository checks failed:", file=sys.stderr)
        for error in ERRORS:
            print(f" - {error}", file=sys.stderr)
        return 1

    print(f"Repository consistency OK ({json_count} JSON files checked).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
