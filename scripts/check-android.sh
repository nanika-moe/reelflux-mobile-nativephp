#!/usr/bin/env bash
# Installs dist/Reelflux.apk on the connected Android device or emulator, starts it and checks that
# the home screen appears and that the app opens its sign-in link. Saves a screenshot and the log in dist/.
set -euo pipefail

cd "$(dirname "$0")/.."
APP_ID="${NATIVEPHP_APP_ID:-moe.nanika.reelflux.nativephp}"
SCREEN="$(mktemp)"

save_evidence() {
  adb exec-out screencap -p > dist/android-screen.png || true
  adb logcat -d > dist/android-log.txt || true
}
trap save_evidence EXIT

# A slow emulator can show "Pixel Launcher isn't responding" over the app.
adb shell settings put global hide_error_dialogs 1
adb install -r dist/Reelflux.apk
adb logcat -c
adb shell monkey -p "$APP_ID" -c android.intent.category.LAUNCHER 1 >/dev/null

for attempt in $(seq 1 30); do
  sleep 5
  adb exec-out uiautomator dump /dev/tty > "$SCREEN" 2>/dev/null || true
  if grep -q "Reelflux-N" "$SCREEN"; then
    break
  fi
  if [ "$attempt" -eq 30 ]; then
    echo "ERROR: The home screen did not appear." >&2
    exit 1
  fi
done

adb logcat -d > dist/android-log.txt
if ! adb shell pidof "$APP_ID" >/dev/null || grep -Eq "ANR in $APP_ID|Process: $APP_ID," dist/android-log.txt; then
  echo "ERROR: The app stopped or did not respond after the start." >&2
  exit 1
fi

HANDLER="$(adb shell cmd package resolve-activity --brief -a android.intent.action.VIEW \
  -c android.intent.category.BROWSABLE -d 'reelflux-n://auth/callback')"
if ! grep -q "^$APP_ID/" <<< "$HANDLER"; then
  echo "ERROR: The app does not open reelflux-n:// links: $HANDLER" >&2
  exit 1
fi

echo "The app starts and opens its sign-in link."
