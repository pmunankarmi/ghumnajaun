#!/usr/bin/env bash
# Compatibility entry point: use the same guarded publisher for every release.
set -euo pipefail
exec bash "$(dirname "${BASH_SOURCE[0]}")/publish-theme.sh"
