#!/usr/bin/env python3
"""Compatibility entry point. Prefer build_release.py."""
from __future__ import annotations
import pathlib
import runpy
runpy.run_path(str(pathlib.Path(__file__).with_name("build_release.py")), run_name="__main__")
