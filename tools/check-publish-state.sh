#!/usr/bin/env bash
# Read-only preflight. The caller must fetch main before invoking this guard.
set -euo pipefail
gj_published_ref=${1:-refs/remotes/origin/main}
gj_published_sha=$(git rev-parse --verify --end-of-options "${gj_published_ref}^{commit}" 2>/dev/null) || {
 echo 'Cannot verify published main. Fetch origin/main before publishing.' >&2
 exit 1
}
if ! git merge-base --is-ancestor "$gj_published_sha" HEAD; then
 echo 'Refusing to publish: this checkout is stale or diverged from published main. Preserve the working tree and reconcile the complete current theme first.' >&2
 exit 1
fi
gj_release_paths=(AGENTS.md wordpress/ghumnajaun .github/workflows/theme-release.yml tools/build-design-runtime.cjs tools/build-translations.py tools/data/ne-translations.json tools/data/ne-editorial-paragraphs.json tools/tests tools/publish-theme.sh tools/publish-update-fix.sh tools/check-publish-state.sh)
if ! git diff --quiet -- "${gj_release_paths[@]}"; then
 echo 'Refusing to publish: release source has uncommitted changes. Review and commit them first; no files were staged or changed by this guard.' >&2
 exit 1
fi
if ! git diff --cached --quiet; then
 echo 'Refusing to publish: staged changes have not been committed.' >&2
 exit 1
fi
gj_untracked=$(git ls-files --others --exclude-standard -- "${gj_release_paths[@]}")
if [ -n "$gj_untracked" ]; then
 echo 'Refusing to publish: untracked release files would be omitted. Review and commit the intended files first.' >&2
 exit 1
fi
echo 'Publish preflight passed: current main is preserved and release source is committed.'
