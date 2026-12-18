"""Check real LAN WordPress rendering on CI, with desktop and mobile viewports.
Run against the disposable LAN test stack only, no credentials required.
"""
import os
import shutil
from pathlib import Path
from playwright.sync_api import sync_playwright

url = os.environ['STP_TEST_URL'].rstrip('/') + '/'
artifact_dir = Path(os.environ.get('STP_BROWSER_ARTIFACTS', '/tmp/stp-browser'))
artifact_dir.mkdir(parents=True, exist_ok=True)
with sync_playwright() as pw:
    executable = shutil.which('google-chrome') or shutil.which('google-chrome-stable')
    browser = pw.chromium.launch(executable_path=executable, args=['--no-sandbox', '--disable-dev-shm-usage'])
    for width, height in [(1440, 1000), (820, 1000), (390, 844), (320, 720)]:
        page = browser.new_page(viewport={'width': width, 'height': height}, device_scale_factor=1)
        response = page.goto(url, wait_until='networkidle')
        assert response and response.ok, 'Portal HTTP failed'
        assert page.locator('body.stp-portal-landing').count() == 1
        assert page.locator('main h1').count() == 1
        assert page.locator('.stp-profile img').evaluate('img => img.complete && img.naturalWidth > 0')
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Horizontal overflow: {width}'
        if width in (1440, 390):
            page.screenshot(path=str(artifact_dir / f'portal-{width}.png'))
        if width <= 800:
            page.locator('.stp-nav-toggle').click()
            assert page.locator('#stp-primary-nav').is_visible()
        page.locator('#stp-primary-nav a[href$="#antraege"]').click()
        if width <= 800:
            assert not page.locator('#stp-primary-nav').is_visible()
        assert page.locator('.stp-motion').count() == 6
        page.locator('[data-stp-filter="offen"]').click()
        assert 0 < page.locator('.stp-motion:visible').count() < 6
        page.locator('.stp-motion:visible summary').first.click()
        assert page.locator('.stp-motion[open]').count() == 1
        if width in (1440, 390):
            page.screenshot(path=str(artifact_dir / f'antraege-{width}.png'))
        page.locator('.stp-motion[open] .stp-record-body a').filter(has_text='Einzelansicht').click()
        assert page.locator('body.stp-portal-detail').count() == 1
        assert page.locator('.stp-single-meta .stp-status').count() == 1
        assert page.locator('.stp-back-link').get_attribute('href').endswith('#antraege')
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Horizontal detail overflow: {width}'
        if width in (1440, 390):
            page.screenshot(path=str(artifact_dir / f'einzelansicht-{width}.png'))
        page.close()
        print(f'Portal, mobile navigation, filter, detail view and viewport width passed: {width}px')
    browser.close()
