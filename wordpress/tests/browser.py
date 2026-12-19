"""Check real LAN WordPress rendering and navigation on a disposable test stack."""
import os
import shutil
from pathlib import Path
from urllib.parse import urlsplit
from playwright.sync_api import sync_playwright

url = os.environ['STP_TEST_URL'].rstrip('/') + '/'
artifact_dir = Path(os.environ.get('STP_BROWSER_ARTIFACTS', '/tmp/stp-browser'))
artifact_dir.mkdir(parents=True, exist_ok=True)
with sync_playwright() as pw:
    executable = shutil.which('google-chrome') or shutil.which('google-chrome-stable')
    browser = pw.chromium.launch(executable_path=executable, args=['--no-sandbox', '--disable-dev-shm-usage'])
    for width,height in [(1440,1000),(1275,703),(1100,900),(820,1000),(390,844),(320,720)]:
        print(f'Prüfe {width} × {height}', flush=True)
        page=browser.new_page(viewport={'width':width,'height':height},device_scale_factor=1)
        requests=[]
        page.on('request',lambda request: requests.append(request.url))
        response=page.goto(url,wait_until='networkidle')
        assert response and response.ok
        assert page.locator('body.stp-portal-landing.stp-multipage').count()==1
        assert page.locator('main h1').count()==1
        assert page.title()=='Lukas Küffner – Stadtrat Nürnberg'
        assert page.locator('meta[name=description]').count()==1
        assert page.locator('meta[property="og:url"]').get_attribute('content')==url
        share=page.locator('meta[property="og:image"]').get_attribute('content')
        assert share.endswith('/assets/share.jpg')
        share_response=page.request.get(share)
        assert share_response.ok and 'image/jpeg' in share_response.headers.get('content-type','')
        portrait=page.locator('.stp-hero .stp-profile figure img')
        assert portrait.evaluate('img => img.complete && img.naturalWidth >= 720')
        assert portrait.evaluate('img => !/-[0-9]+x[0-9]+\\.webp/.test(img.currentSrc)'), 'Portrait must not use a historical thumbnail'
        assert page.locator('.stp-hero h1').evaluate("e => getComputedStyle(e).hyphens === 'none'")
        assert page.locator('.stp-header-logo, .stp-footer-logo').count()==0
        assert page.locator('.stp-affiliation-logo').count()==0
        identity=page.locator('.stp-hero .stp-profile-identity')
        assert identity.count()==1 and 'Stadtrat für PIRATEN & Humanisten e.V.' in identity.inner_text()
        assert 'Wahlvorschlag' not in page.locator('main').inner_text()
        if width<=600:
            assert identity.bounding_box()['width']>width*.75
            assert identity.bounding_box()['y']+identity.bounding_box()['height']<=portrait.bounding_box()['y']+1
        for label,href in [('Mastodon','https://piraten-partei.social/@vwt1812'),('X','https://x.com/vwt1812'),('Instagram','https://instagram.com/vwt1812'),('Bluesky','https://bsky.app/profile/vwt1812.bsky.social')]:
            assert page.locator('.stp-profile').get_by_role('link',name=label,exact=True).get_attribute('href')==href
        assert page.locator('main h1').inner_text()=='Lukas Küffner'
        assert page.locator('.stp-hero .stp-profile-identity h2').count()==0
        assert page.locator('.stp-hero-personal').count()==1
        assert page.locator('.stp-hero-actions a').count()==2, page.locator('.stp-intro').inner_html()
        assert page.locator('.stp-news-band').evaluate('e => getComputedStyle(e).backgroundColor')=='rgb(33, 34, 39)'
        assert page.locator('.stp-news-lead').count()==1
        assert page.locator('.stp-news-secondary').count()==2
        assert page.locator('.stp-home-topic').count() in range(1,7)
        assert 'thema=' in page.locator('.stp-home-topic').first.get_attribute('href')
        if width>1060:
            assert page.locator('#stp-primary-nav').is_visible()
            bounds=page.locator('.stp-hero .stp-profile figure').bounding_box()
            assert bounds['height'] > bounds['width'], 'Desktop portrait should be vertical'
        assert page.locator('.stp-hero .stp-profile figure').bounding_box()['width'] > (110 if width<=600 else 250), f'Porträt zu schmal bei {width}px'
        assert page.locator('.stp-home-grid').bounding_box()['y'] < (950 if width<=600 else 1070), 'Recent work should be readily visible'
        assert page.locator('.stp-header').evaluate('e => getComputedStyle(e).backgroundColor')=='rgb(255, 255, 255)'
        assert page.locator('.stp-latest-item').count()==3
        assert page.locator('a[href^="mailto:lukas.kueffner@stadt.nuernberg.de"]').count() >= 1
        assert page.locator('script#wp-emoji-settings').count()==0
        assert page.locator('.stp-job-teaser').count()==1
        assert 'Lokale Vorschau' in page.locator('.stp-job-teaser').inner_text()
        job_url=page.locator('.stp-job-teaser a').get_attribute('href')
        assert job_url and 'stp_lan_stellen=1' in job_url
        assert page.locator('footer').get_by_role('link',name='Stellen',exact=True).get_attribute('href')==job_url
        response=page.goto(job_url,wait_until='networkidle')
        assert response and response.ok and 'noindex' in response.headers.get('x-robots-tag','')
        assert page.locator('main h1').inner_text()=='Stellenausschreibung'
        assert 'Nur lokale Vorschau' in page.locator('main').inner_text()
        assert '16 € brutto' in page.locator('main').inner_text()
        assert 'Redaktionsplan' in page.locator('main').inner_text()
        assert 'VOR LIVEGANG:' not in page.locator('main').inner_text()
        assert page.locator('main ul.wp-block-list').count()==3
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Job overflow {width}'
        if width in (1440,390): page.screenshot(path=str(artifact_dir/f'stellen-{width}.png'))
        page.goto(url,wait_until='networkidle')
        for label,key,title,required in [
            ('Impressum','impressum','Impressum',['Theresienstraße 5','Stadtratsmitglied für PIRATEN & Humanisten e.V.','stehen nicht PIRATEN & Humanisten e.V. zu']),
            ('Datenschutz','datenschutz','Datenschutzerklärung',['STRATO GmbH','Raspberry Pi','IONOS SE','SSH-Tunnel','Bewerbungen für mein Stadtratsbüro','sieben Tagen','vServer in Deutschland']),
        ]:
            link=page.locator('footer').get_by_role('link',name=label,exact=True)
            href=link.get_attribute('href')
            assert href and f'stp_lan_legal={key}' in href
            response=page.goto(href,wait_until='networkidle')
            assert response and response.ok and 'noindex' in response.headers.get('x-robots-tag','')
            assert page.locator('main h1').inner_text()==title
            assert 'Nur lokale Vorschau' in page.locator('main').inner_text()
            assert 'VOR LIVEGANG:' not in page.locator('main').inner_text()
            assert page.locator('meta[property="og:image"]').count()==0
            for value in required: assert value in page.locator('main').inner_text(), value
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Legal overflow {key} {width}'
            if width in (1440,390): page.screenshot(path=str(artifact_dir/f'{key}-{width}.png'))
            page.goto(url,wait_until='networkidle')
        external=[r for r in requests if urlsplit(r).scheme in ('http','https') and urlsplit(r).netloc!=urlsplit(url).netloc]
        assert not external, f'Drittanbieter-Requests auf Start-/Rechts-/Stellenseiten: {external}'
        assert not page.context.cookies(), 'Keine Cookies für anonyme Besucher der Testseiten erwartet'
        assert page.evaluate('localStorage.length + sessionStorage.length')==0, 'Kein anonymer Browser-Speicher erwartet'
        assert '1.000 €' in page.locator('.stp-ueberblick').inner_text()
        assert '1.050 €' not in page.locator('.stp-ueberblick').inner_text()
        assert 'Ausgabenstand noch nicht übernommen' in page.locator('.stp-ueberblick').inner_text()
        assert page.locator('.stp-motion').count()==0, 'Full archive should not be on homepage'
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Home overflow {width}'
        nav=page.locator('#stp-primary-nav')
        names=['Meine Arbeit','Aktuelles','Themen','Transparenz','Über mich','Kontakt']
        urls={name:nav.get_by_role('link',name=name,exact=True).get_attribute('href') for name in names} if width>1060 else {}
        if width in (1440,1275,390):
            page.screenshot(path=str(artifact_dir/f'portal-{width}.png'))
            if width in (1440,390): page.screenshot(path=str(artifact_dir/f'portal-{width}-full.png'),full_page=True)
        if width<=1060:
            page.locator('.stp-nav-toggle').click(); assert nav.is_visible()
            urls={name:nav.get_by_role('link',name=name,exact=True).get_attribute('href') for name in names}
        urls['Presse']=page.locator('footer').get_by_role('link',name='Presse',exact=True).get_attribute('href')
        nav.get_by_role('link',name='Meine Arbeit',exact=True).click()
        page.wait_for_load_state('networkidle')
        assert page.locator('.stp-editorial-index').count()==1
        assert page.locator('.stp-year-balance').count()==1
        if width in (1440,390): page.screenshot(path=str(artifact_dir/f'stadtratsarbeit-{width}.png'))
        page.locator('#stp-content-query').fill('Flughafen')
        page.locator('.stp-content-search-row button').click()
        page.wait_for_load_state('networkidle')
        assert page.locator('.stp-search-results .stp-editorial-entry').count()==1
        assert 'Kernnachtruhe' in page.locator('.stp-search-results').inner_text()
        page.locator('.stp-search-results').get_by_role('link',name='Suche zurücksetzen').click()
        page.wait_for_load_state('networkidle')
        assert page.locator('.stp-search-results').count()==0

        urls['Anträge']=page.locator('.stp-editorial-index a').filter(has_text='Anträge & Anfragen').get_attribute('href')
        urls['Termine']=page.locator('.stp-editorial-index a').filter(has_text='Öffentlicher Kalender').get_attribute('href')
        page.locator('.stp-editorial-index a').filter(has_text='Anträge & Anfragen').click()
        page.wait_for_load_state('networkidle')
        assert page.url==urls['Anträge'] and page.url!=url
        assert page.locator('body.stp-portal-section-page').count()==1
        assert page.locator('main h1').count()==1
        if width<=1060: assert not page.locator('#stp-primary-nav').is_visible()
        assert page.locator('.stp-motion').count()==6
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'Archive overflow {width}'
        page.locator('.stp-motion-topic').select_option('bildung')
        assert page.locator('.stp-motion:visible').count()==2
        page.locator('.stp-motion-topic').select_option('alle')
        page.locator('.stp-motion-topic').select_option('bildung')
        page.locator('.stp-filter-reset').click()
        assert page.locator('.stp-motion:visible').count()==6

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
        for name in ['Aktuelles','Termine','Transparenz','Über mich','Presse','Kontakt','Themen']:
            page.goto(urls[name],wait_until='domcontentloaded')
            assert page.locator('body.stp-portal-section-page').count()==1
            assert page.locator('main h1').count()==1
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'{name} overflow {width}'
            if width in (1440,390) and name in ('Transparenz','Themen','Kontakt'): page.screenshot(path=str(artifact_dir/f'{name.lower()}-{width}.png'))
            if name=='Themen':
                page.locator('.stp-topic-nav a').filter(has_text='Bildung & Jugend').click()
                assert page.locator('.stp-theme-section').count()==1
                assert page.locator('.stp-editorial-entry').count()==2
            if name=='Transparenz':
                assert page.locator('.stp-affiliation-logo').count()==0
                assert '1.000 €' in page.locator('.stp-budget').inner_text()
                assert 'Dieser Anteil steht mir als Stadtrat für meine Mandatsarbeit zur Verfügung.' in page.locator('.stp-budget').inner_text()
                assert 'verein' not in page.locator('.stp-budget').inner_text().lower()
                assert 'PIRATEN & Humanisten' not in page.locator('.stp-budget').inner_text()
                assert 'Stand Monatsanspruch: Dezember 2026' in page.locator('.stp-budget').inner_text()
            if name=='Über mich':
                assert page.locator('.stp-about-profile .stp-profile-identity').count()==1
                assert 'Wahlvorschlag' not in page.locator('main').inner_text()
            if name=='Termine':
                assert 'Interner Termin' not in page.locator('main').inner_text()
                if page.locator('.stp-termine .stp-more summary').count():
                    page.locator('.stp-termine .stp-more summary').click()
                assert 'Schulbesuch im Rathaus' in page.locator('main').inner_text()
            if name=='Kontakt': assert page.locator('#mitmachen').count()==1
        page.goto(url+'#antraege',wait_until='domcontentloaded')
        page.wait_for_url(urls['Anträge'])
        print(f'Home, archive navigation, search/status/year/topic, detail, ten pages and legacy links: {width}px')
        page.close()
    browser.close()
