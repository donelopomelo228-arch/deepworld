#!/usr/bin/env python3
"""Merge YOOKASSA_* + donation bridge settings into Timeweb config/local.php via FTP.

Secrets come from env or ~/.config/deepworld/yookassa.env (never from git).
Usage:
  YOOKASSA_SHOP_ID=... YOOKASSA_SECRET_KEY=live_... python3 scripts/enable-yookassa-prod.py
"""
from __future__ import annotations

import os
import re
import sys
import tempfile
from pathlib import Path

ENV_DEPLOY = Path.home() / ".config/deepworld/deploy.env"
ENV_YK = Path.home() / ".config/deepworld/yookassa.env"

RETURN_URL = "https://deepworld.site/pages/donate.php?payment=return"
LP_CMD = "lp user {player} parent addtemp {group} {duration}"


def load_env_file(path: Path) -> dict[str, str]:
    out: dict[str, str] = {}
    if not path.is_file():
        return out
    for line in path.read_text(encoding="utf-8", errors="replace").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        k, v = line.split("=", 1)
        out[k.strip()] = v.strip().strip('"').strip("'")
    return out


def php_escape(value: str) -> str:
    return value.replace("\\", "\\\\").replace("'", "\\'")


def upsert_php_return(config: str, key: str, php_value: str) -> str:
    pattern = re.compile(
        rf"(['\"]{re.escape(key)}['\"]\s*=>\s*)([^,\n]+)(,?)",
        re.MULTILINE,
    )
    if pattern.search(config):
        return pattern.sub(rf"\g<1>{php_value}\3", config, count=1)
    # Insert before closing ];
    insert = f"    '{key}' => {php_value},\n"
    closing = re.search(r"\n\];\s*\Z", config)
    if not closing:
        raise SystemExit("Could not find closing ]; in local.php")
    return config[: closing.start()] + "\n" + insert + config[closing.start() :]


def main() -> None:
    deploy = load_env_file(ENV_DEPLOY)
    yk = load_env_file(ENV_YK)

    shop_id = (os.environ.get("YOOKASSA_SHOP_ID") or yk.get("YOOKASSA_SHOP_ID") or "").strip()
    secret = (os.environ.get("YOOKASSA_SECRET_KEY") or yk.get("YOOKASSA_SECRET_KEY") or "").strip()
    return_url = (
        os.environ.get("YOOKASSA_RETURN_URL")
        or yk.get("YOOKASSA_RETURN_URL")
        or RETURN_URL
    ).strip()
    grants = (
        os.environ.get("DONATION_BRIDGE_GRANTS")
        or yk.get("DONATION_BRIDGE_GRANTS")
        or "true"
    ).strip().lower()
    lp_cmd = (
        os.environ.get("DONATION_LP_GROUP_COMMAND")
        or yk.get("DONATION_LP_GROUP_COMMAND")
        or LP_CMD
    ).strip()

    if not shop_id or not secret:
        print(
            "Missing YOOKASSA_SHOP_ID / YOOKASSA_SECRET_KEY.\n"
            f"Put them in {ENV_YK} or export in the environment.",
            file=sys.stderr,
        )
        sys.exit(2)

    host = deploy.get("DEPLOY_HOST") or deploy.get("DEPLOY_IP")
    user = deploy.get("DEPLOY_USER")
    password = deploy.get("DEPLOY_PASSWORD")
    remote_root = deploy.get("DEPLOY_REMOTE_ROOT", "DeepWorld.site/public_html")
    if not host or not user or not password:
        raise SystemExit(f"Incomplete deploy credentials in {ENV_DEPLOY}")

    remote_path = f"{remote_root.rstrip('/')}/config/local.php"

    from ftplib import FTP

    ftp = FTP()
    ftp.connect(host, 21, timeout=60)
    ftp.login(user, password)
    ftp.set_pasv(True)

    chunks: list[bytes] = []
    ftp.retrbinary(f"RETR {remote_path}", chunks.append)
    original = b"".join(chunks).decode("utf-8")

    updated = original
    updated = upsert_php_return(updated, "YOOKASSA_SHOP_ID", f"'{php_escape(shop_id)}'")
    updated = upsert_php_return(updated, "YOOKASSA_SECRET_KEY", f"'{php_escape(secret)}'")
    updated = upsert_php_return(updated, "YOOKASSA_RETURN_URL", f"'{php_escape(return_url)}'")
    grants_php = "true" if grants in {"1", "true", "yes", "on"} else "false"
    updated = upsert_php_return(updated, "DONATION_BRIDGE_GRANTS", grants_php)
    updated = upsert_php_return(
        updated, "DONATION_LP_GROUP_COMMAND", f"'{php_escape(lp_cmd)}'"
    )

    if updated == original:
        print("No changes needed (keys already present).")
    else:
        backup = remote_path + ".bak-pre-yookassa"
        try:
            ftp.delete(backup)
        except Exception:
            pass
        ftp.rename(remote_path, backup)
        with tempfile.NamedTemporaryFile("w", encoding="utf-8", delete=False) as tmp:
            tmp.write(updated)
            tmp_path = tmp.name
        with open(tmp_path, "rb") as fh:
            ftp.storbinary(f"STOR {remote_path}", fh)
        Path(tmp_path).unlink(missing_ok=True)
        print(f"Updated {remote_path} (backup: {backup})")

    ftp.quit()
    print(f"Shop ID length: {len(shop_id)}")
    print(f"Secret prefix: {secret[:5]}… (len={len(secret)})")
    print(f"Return URL: {return_url}")
    print(f"Bridge grants: {grants_php}")
    print("Done. Verify https://deepworld.site/pages/donate.php")


if __name__ == "__main__":
    main()
