# Deploying DeepWorld 1.8.0-dev

## 1. Publish the repository update

Apply the update package to the local `deepworld` Git working directory and
push it. Wait until the GitHub `Quality checks` workflow finishes.

## 2. Deploy the website

Upload the changed `website/public_html` files to Timeweb. Do not overwrite
`website/public_html/config/local.php` on the server.

Open:

```text
https://deepworld.site/pages/admin_database.php
```

Run **Check and update**. The Launcher API health endpoint must then return
`ready: true`:

```text
https://deepworld.site/api/launcher/v1/health.php
```

## 3. Build DeepWorld Core

The normal quality workflow compiles the Forge project. To publish a JAR, create
and push a tag:

```bash
git tag core-v0.3.0-alpha
git push origin core-v0.3.0-alpha
```

The `Build DeepWorld Core` workflow attaches the JAR to a GitHub release.
Install exactly the same JAR in the client modpack and dedicated server.

## 4. Configure the server

Copy values from `server/deepworld.env.example`. Keep authentication disabled
for the first Bridge test:

```text
DEEPWORLD_REQUIRE_LAUNCHER_AUTH=false
```

Start the server and run:

```text
/deepworld status
```

Confirm that the Bridge reports successful cycles.

## 5. Publish a new modpack alpha

Include DeepWorld Core 0.3.0-alpha in both client and server. Build a new
immutable launcher manifest and publish it through `/pages/admin_launcher.php`.
Do not replace files inside an already published version directory.

## 6. Build Launcher 1.1.0

Create and push:

```bash
git tag launcher-v1.1.0
git push origin launcher-v1.1.0
```

The launcher workflow builds Windows, Linux and macOS bundles.

## 7. Enable authentication

After a launcher-started client connects successfully, set:

```text
DEEPWORLD_REQUIRE_LAUNCHER_AUTH=true
```

Restart the Forge server. Test all three cases:

1. normal launcher start succeeds;
2. reconnect from the same running client succeeds;
3. a manually started client without a launcher session is rejected.
