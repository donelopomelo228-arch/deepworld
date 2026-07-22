#!/usr/bin/env python3
"""Download a public modpack archive, including large Google Drive files.

This helper runs on the user's computer. It is intentionally independent from
Google credentials and supports only files shared as "Anyone with the link".
"""
from __future__ import annotations

import argparse
import http.cookiejar
import os
import pathlib
import re
import sys
import urllib.parse
import urllib.request
from html.parser import HTMLParser

CHUNK = 1024 * 1024
UA = "DeepWorld-Modpack-Downloader/1.0"


class DownloadFormParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.action = ""
        self.inputs: dict[str, str] = {}
        self.in_download_form = False

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        values = {key: value or "" for key, value in attrs}
        if tag == "form" and (values.get("id") == "download-form" or "download" in values.get("action", "")):
            self.in_download_form = True
            self.action = values.get("action", "")
        elif tag == "input" and self.in_download_form and values.get("name"):
            self.inputs[values["name"]] = values.get("value", "")

    def handle_endtag(self, tag: str) -> None:
        if tag == "form" and self.in_download_form:
            self.in_download_form = False


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Download a public modpack ZIP")
    parser.add_argument("url")
    parser.add_argument("--output", type=pathlib.Path, default=pathlib.Path("build/downloads"))
    parser.add_argument("--filename", default="")
    return parser.parse_args()


def google_file_id(url: str) -> str:
    patterns = [r"/file/d/([A-Za-z0-9_-]+)", r"[?&]id=([A-Za-z0-9_-]+)"]
    for pattern in patterns:
        match = re.search(pattern, url)
        if match:
            return match.group(1)
    return ""


def safe_filename(value: str, fallback: str = "modpack.zip") -> str:
    value = pathlib.PurePath(value).name
    value = re.sub(r"[^A-Za-z0-9А-Яа-я._() +-]", "_", value).strip(" .")
    return value[:180] or fallback


def disposition_filename(header: str) -> str:
    if not header:
        return ""
    encoded = re.search(r"filename\*=UTF-8''([^;]+)", header, re.I)
    if encoded:
        return urllib.parse.unquote(encoded.group(1))
    plain = re.search(r'filename="?([^";]+)', header, re.I)
    return plain.group(1).strip() if plain else ""


def is_download(response: object) -> bool:
    headers = response.headers  # type: ignore[attr-defined]
    disposition = headers.get("Content-Disposition", "")
    content_type = headers.get("Content-Type", "").lower()
    return "attachment" in disposition.lower() or not any(kind in content_type for kind in ("text/html", "application/xhtml"))


def open_google(opener: urllib.request.OpenerDirector, cookiejar: http.cookiejar.CookieJar, file_id: str):
    first = f"https://drive.google.com/uc?export=download&id={urllib.parse.quote(file_id)}"
    response = opener.open(urllib.request.Request(first, headers={"User-Agent": UA}), timeout=90)
    if is_download(response):
        return response
    html = response.read(4 * 1024 * 1024).decode("utf-8", errors="replace")
    parser = DownloadFormParser()
    parser.feed(html)
    if parser.action:
        action = urllib.parse.urljoin(response.geturl(), parser.action)
        query = urllib.parse.urlencode(parser.inputs)
        separator = "&" if "?" in action else "?"
        return opener.open(urllib.request.Request(action + separator + query, headers={"User-Agent": UA}), timeout=90)
    # Older Drive confirmation flow stores the token in a cookie or HTML.
    token = ""
    for cookie in cookiejar:
        if cookie.name.startswith("download_warning"):
            token = cookie.value
            break
    if not token:
        match = re.search(r"confirm=([0-9A-Za-z_-]+)", html)
        token = match.group(1) if match else ""
    if token:
        confirmed = first + "&confirm=" + urllib.parse.quote(token)
        return opener.open(urllib.request.Request(confirmed, headers={"User-Agent": UA}), timeout=90)
    raise RuntimeError("Google Drive did not provide a public download link. Check sharing permissions.")


def download(url: str, output: pathlib.Path, preferred_name: str = "") -> pathlib.Path:
    cookiejar = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cookiejar))
    file_id = google_file_id(url)
    if file_id and "drive.google.com" in urllib.parse.urlparse(url).netloc.lower():
        response = open_google(opener, cookiejar, file_id)
    else:
        if not url.lower().startswith("https://"):
            raise RuntimeError("Only HTTPS download links are supported")
        response = opener.open(urllib.request.Request(url, headers={"User-Agent": UA}), timeout=90)
    if not is_download(response):
        raise RuntimeError("The URL returned a web page instead of an archive")

    name = preferred_name or disposition_filename(response.headers.get("Content-Disposition", ""))
    if not name:
        name = pathlib.PurePosixPath(urllib.parse.urlparse(response.geturl()).path).name
    name = safe_filename(name)
    if not name.lower().endswith(".zip"):
        name += ".zip"
    output.mkdir(parents=True, exist_ok=True)
    target = output / name
    temporary = target.with_suffix(target.suffix + ".part")
    total = int(response.headers.get("Content-Length") or 0)
    received = 0
    with temporary.open("wb") as file:
        while True:
            chunk = response.read(CHUNK)
            if not chunk:
                break
            file.write(chunk)
            received += len(chunk)
            if total:
                print(f"\rDownloaded {received / 1024**2:.1f} / {total / 1024**2:.1f} MiB", end="", flush=True)
            else:
                print(f"\rDownloaded {received / 1024**2:.1f} MiB", end="", flush=True)
    print()
    if total and received != total:
        temporary.unlink(missing_ok=True)
        raise RuntimeError(f"Incomplete download: {received} of {total} bytes")
    temporary.replace(target)
    return target


def main() -> int:
    args = parse_args()
    try:
        target = download(args.url.strip(), args.output.expanduser(), args.filename)
        print(target.resolve())
        return 0
    except Exception as exc:
        print(f"ERROR: {exc}", file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
