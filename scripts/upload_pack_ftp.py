#!/usr/bin/env python3
"""Resume-friendly FTP upload of Industrial release files to Timeweb."""
from __future__ import annotations

import os
import sys
import time
from pathlib import Path
from ftplib import FTP, error_perm

ENV_FILE = Path.home() / ".config/deepworld/deploy.env"
LOCAL = Path("/home/igor/Проекты/deepworld/industrial/build/release-0.2.0-alpha/files")
REMOTE_SUFFIX = "downloads/modpacks/industrial/0.2.0-alpha/files"


def load_env(path: Path) -> dict[str, str]:
    out: dict[str, str] = {}
    for raw in path.read_text().splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        out[key.strip()] = value.strip().strip("'\"")
    return out


def connect(env: dict[str, str]) -> FTP:
    ftp = FTP()
    ftp.connect(env["DEPLOY_HOST"], 21, timeout=120)
    ftp.login(env["DEPLOY_USER"], env["DEPLOY_PASSWORD"])
    ftp.set_pasv(True)
    ftp.encoding = "utf-8"
    return ftp


def ensure_dir(ftp: FTP, path: str) -> None:
    parts = [p for p in path.strip("/").split("/") if p]
    ftp.cwd("/")
    for part in parts:
        try:
            ftp.cwd(part)
        except error_perm:
            try:
                ftp.mkd(part)
            except error_perm:
                pass
            ftp.cwd(part)


def main() -> int:
    if not ENV_FILE.is_file():
        print(f"Missing {ENV_FILE}", file=sys.stderr)
        return 1
    if not LOCAL.is_dir():
        print(f"Missing {LOCAL}", file=sys.stderr)
        return 1

    env = load_env(ENV_FILE)
    remote_root = env.get("DEPLOY_REMOTE_ROOT", "DeepWorld.site/public_html").rstrip("/") + "/" + REMOTE_SUFFIX
    files = sorted(p for p in LOCAL.rglob("*") if p.is_file())
    print(f"TOTAL {len(files)} -> {remote_root}", flush=True)

    ftp = connect(env)
    ensure_dir(ftp, remote_root)

    ok = skip = fail = 0
    for i, path in enumerate(files, 1):
        rel = path.relative_to(LOCAL).as_posix()
        rdir = "/".join([remote_root, *rel.split("/")[:-1]]).rstrip("/")
        name = rel.split("/")[-1]
        size = path.stat().st_size

        for attempt in range(1, 4):
            try:
                ensure_dir(ftp, rdir)
                remote_size = None
                try:
                    remote_size = ftp.size(name)
                except Exception:
                    remote_size = None
                if remote_size is not None and int(remote_size) == size:
                    skip += 1
                    break
                with path.open("rb") as fh:
                    ftp.storbinary(f"STOR {name}", fh, blocksize=256 * 1024)
                ok += 1
                break
            except Exception as exc:
                if attempt == 3:
                    fail += 1
                    print(f"FAIL {rel}: {exc}", flush=True)
                else:
                    print(f"RETRY {rel} ({attempt}): {exc}", flush=True)
                    try:
                        ftp.quit()
                    except Exception:
                        pass
                    time.sleep(2)
                    ftp = connect(env)

        if i % 25 == 0 or i == len(files):
            print(f"[{i}/{len(files)}] ok={ok} skip={skip} fail={fail}", flush=True)

    try:
        ftp.quit()
    except Exception:
        pass
    print(f"DONE ok={ok} skip={skip} fail={fail}", flush=True)
    return 0 if fail == 0 else 2


if __name__ == "__main__":
    raise SystemExit(main())
