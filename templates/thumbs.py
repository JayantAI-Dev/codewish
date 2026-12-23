#!/usr/bin/env python3
"""Makes templates/<id>/thumb.jpg (the card picture in the order form) from each template's first screen.
Needs the site served locally: python3 thumbs.py http://127.0.0.1:8776"""
import sys, json, os
from playwright.sync_api import sync_playwright
HERE = os.path.dirname(os.path.abspath(__file__)); base = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8776'
cat = json.load(open(os.path.join(HERE, 'catalog.json')))['templates']
with sync_playwright() as p:
    b = p.chromium.launch()
    for t in cat:
        pg = b.new_page(viewport={'width': 390, 'height': 600}, device_scale_factor=1.6)
        pg.goto(f"{base}/templates/{t['id']}/?embed=1"); pg.wait_for_timeout(1200)
        pg.screenshot(path=os.path.join(HERE, t['id'], 'thumb.jpg'), type='jpeg', quality=80); pg.close(); print('thumb', t['id'])
