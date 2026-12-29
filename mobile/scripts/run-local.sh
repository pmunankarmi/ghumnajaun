#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if ! command -v flutter >/dev/null 2>&1; then
  echo 'Flutter is not installed or is not on PATH. Install it before running the local app.' >&2
  exit 1
fi
if [[ ! -d web || ! -d android || ! -d ios || ! -f .dart_tool/package_config.json ]]; then
  ./scripts/bootstrap.sh
fi
# Run the real Flutter UI in a local Chrome window, using bundled fixture data.
# No Android or iOS emulator is necessary for this first browser preview.
flutter run -d chrome --target lib/main_local.dart "$@"
