"""Check real LAN WordPress rendering and navigation on a disposable test stack."""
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
    for width,height in [(1440,1000),(820,1000),(390,844),(320,720)]:
        page=browser.new_page(viewport={'width':width,'height':height},device_scale_factor=1)
        response=page.goto(url,wait_until='networkidle')
        assert response and response.ok
        assert page.locator('body.stp-portal-landing.stp-multipage').count()==1
        assert page.locator('main h1').count()==1
        assert page.locator('.stp-profile img').evaluate('img => img.complete && img.naturalWidth > 0')
        assert page.locator('.stp-latest-item').count()==3
        assert page.locator('.stp-motion').count()==0, 'Full archive should not be on homepage'
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Home overflow {width}'
        nav=page.locator('#stp-primary-nav')
        urls={name:nav.get_by_role('link',name=name,exact=True).get_attribute('href') for name in ['Anträge','Aktuelles','Termine','Transparenz','Über mich']} if width>1060 else {}
        if width in (1440,390):
            page.screenshot(path=str(artifact_dir/f'portal-{width}.png'))
            if width==390: page.screenshot(path=str(artifact_dir/'portal-390-full.png'),full_page=True)
        if width<=1060:
            page.locator('.stp-nav-toggle').click(); assert nav.is_visible()
            urls={name:nav.get_by_role('link',name=name,exact=True).get_attribute('href') for name in ['Anträge','Aktuelles','Termine','Transparenz','Über mich']}
        nav.get_by_role('link',name='Anträge',exact=True).click()
        page.wait_for_load_state('networkidle')
        assert page.url==urls['Anträge'] and page.url!=url
        assert page.locator('body.stp-portal-section-page').count()==1
        assert page.locator('main h1').count()==1
        if width<=1060: assert not page.locator('#stp-primary-nav').is_visible()
        assert page.locator('.stp-motion').count()==6
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Archive overflow {width}'
        page.locator('.stp-motion-search').fill('Flughafen')
        assert page.locator('.stp-motion:visible').count()==1
        page.locator('[data-stp-filter="offen"]').click()
        assert page.locator('.stp-motion:visible').count()==1
        page.locator('.stp-motion-year').select_option('2026')
        assert page.locator('.stp-motion:visible').count()==1
        page.locator('.stp-motion-search').fill('KeineTreffer00000')
        assert page.locator('.stp-filter-empty').is_visible()
        page.locator('.stp-motion-search').fill('')
        assert 0<page.locator('.stp-motion:visible').count()<6
        page.locator('.stp-motion:visible summary').first.click()
        assert page.locator('.stp-motion[open]').count()==1
        if width in (1440,390): page.screenshot(path=str(artifact_dir/f'antraege-{width}.png'))
        page.locator('.stp-motion[open] .stp-record-body a').filter(has_text='Einzelansicht').click()
        assert page.locator('body.stp-portal-detail').count()==1
        assert page.locator('.stp-single-meta .stp-status').count()==1
        assert page.locator('.stp-back-link').get_attribute('href')==urls['Anträge']
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Detail overflow {width}'
        for name in ['Aktuelles','Termine','Transparenz','Über mich']:
            page.goto(urls[name],wait_until='domcontentloaded')
            assert page.locator('body.stp-portal-section-page').count()==1
            assert page.locator('main h1').count()==1
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'{name} overflow {width}'
            if width in (1440,390) and name=='Transparenz': page.screenshot(path=str(artifact_dir/f'transparenz-{width}.png'))
        page.goto(url+'#antraege',wait_until='domcontentloaded')
        page.wait_for_url(urls['Anträge'])
        print(f'Home, archive navigation, search/status/year, detail, all subpages and legacy links: {width}px')
        page.close()
    browser.close()
