# Reelflux-N

NativePHP Mobile app for [Reelflux](https://reelflux.nanika.moe), targeting Android and iOS with signed self-hosted OTA updates.

## Screenshots

| Home | Series | Player |
| --- | --- | --- |
| <img src="docs/screenshots/home.jpg" width="260" alt="Home screen with Continue Watching, a featured drama and genres"> | <img src="docs/screenshots/series.jpg" width="260" alt="Series screen with the description and the episode grid"> | <img src="docs/screenshots/player.jpg" width="260" alt="Vertical video player with its controls"> |

| Search | Archive | Account |
| --- | --- | --- |
| <img src="docs/screenshots/search.jpg" width="260" alt="Search screen with genres and recently watched dramas"> | <img src="docs/screenshots/archive.jpg" width="260" alt="Archive screen that asks for a Google sign-in"> | <img src="docs/screenshots/account.jpg" width="260" alt="Account screen with the playback settings"> |

## Requirements

- PHP 8.6 (matches `nativephp.lock`) with `gd`, `zip`, `sodium`, `openssl`, and `sqlite3`
- Composer 2
- macOS with Xcode for local iOS builds
- JDK 21 and the Android SDK (`ANDROID_HOME`) for local Android builds

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
```

Run tests and code formatting:

```bash
vendor/bin/pint --format agent
vendor/bin/pest
```

## App Assets

- `public/icon.png` — 1024×1024 opaque RGB PNG (no alpha channel) used for iOS AppIcon and Android adaptive launcher icons.
- `public/splash.png` and `public/splash-dark.png` — 1280×1920 splash screens for iOS `LaunchImage` and Android density drawables.

## Builds and Releases

`.github/workflows/build.yml` runs on GitHub-hosted machines:

| Event | Result |
| --- | --- |
| Push to a branch, or a pull request from a fork | Format check, tests, `Reelflux.apk` as an artifact of the run, and a start test of the APK on an Android emulator |
| Push to `main` | The same, and the APK replaces the one in the [`latest-build`](../../releases/tag/latest-build) pre-release |
| Push of a `v*` tag (for example `v1.1.0`) | The same, and a GitHub Release with the APK and an unsigned IPA |

- A push that changes only documentation does not start a build. A new push stops the build of an older push to the same branch.
- The version name comes from the newest `v*` tag. The build number is the run number of the workflow.
- The app ID is `moe.nanika.reelflux.nativephp`. Set `NATIVEPHP_APP_ID` to use a different one.
- The app opens `reelflux-n://` links. The website accepts only links that it knows for the sign-in, so do not change it.
- The IPA has no signature. Sign it with your own Apple certificate before you install it.

Build on your own computer after `composer install`:

```bash
scripts/build-android.sh   # dist/Reelflux.apk
scripts/build-ipa.sh       # dist/Reelflux-unsigned.ipa (macOS)
```

Without a release key, the APK gets a temporary key. Remove the installed app before you install the next such build.

## OTA Updates

Signed OTA bundles are hosted directly on Cloudflare R2 at `https://ota.nanika.moe` (bucket `reelflux-ota`).

- Trusted ECDSA P-256 public keys live in `.ota/public-keys.json` (tracked in Git) and are embedded into native builds alongside the compiled shell fingerprint by `nativephp:ota:sync-keys`. Private keys (`.ota/*.pem`) remain gitignored.
- Run the **Update** workflow (`.github/workflows/update.yml`) manually to publish. It verifies that the native shell fingerprint still matches the latest `v*` tag, runs Pest, and publishes a signed OTA bundle via `php artisan ota:publish`.
- If native plugins or compiled shell settings changed, the workflow stops. Tag a new `v*` release instead.

## GitHub Actions Secrets

| Secret | Used By | Purpose |
| --- | --- | --- |
| `ANDROID_KEYSTORE_BASE64` | `build.yml` | Base64-encoded release keystore (`reelflux` alias). Required for a `v*` tag |
| `ANDROID_KEYSTORE_PASSWORD` | `build.yml` | Password for the Android release keystore |
| `OTA_SIGNING_PRIVATE_KEY_BASE64` | `update.yml` | Base64-encoded ECDSA P-256 private PEM key for OTA signing |
| `CLOUDFLARE_API_TOKEN` | `update.yml` | R2 upload via `cf` CLI (optional if S3 keys are set) |
| `OTA_S3_ENDPOINT` / `OTA_S3_ACCESS_KEY_ID` / `OTA_S3_SECRET_ACCESS_KEY` | `update.yml` | Direct S3-compatible R2 upload (optional alternative to `CLOUDFLARE_API_TOKEN`) |

## License

[MIT](LICENSE). The license does not cover the drama artwork in `docs/screenshots`, which belongs to its owners.
