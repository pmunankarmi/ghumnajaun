#!/usr/bin/env python3
"""Validate local fixture contract without Flutter or a live website."""
from pathlib import Path
from urllib.parse import urlparse
import hashlib
import json

root = Path(__file__).resolve().parents[1]
data = json.loads((root / 'assets/demo/fixtures.json').read_text())
photos = json.loads((root.parent / 'wordpress/ghumnajaun/includes/destination-update/media-manifest.json').read_text())
source_hashes = {p['file']: p['sha256'] for p in photos}
records = {r['id']: r for r in data['destinations']}
assert len(records) == len(data['destinations'])
assert {r['language'] for r in records.values()} == {'en', 'ne'}

def check_photo(url):
    parsed = urlparse(url)
    assert parsed.scheme == 'https' and parsed.hostname == 'local-preview.invalid'
    assert parsed.path.startswith('/media/')
    name = parsed.path.removeprefix('/media/')
    assert name in source_hashes and '/' not in name
    file = root / 'assets/demo' / name
    assert file.is_file()
    assert hashlib.sha256(file.read_bytes()).hexdigest() == source_hashes[name]

for record in records.values():
    assert record['id'] >= 910000 and record['url'] == ''
    check_photo(record['image']['url'])
    assert set(record['translations']) == {'en', 'ne'}
    for lang, linked_id in record['translations'].items():
        linked = records[linked_id]
        assert linked['language'] == lang
        assert linked['translations'] == record['translations']
    assert {'place_city', 'place_type', 'outing'} == set(record['terms'])
    for media_id in record['guide'].get('gallery') or []:
        assert str(media_id) in data['media']

for item in data['media'].values():
    check_photo(item['source_url'])

print(f'PASS: {len(records)} bilingual sample guides, {len(data["media"])} photo references, translation links and original asset hashes.')
