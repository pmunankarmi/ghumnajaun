#!/usr/bin/env python3
"""Serve the compiled local Flutter preview (only on this Mac)."""
import argparse
import errno
from functools import partial
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
import subprocess

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--port', type=int, default=8765)
parser.add_argument('--no-open', action='store_true')
args = parser.parse_args()
build = Path(__file__).resolve().parents[1] / 'build' / 'web'
if not (build / 'index.html').is_file() or not (build / 'main.dart.js').is_file():
    raise SystemExit(
        'No compiled preview found. From the mobile folder run:\n'
        'flutter build web --target lib/main.dart --dart-define=GJ_PREVIEW_FRAME=true --no-web-resources-cdn'
    )

class PreviewHandler(SimpleHTTPRequestHandler):
    def end_headers(self):
        self.send_header('Cache-Control', 'no-store')
        super().end_headers()

handler = partial(PreviewHandler, directory=str(build))
try:
    server = ThreadingHTTPServer(('127.0.0.1', args.port), handler)
except OSError as error:
    hint = (
        'Run this launcher in your regular macOS Terminal.'
        if error.errno in (errno.EPERM, errno.EACCES)
        else 'Close any existing preview or choose another port.'
    )
    raise SystemExit(f'Cannot start the local preview on port {args.port}: {error}. {hint}') from error

with server:
    url = f'http://127.0.0.1:{server.server_port}/'
    print(f'Ghumna Jaun local preview: {url}\nPress Ctrl+C to stop.', flush=True)
    if not args.no_open:
        subprocess.Popen(['open', url])
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print('\nPreview stopped.')
