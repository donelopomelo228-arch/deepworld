from __future__ import annotations

import json
import pathlib
import subprocess
import sys
import tempfile
import unittest
import zipfile

ROOT = pathlib.Path(__file__).resolve().parents[1]
EXTRACT = ROOT / "tools" / "extract_launch_profile.py"
BUILD = ROOT / "tools" / "build_release.py"


def make_jar(path: pathlib.Path, name: str = "dummy.txt") -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(path, "w") as zf:
        zf.writestr(name, "content")


class ReleaseToolTests(unittest.TestCase):
    def test_extract_and_build_release(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            base = pathlib.Path(tmp)
            instance = base / "instance"
            lib_rel = pathlib.PurePosixPath("com/example/library/1.0/library-1.0.jar")
            make_jar(instance / "libraries" / lib_rel)
            make_jar(instance / "versions/1.20.1/1.20.1.jar")
            (instance / "assets/indexes").mkdir(parents=True, exist_ok=True)
            (instance / "assets/indexes/5.json").write_text(json.dumps({"objects": {}}), "utf-8")
            (instance / "versions/1.20.1").mkdir(parents=True, exist_ok=True)
            (instance / "versions/1.20.1/1.20.1.json").write_text(json.dumps({
                "id": "1.20.1",
                "mainClass": "net.minecraft.client.main.Main",
                "javaVersion": {"majorVersion": 17},
                "assetIndex": {"id": "5"},
                "libraries": [{"name": "com.example:library:1.0", "downloads": {"artifact": {"path": str(lib_rel)}}}],
                "arguments": {
                    "jvm": ["-Dexample=true", "-cp", "${classpath}"],
                    "game": ["--username", "${auth_player_name}", "--accessToken", "${auth_access_token}", "--assetIndex", "${assets_index_name}"]
                }
            }), "utf-8")
            (instance / "versions/forge").mkdir(parents=True)
            (instance / "versions/forge/forge.json").write_text(json.dumps({
                "id": "forge", "inheritsFrom": "1.20.1",
                "mainClass": "cpw.mods.bootstraplauncher.BootstrapLauncher",
                "arguments": {"game": ["--launchTarget", "forgeclient"]},
                "libraries": []
            }), "utf-8")
            profile = base / "launch.json"
            runtime = base / "runtime"
            command = [sys.executable, str(EXTRACT), str(instance), "--version-id", "forge", "--output", str(profile), "--copy-runtime-to", str(runtime)]
            completed = subprocess.run(command, capture_output=True, text=True)
            self.assertEqual(completed.returncode, 0, completed.stderr)
            launch = json.loads(profile.read_text("utf-8"))
            self.assertEqual(launch["main_class"], "cpw.mods.bootstraplauncher.BootstrapLauncher")
            self.assertIn("${username}", launch["game_args"])
            self.assertIn("${access_token}", launch["game_args"])
            self.assertNotIn("${session_token}", launch["game_args"])
            self.assertIn("libraries/com/example/library/1.0/library-1.0.jar", launch["classpath"])

            imported = base / "imported"
            client = imported / "client"
            (client / "mods").mkdir(parents=True)
            make_jar(client / "mods/example.jar")
            import_profile = imported / "import-profile.json"
            import_profile.write_text(json.dumps({
                "pack": {"slug": "deepworld-industrial", "name": "DeepWorld Industrial", "version": "0.1.0-alpha", "minecraft": "1.20.1", "loader": "forge", "loader_version": "47.4.10"}
            }), "utf-8")
            release = base / "release"
            command = [
                sys.executable, str(BUILD), "--client", str(client), "--runtime", str(runtime),
                "--import-profile", str(import_profile), "--launch-profile", str(profile),
                "--base-url", "https://cdn.deepworld.site/modpacks/industrial/0.1.0-alpha",
                "--output", str(release), "--strict"
            ]
            completed = subprocess.run(command, capture_output=True, text=True)
            self.assertEqual(completed.returncode, 0, completed.stderr)
            manifest = json.loads((release / "manifest.json").read_text("utf-8"))
            self.assertEqual(manifest["schema"], 2)
            self.assertGreaterEqual(manifest["total_files"], 3)
            self.assertTrue(all(item["url"].startswith("https://") for item in manifest["files"]))


if __name__ == "__main__":
    unittest.main()
