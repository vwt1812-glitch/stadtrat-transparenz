"""C3.1/2.0 WordPress visitor smoke test with real LAN fixture."""
import os, shutil
from pathlib import Path
from urllib.parse import urlsplit, urlunsplit, parse_qsl, urlencode
from playwright.sync_api import sync_playwright
base=os.environ['STP_TEST_URL'].rstrip('/')+'/'
output=Path(os.environ.get('STP_BROWSER_ARTIFACTS','/tmp/stp-browser-200'))
output.mkdir(parents=True,exist_ok=True)
with sync_playwright() as pw:
    chrome=shutil.which('google-chrome') or shutil.which('google-chrome-stable')
    browser=pw.chromium.launch(executable_path=chrome,args=['--no-sandbox','--disable-dev-shm-usage'])
    for width,height in [(1440,1000),(1275,703),(1024,800),(390,844),(320,720)]:
        page=browser.new_page(viewport={'width':width,'height':height})
        requests=[]
        page.on('request',lambda r: requests.append(r.url))
        def go(url):
            response=page.goto(url,wait_until='networkidle')
            assert response and response.ok, url
            assert page.locator('body.stp-v200').count()==1, url
            assert page.locator('main h1').count()==1, url
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Overflow {width}: {url}'
            return response
        go(base)
        urls={label:page.locator('#stp-primary-nav').get_by_role('link',name=label,exact=True,include_hidden=True).get_attribute('href') for label in ('Stadtratsarbeit','Vorhaben','Transparenz','Termine','Aktuelles','Über mich','Kontakt')}
        def with_query(url, **args):
            parts=urlsplit(url)
            return urlunsplit(parts._replace(query=urlencode(dict(parse_qsl(parts.query))|args)))
        assert page.locator('.c31-hero h1').count()==1
        assert page.locator('.c31-portrait img').evaluate('img => img.complete && img.naturalWidth >= 720')
        assert page.locator('.c31-dossier-grid .c31-dossier-card').count()==3
        assert page.locator('.c31-home-news').count()==1
        assert not page.locator('.stp-ueberblick').count()
        if width<=1080:
            assert not page.locator('#stp-primary-nav').is_visible()
            page.locator('.stp-nav-toggle').click()
            assert page.locator('#stp-primary-nav').is_visible()
            page.locator('.stp-nav-toggle').click()
        else:
            assert page.locator('#stp-primary-nav').is_visible()
        if width in (1440,390): page.screenshot(path=str(output/f'home-{width}.png'),full_page=True)
        for label in ('Impressum','Datenschutz','Stellen'):
            go(base)
            href=page.locator('footer').get_by_role('link',name=label,exact=True).get_attribute('href')
            response=go(href)
            assert 'noindex' in response.headers.get('x-robots-tag','')
            assert 'Nur lokale Vorschau' in page.locator('main').inner_text()
        go(urls['Stadtratsarbeit'])
        assert page.locator('.c31-motion-list article').count()==6
        page.locator('input[name=stp_suche]').fill('Flughafen')
        page.locator('.c31-archive-filter button[type=submit]').click()
        page.wait_for_load_state('networkidle')
        assert page.locator('.c31-motion-list article').count()==1
        go(urls['Vorhaben'])
        assert page.locator('.c31-dossier-overview .c31-dossier-card').count()==4
        detail=page.locator('.c31-dossier-card h2 a').first.get_attribute('href')
        go(detail)
        assert page.locator('.c31-chronik li').count()>0
        go(with_query(urls['Stadtratsarbeit'],stp_view='ausschuesse'))
        assert 'Lukas Küffner · PIRATEN & Humanisten e.V.' in page.locator('.c31-ag-members').inner_text()
        assert page.locator('.c31-committee-grid article').count()==6
        if width in (1440,390): page.screenshot(path=str(output/f'ausschuesse-{width}.png'),full_page=True)
        go(urls['Transparenz'])
        assert '5.432,10' in page.locator('main').inner_text()
        assert 'Aufwandsentschädigung' in page.locator('main').inner_text()
        if width in (1440,390): page.screenshot(path=str(output/f'transparenz-{width}.png'),full_page=True)
        go(urls['Termine'])
        assert 'Interner Termin' not in page.locator('main').inner_text()
        external=[r for r in requests if urlsplit(r).scheme in ('http','https') and urlsplit(r).netloc!=urlsplit(base).netloc]
        assert not external, external
        page.close()
        print(f'C3.1 / WordPress 2.0 geprüft: {width}px',flush=True)
    browser.close()
