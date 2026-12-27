# Reelflux Mobile

NativePHP Mobile app for [Reelflux](https://reelflux.nanika.moe), targeting Android and iOS with signed self-hosted OTA updates.

> This is the old version (1.0.0), kept for reference. The current app is [reelflux-mobile](https://github.com/nanika-moe/reelflux-mobile), built with Expo.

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
- Instabox CLI (`reelflux-android-sdk` snapshot) or local Android SDK/NDK for Android builds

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

## Releases (Native Builds)

Push a `v*` tag (for example `v1.0.0`) or run the **Release** workflow manually:

- **Android** (`scripts/instabox-build-android.sh`): boots an ephemeral Instabox sandbox from the `reelflux-android-sdk` snapshot, prepares NativePHP Android, builds `:app:assembleRelease`, signs with `apksigner` (`CN=Reelflux`), and saves `dist/Reelflux.apk`.
- **iOS** (`scripts/build-ipa.sh`): runs on `xcode-27`, prepares NativePHP iOS, builds an unsigned Release `.app`, and packages `dist/Reelflux-unsigned.ipa` for signing via https://ipa.kapadiya.net.
- Tagged runs publish both artifacts to a GitHub Release.

## OTA Updates

Signed OTA bundles are hosted directly on Cloudflare R2 at `https://ota.nanika.moe` (bucket `reelflux-ota`).

- Trusted ECDSA P-256 public keys live in `.ota/public-keys.json` (tracked in Git) and are embedded into native builds alongside the compiled shell fingerprint by `nativephp:ota:sync-keys`. Private keys (`.ota/*.pem`) remain gitignored.
- Pushes to `main` trigger `.github/workflows/update.yml`, which verifies that the native shell fingerprint still matches the latest `v*` tag, runs Pest, and publishes a signed OTA bundle via `php artisan ota:publish`.
- If native plugins or compiled shell settings change, the workflow skips OTA publishing—tag a new `v*` release instead.

## GitHub Actions Secrets

| Secret | Used By | Purpose |
| --- | --- | --- |
| `INSTABOX_API_KEY` | `release.yml` | Create ephemeral `reelflux-android-sdk` build sandboxes |
| `ANDROID_KEYSTORE_BASE64` | `release.yml` | Base64-encoded release JKS keystore (`reelflux` alias) |
| `ANDROID_KEYSTORE_PASSWORD` | `release.yml` | Password for the Android release keystore |
| `OTA_SIGNING_PRIVATE_KEY_BASE64` | `update.yml` | Base64-encoded ECDSA P-256 private PEM key for OTA signing |
| `CLOUDFLARE_API_TOKEN` | `update.yml` | R2 upload via `cf` CLI (optional if S3 keys are set) |
| `OTA_S3_ENDPOINT` / `OTA_S3_ACCESS_KEY_ID` / `OTA_S3_SECRET_ACCESS_KEY` | `update.yml` | Direct S3-compatible R2 upload (optional alternative to `CLOUDFLARE_API_TOKEN`) |

## License

[MIT](LICENSE). The license does not cover the drama artwork in `docs/screenshots`, which belongs to its owners.
