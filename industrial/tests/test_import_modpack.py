from __future__ import annotations

import argparse
import importlib.util
import json
import pathlib
import tempfile
import unittest
import sys
import zipfile

SCRIPT = pathlib.Path(__file__).resolve().parents[1] / "tools" / "import_modpack.py"
SPEC = importlib.util.spec_from_file_location("deepworld_importer", SCRIPT)
assert SPEC and SPEC.loader
mod = importlib.util.module_from_spec(SPEC)
sys.modules[SPEC.name] = mod
SPEC.loader.exec_module(mod)


def make_forge_jar(path: pathlib.Path, mod_id: str, version: str = "1.0.0") -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    mods_toml = f'''modLoader="javafml"\nloaderVersion="[47,)"\nlicense="MIT"\n[[mods]]\nmodId="{mod_id}"\nversion="{version}"\ndisplayName="{mod_id.title()}"\n'''
    with zipfile.ZipFile(path, "w", zipfile.ZIP_DEFLATED) as zf:
        zf.writestr("META-INF/mods.toml", mods_toml)
        zf.writestr("META-INF/MANIFEST.MF", f"Manifest-Version: 1.0\nImplementation-Version: {version}\n")


class ImporterTests(unittest.TestCase):
    def args(self, output: pathlib.Path) -> argparse.Namespace:
        return argparse.Namespace(
            output=output, slug="deepworld-industrial", name="DeepWorld Industrial",
            version="0.1.0-alpha", minecraft="1.20.1", loader="forge",
            loader_version="47.4.10", resolve_downloads=False,
            include_runtime=False, include_user_settings=False, strict=False,
            max_files=1000, max_unpacked_gib=1.0,
        )

    def test_raw_pack_is_split_and_audited(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            root = pathlib.Path(tmp)
            source = root / "source"
            make_forge_jar(source / "mods" / "mekanism.jar", "mekanism")
            make_forge_jar(source / "mods" / "embeddium.jar", "embeddium")
            (source / "config").mkdir(parents=True)
            (source / "config" / "example.toml").write_text("enabled=true", "utf-8")
            (source / "logs").mkdir()
            (source / "logs" / "latest.log").write_text("private", "utf-8")
            output = root / "output"
            result = mod.process_pack(source, output, self.args(output))
            self.assertTrue((output / "client/mods/mekanism.jar").is_file())
            self.assertTrue((output / "client/mods/embeddium.jar").is_file())
            self.assertTrue((output / "server/mods/mekanism.jar").is_file())
            self.assertFalse((output / "server/mods/embeddium.jar").exists())
            self.assertFalse((output / "client/logs/latest.log").exists())
            self.assertEqual(len(result.inventory), 2)
            audit = json.loads((output / "reports/audit.json").read_text("utf-8"))
            self.assertEqual(audit["summary"]["client_only_mods"], 1)

    def test_curseforge_overrides_and_included_mods_are_merged(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            root = pathlib.Path(tmp)
            source = root / "curse"
            source.mkdir()
            (source / "manifest.json").write_text(json.dumps({
                "manifestType": "minecraftModpack",
                "name": "Example",
                "version": "1.0",
                "minecraft": {"version": "1.20.1", "modLoaders": [{"id": "forge-47.4.10", "primary": True}]},
                "overrides": "overrides",
                "files": []
            }), "utf-8")
            (source / "overrides/config").mkdir(parents=True)
            (source / "overrides/config/example.toml").write_text("ok=true", "utf-8")
            make_forge_jar(source / "mods/example.jar", "example")
            output = root / "output"
            result = mod.process_pack(source, output, self.args(output))
            self.assertEqual(result.detection.format, "curseforge")
            self.assertTrue((output / "client/config/example.toml").is_file())
            self.assertTrue((output / "client/mods/example.jar").is_file())

    def test_zip_slip_is_rejected(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            root = pathlib.Path(tmp)
            archive = root / "bad.zip"
            with zipfile.ZipFile(archive, "w") as zf:
                zf.writestr("../escape.txt", "bad")
            with self.assertRaises(ValueError):
                mod.safe_extract_zip(archive, root / "out", 100, 1024 * 1024)

    def test_duplicate_mod_id_is_reported(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            root = pathlib.Path(tmp)
            source = root / "source"
            make_forge_jar(source / "mods" / "a.jar", "sameid", "1")
            make_forge_jar(source / "mods" / "b.jar", "sameid", "2")
            output = root / "output"
            result = mod.process_pack(source, output, self.args(output))
            self.assertIn("sameid", result.duplicates["mod_ids"])


if __name__ == "__main__":
    unittest.main()
