#!/usr/bin/env bash
# Deploy a local directory tree into Timeweb public_html (FTP preferred; SFTP if paramiko available).
# Usage: scripts/deploy-hosting.sh [local_dir]
# Env file: ~/.config/deepworld/deploy.env
set -euo pipefail

ENV_FILE="${DEPLOY_ENV_FILE:-$HOME/.config/deepworld/deploy.env}"
if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing $ENV_FILE" >&2
  exit 1
fi
# shellcheck disable=SC1090
set -a
# strip surrounding quotes from values
source <(sed -E "s/^([A-Z0-9_]+)='(.*)'$/\\1=\\2/; s/^([A-Z0-9_]+)=\"(.*)\"$/\\1=\\2/" "$ENV_FILE")
set +a

LOCAL_DIR="${1:-}"
if [[ -z "$LOCAL_DIR" ]]; then
  echo "Usage: $0 <local_directory_to_mirror_into_remote_public_html>" >&2
  exit 1
fi
LOCAL_DIR="$(cd "$LOCAL_DIR" && pwd)"
REMOTE_ROOT="${DEPLOY_REMOTE_ROOT:-DeepWorld.site/public_html}"
HOST="${DEPLOY_HOST:-${DEPLOY_IP:-}}"
USER="${DEPLOY_USER:?}"
PASS="${DEPLOY_PASSWORD:?}"
PROTO="${DEPLOY_PROTOCOL:-auto}"

echo "Deploy: $LOCAL_DIR -> ${USER}@${HOST}:/${REMOTE_ROOT}/"
echo "Protocol preference: $PROTO"

python3 - "$LOCAL_DIR" "$HOST" "$USER" "$PASS" "$REMOTE_ROOT" "$PROTO" << 'PY'
import os, sys, stat
from pathlib import Path

local_dir, host, user, password, remote_root, proto = sys.argv[1:7]
local = Path(local_dir)
files = [p for p in local.rglob("*") if p.is_file()]
print(f"Local files: {len(files)}")

def upload_ftp():
    from ftplib import FTP, error_perm
    ftp = FTP()
    ftp.connect(host, 21, timeout=60)
    ftp.login(user, password)
    ftp.set_pasv(True)

    def ensure_dir(path: str):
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

    ensure_dir(remote_root)
    uploaded = 0
    for p in sorted(files):
        rel = p.relative_to(local).as_posix()
        remote_dir = "/".join([remote_root.rstrip("/"), *rel.split("/")[:-1]]).rstrip("/")
        ensure_dir(remote_dir)
        remote_name = rel.split("/")[-1]
        with p.open("rb") as fh:
            ftp.storbinary(f"STOR {remote_name}", fh)
        uploaded += 1
        print(f"  OK  {rel}")
    ftp.quit()
    return uploaded

def upload_sftp():
    import paramiko
    transport = paramiko.Transport((host, 22))
    transport.connect(username=user, password=password)
    sftp = paramiko.SFTPClient.from_transport(transport)

    def ensure_dir(path: str):
        parts = [p for p in path.strip("/").split("/") if p]
        cur = ""
        for part in parts:
            cur = f"{cur}/{part}"
            try:
                sftp.stat(cur)
            except IOError:
                sftp.mkdir(cur)

    ensure_dir(remote_root)
    uploaded = 0
    for p in sorted(files):
        rel = p.relative_to(local).as_posix()
        remote_path = f"{remote_root.rstrip('/')}/{rel}"
        ensure_dir(str(Path(remote_path).parent).replace("\\", "/"))
        sftp.put(str(p), remote_path)
        uploaded += 1
        print(f"  OK  {rel}")
    sftp.close()
    transport.close()
    return uploaded

used = None
uploaded = 0
errors = []

prefer_sftp = proto in ("sftp", "auto")
prefer_ftp = proto in ("ftp", "auto")

if prefer_sftp:
    try:
        import paramiko  # noqa: F401
        uploaded = upload_sftp()
        used = "sftp"
    except ImportError:
        if proto == "sftp":
            raise SystemExit("paramiko required for SFTP; install python-paramiko")
        print("SFTP skipped (paramiko not installed)")
    except Exception as e:
        errors.append(f"SFTP failed: {type(e).__name__}: {e}")
        print(errors[-1])
        if proto == "sftp":
            raise

if used is None and prefer_ftp:
    try:
        uploaded = upload_ftp()
        used = "ftp"
    except Exception as e:
        errors.append(f"FTP failed: {type(e).__name__}: {e}")
        print(errors[-1])
        raise

print(f"PROTOCOL={used}")
print(f"UPLOADED={uploaded}")
PY
