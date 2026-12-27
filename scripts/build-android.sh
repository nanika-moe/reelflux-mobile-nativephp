#!/usr/bin/env bash
# Builds and signs dist/Reelflux.apk. Needs PHP, Composer packages, a JDK and the Android SDK.
# Without ANDROID_KEYSTORE_BASE64 it signs with a temporary key, so the APK cannot update another build.
set -euo pipefail

export ANDROID_HOME="${ANDROID_HOME:-${ANDROID_SDK_ROOT:-}}"
if [ ! -d "$ANDROID_HOME" ]; then
  echo "ERROR: Set ANDROID_HOME to the Android SDK folder." >&2
  exit 1
fi

if [ -n "${ANDROID_KEYSTORE_BASE64:-}" ] && [ -z "${ANDROID_KEYSTORE_PASSWORD:-}" ]; then
  echo "ERROR: ANDROID_KEYSTORE_PASSWORD is required with ANDROID_KEYSTORE_BASE64." >&2
  exit 1
fi

source "$(dirname "$0")/native-env.sh"
set_env NATIVEPHP_ANDROID_SDK_LOCATION "$ANDROID_HOME"

APK_PATH="$ROOT_DIR/dist/Reelflux.apk"
KEYSTORE="$BUILD_DIR/release.jks"
KEY_ALIAS="${ANDROID_KEY_ALIAS:-reelflux}"

umask 077
if [ -n "${ANDROID_KEYSTORE_BASE64:-}" ]; then
  printf '%s' "$ANDROID_KEYSTORE_BASE64" | base64 -d > "$KEYSTORE"
else
  echo "WARNING: No release key. The APK gets a temporary key." >&2
  ANDROID_KEYSTORE_PASSWORD="temporary"
  keytool -genkeypair -keystore "$KEYSTORE" -storepass "$ANDROID_KEYSTORE_PASSWORD" \
    -alias "$KEY_ALIAS" -keyalg RSA -keysize 2048 -validity 365 -dname "CN=Reelflux temporary"
fi
printf '%s' "$ANDROID_KEYSTORE_PASSWORD" > "$BUILD_DIR/keystore.pass"
umask 022

if [ "${FORCE_NATIVE_INSTALL:-0}" = "1" ] || [ ! -f nativephp/android/gradlew ]; then
  php artisan native:install android --no-interaction
fi
php scripts/prepare-native.php --platform=android

OTA_KT="nativephp/android/app/src/nativephp/kotlin/com/nativephp/plugins/mobile_ota/OtaFunctions.kt"
if ! grep -Eq 'COMPILED_SHELL_FINGERPRINT = "[a-f0-9]{64}"' "$OTA_KT"; then
  echo "ERROR: COMPILED_SHELL_FINGERPRINT was not stamped into $OTA_KT" >&2
  exit 1
fi

printf 'sdk.dir=%s\n' "$ANDROID_HOME" > nativephp/android/local.properties
chmod +x nativephp/android/gradlew
(cd nativephp/android && ./gradlew :app:assembleRelease --no-daemon --console=plain)

UNSIGNED_APK="nativephp/android/app/build/outputs/apk/release/app-release-unsigned.apk"
if [ ! -f "$UNSIGNED_APK" ]; then
  echo "ERROR: Gradle did not make $UNSIGNED_APK" >&2
  exit 1
fi

BUILD_TOOLS="$(ls -d "$ANDROID_HOME"/build-tools/* | sort -V | tail -n 1)"
mkdir -p "$ROOT_DIR/dist"
rm -f "$APK_PATH"
"$BUILD_TOOLS/zipalign" -P 16 -f 4 "$UNSIGNED_APK" "$BUILD_DIR/aligned.apk"
"$BUILD_TOOLS/apksigner" sign \
  --v4-signing-enabled false \
  --ks "$KEYSTORE" \
  --ks-key-alias "$KEY_ALIAS" \
  --ks-pass "file:$BUILD_DIR/keystore.pass" \
  --out "$APK_PATH" \
  "$BUILD_DIR/aligned.apk"

"$BUILD_TOOLS/apksigner" verify --print-certs "$APK_PATH"
"$BUILD_TOOLS/aapt2" dump badging "$APK_PATH" | head -n 1
ls -lh "$APK_PATH"
