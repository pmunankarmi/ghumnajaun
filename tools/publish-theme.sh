#!/usr/bin/env bash
# Publish reviewed commits only. Never stage broad directories or overwrite files.
set -euo pipefail
gj_project_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
cd "$gj_project_root"
git fetch --no-tags origin main
bash tools/check-publish-state.sh FETCH_HEAD
node tools/build-design-runtime.cjs
find wordpress/ghumnajaun -name '*.php' -print0 | xargs -0 -n1 php -l
php tools/tests/destination-sections.php
php tools/tests/listing-pagination.php
php tools/tests/travel-tags.php
php tools/tests/transport-editors.php
php tools/tests/hero-slides.php
php tools/tests/view-count-api.php
php tools/tests/view-count-api.php error
php tools/tests/view-count-api.php malformed
php tools/tests/view-count-api.php empty
php tools/tests/view-count-api.php cache
php tools/tests/view-count-api.php background
php tools/tests/faq-updates.php
php tools/tests/blog-views.php
php tools/tests/polylang-slug.php
php tools/tests/facebook-sharing.php
php tools/tests/destination-feedback.php
php tools/tests/business-listings.php
php tools/tests/content-share.php
php tools/tests/runtime-data.php
node --check wordpress/ghumnajaun/assets/theme.js
node --check wordpress/ghumnajaun/assets/blog-views.js
node --check wordpress/ghumnajaun/assets/destination-feedback.js
node --check wordpress/ghumnajaun/assets/content-share.js
node tools/tests/blog-views.cjs
node tools/tests/view-count-cache.cjs
node tools/tests/homepage-ranking.cjs
node tools/tests/destination-visits.cjs
node tools/tests/hero-captions.cjs
node tools/tests/theme-contract.cjs
node tools/tests/listing-scroll.cjs
node tools/tests/content-share.cjs
node tools/tests/destination-feedback.cjs
node tools/tests/publish-state.cjs
# Reject generated files that differ from the reviewed commit.
bash tools/check-publish-state.sh FETCH_HEAD
git push origin HEAD:main
