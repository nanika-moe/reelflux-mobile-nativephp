# shellcheck shell=bash
# Sourced by build-android.sh and build-ipa.sh. Writes the production .env for a native build
# and puts the original .env back when the build ends.

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$(mktemp -d)"

restore_env() {
  if [ -f "$BUILD_DIR/.env.orig" ]; then
    mv "$BUILD_DIR/.env.orig" "$ROOT_DIR/.env"
  else
    rm -f "$ROOT_DIR/.env"
  fi
  rm -rf "$BUILD_DIR"
}

if [ -f "$ROOT_DIR/.env" ]; then
  cp "$ROOT_DIR/.env" "$BUILD_DIR/.env.orig"
fi
trap restore_env EXIT

cd "$ROOT_DIR"
cp .env.example .env

# Exports the value too, because a variable in the shell of the caller wins over .env.
set_env() {
  local key="$1"
  local value="$2"
  php -r '
    [, $path, $key, $value] = $argv;
    $content = file_get_contents($path);
    $line = $key . "=" . $value;
    $pattern = "/^" . preg_quote($key, "/") . "=.*$/m";
    $content = preg_match($pattern, $content)
      ? preg_replace_callback($pattern, fn () => $line, $content, 1)
      : rtrim($content) . "\n" . $line . "\n";
    file_put_contents($path, $content);
  ' "$ROOT_DIR/.env" "$key" "$value"
  export "$key=${value//\"/}"
}

set_env APP_NAME '"Reelflux-N"'
set_env APP_ENV production
set_env APP_DEBUG false
set_env NATIVEPHP_APP_ID "${NATIVEPHP_APP_ID:-moe.nanika.reelflux.nativephp}"
set_env NATIVEPHP_APP_VERSION "\"${NATIVEPHP_APP_VERSION:-1.0.0}\""
set_env NATIVEPHP_APP_VERSION_CODE "\"${NATIVEPHP_APP_VERSION_CODE:-1}\""
set_env NATIVEPHP_DEEPLINK_SCHEME reelflux-n
set_env NATIVEPHP_APPEARANCE dark
set_env REELFLUX_WEB_URL https://reelflux.nanika.moe
set_env REELFLUX_API_URL https://mobile-api.nanika.moe
set_env REELFLUX_DISCORD_URL https://discord.gg/R5xtRUZyK7
set_env NATIVEPHP_OTA_ENDPOINT "${NATIVEPHP_OTA_ENDPOINT:-https://ota.nanika.moe}"
set_env NATIVEPHP_OTA_PROJECT reelflux-mobile
set_env NATIVEPHP_OTA_ARC production
set_env NATIVEPHP_OTA_MODE manual
set_env NATIVEPHP_OTA_SHELL_BUILT_AT "${NATIVEPHP_OTA_SHELL_BUILT_AT:-$(date -u +%Y-%m-%dT%H:%M:%SZ)}"
set_env NATIVEPHP_OTA_SHELL_COMMIT "${NATIVEPHP_OTA_SHELL_COMMIT:-$(git rev-parse HEAD 2>/dev/null || true)}"

EXISTING_APP_KEY="$(grep -E '^APP_KEY=.' "$BUILD_DIR/.env.orig" 2>/dev/null | head -n 1 | cut -d= -f2- || true)"
if [ -n "$EXISTING_APP_KEY" ]; then
  set_env APP_KEY "$EXISTING_APP_KEY"
else
  php artisan key:generate --force --no-interaction
fi

php artisan config:clear --no-interaction
