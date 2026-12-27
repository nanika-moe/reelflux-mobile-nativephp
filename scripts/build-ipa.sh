#!/usr/bin/env bash
# Builds dist/Reelflux-unsigned.ipa. Sign it before you install it on an iPhone.
set -euo pipefail

source "$(dirname "$0")/native-env.sh"

IPA_PATH="$ROOT_DIR/dist/Reelflux-unsigned.ipa"
DERIVED_DATA="${DERIVED_DATA:-$BUILD_DIR/DerivedData}"

if [ "${FORCE_NATIVE_INSTALL:-0}" = "1" ] || [ ! -d "$ROOT_DIR/nativephp/ios/NativePHP.xcodeproj" ]; then
  php artisan native:install ios --no-interaction
fi

php "$ROOT_DIR/scripts/prepare-native.php" --platform=ios

OTA_SWIFT="$ROOT_DIR/nativephp/ios/NativePHP/Bridge/Plugins/Ota/OtaFunctions.swift"
if [ ! -f "$OTA_SWIFT" ] || ! grep -Eq 'compiledShellFingerprint = "[a-f0-9]{64}"' "$OTA_SWIFT"; then
  echo "ERROR: compiledShellFingerprint was not stamped into $OTA_SWIFT" >&2
  exit 1
fi

if [ -d "$ROOT_DIR/nativephp/ios/NativePHP.xcworkspace" ]; then
  XCODE_ARGS=(-workspace "$ROOT_DIR/nativephp/ios/NativePHP.xcworkspace")
else
  XCODE_ARGS=(-project "$ROOT_DIR/nativephp/ios/NativePHP.xcodeproj")
fi

xcodebuild \
  "${XCODE_ARGS[@]}" \
  -scheme NativePHP \
  -sdk iphoneos \
  -configuration Release \
  -destination 'generic/platform=iOS' \
  -derivedDataPath "$DERIVED_DATA" \
  -skipPackagePluginValidation \
  -quiet \
  CODE_SIGNING_ALLOWED=NO \
  CODE_SIGNING_REQUIRED=NO \
  CODE_SIGN_IDENTITY="" \
  build

APP_BUNDLE="$(find "$DERIVED_DATA/Build/Products/Release-iphoneos" -maxdepth 1 -type d -name '*.app' | head -n 1)"
if [ -z "$APP_BUNDLE" ] || [ ! -d "$APP_BUNDLE" ]; then
  echo "ERROR: No .app bundle produced under $DERIVED_DATA/Build/Products/Release-iphoneos" >&2
  exit 1
fi

mkdir -p "$BUILD_DIR/Payload" "$ROOT_DIR/dist"
TARGET_APP="$BUILD_DIR/Payload/$(basename "$APP_BUNDLE")"
ditto "$APP_BUNDLE" "$TARGET_APP"

if [ -f "$TARGET_APP/Info.plist" ]; then
  /usr/libexec/PlistBuddy -c "Set :CFBundleName $APP_NAME" "$TARGET_APP/Info.plist" \
    || /usr/libexec/PlistBuddy -c "Add :CFBundleName string $APP_NAME" "$TARGET_APP/Info.plist"
  /usr/libexec/PlistBuddy -c "Set :ITSAppUsesNonExemptEncryption false" "$TARGET_APP/Info.plist" \
    || /usr/libexec/PlistBuddy -c "Add :ITSAppUsesNonExemptEncryption bool false" "$TARGET_APP/Info.plist"
fi

rm -f "$IPA_PATH"
(cd "$BUILD_DIR" && zip -qry "$IPA_PATH" Payload)
ls -lh "$IPA_PATH"
