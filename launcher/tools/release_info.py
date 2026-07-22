#!/usr/bin/env python3
from __future__ import annotations
import argparse, hashlib, json
from pathlib import Path

def sha256(path: Path) -> str:
    h = hashlib.sha256()
    with path.open('rb') as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b''): h.update(chunk)
    return h.hexdigest()

def main():
    p = argparse.ArgumentParser(description='Create release metadata for DeepWorld admin panel')
    p.add_argument('installer', type=Path)
    p.add_argument('--version', required=True)
    p.add_argument('--platform', required=True, choices=['windows-x64','windows-arm64','linux-x64','linux-arm64','macos-x64','macos-arm64'])
    p.add_argument('--channel', default='stable', choices=['stable','beta','alpha'])
    p.add_argument('--url', required=True)
    p.add_argument('--output', type=Path, default=Path('release.json'))
    a = p.parse_args()
    result = {'version':a.version,'platform':a.platform,'channel':a.channel,'download_url':a.url,'sha256':sha256(a.installer),'file_size':a.installer.stat().st_size}
    a.output.write_text(json.dumps(result, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps(result, ensure_ascii=False, indent=2))
if __name__ == '__main__': main()
