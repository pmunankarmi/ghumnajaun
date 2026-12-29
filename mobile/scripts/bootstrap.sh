#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if ! command -v flutter >/dev/null 2>&1; then
  echo 'Flutter SDK is required. Install Flutter and add flutter/bin to PATH.' >&2
  exit 1
fi
# Generate only missing native runners, never replace Dart source or existing runners.
if [[ ! -d android || ! -d ios || ! -d web ]]; then
  temp="$(mktemp -d)"
  trap 'rm -rf "$temp"' EXIT
  flutter create --no-pub --platforms=android,ios,web --org com.ghumnajaun \
    --project-name app "$temp/app"
  python3 - "$temp/app" <<'PY'
from pathlib import Path
import shutil
import sys
root = Path(sys.argv[1])
manifest = root / 'android/app/src/main/AndroidManifest.xml'
text = manifest.read_text()
text = text.replace('<application', '<uses-permission android:name="android.permission.INTERNET" />\n    <application', 1)
text = text.replace('android:label="app"', 'android:label="Ghumna Jaun"')
manifest.write_text(text)
plist = root / 'ios/Runner/Info.plist'
text = plist.read_text().replace('<string>App</string>', '<string>Ghumna Jaun</string>').replace('<string>app</string>', '<string>Ghumna Jaun</string>')
plist.write_text(text)
if not Path('.metadata').exists() and (root / '.metadata').is_file():
    shutil.copy2(root / '.metadata', Path('.metadata'))
web_index = root / 'web/index.html'
web_index.write_text(web_index.read_text().replace('<title>app</title>', '<title>Ghumna Jaun</title>').replace('content="app"', 'content="Ghumna Jaun"'))
import json
web_manifest = root / 'web/manifest.json'
manifest_data = json.loads(web_manifest.read_text())
manifest_data.update({'name':'Ghumna Jaun','short_name':'Ghumna Jaun','description':'Discover Nepal with Ghumna Jaun.','background_color':'#f8f4e9','theme_color':'#214638'})
web_manifest.write_text(json.dumps(manifest_data, indent=4) + '\n')
for name in ('android', 'ios', 'web'):
    if not Path(name).exists():
        shutil.copytree(root / name, Path(name), symlinks=True,
                        ignore=shutil.ignore_patterns('local.properties', '*.iml'))
PY
fi
flutter pub get
# Keep the SDK's migration notices visible without treating informational
# deprecations as build failures. Errors and warnings remain fatal.
flutter analyze --no-fatal-infos lib test
flutter test
