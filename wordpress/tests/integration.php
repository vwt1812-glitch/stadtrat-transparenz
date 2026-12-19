<?php
// Run ONLY on a disposable WordPress site: wp eval-file wordpress/tests/integration.php
if (!defined('ABSPATH') || !function_exists('stp_initial_import')) throw new RuntimeException('Hauptplugin zuerst aktivieren.');
function stp_test($condition, $message) {
    if (!$condition) throw new RuntimeException('FAIL: '.$message);
    echo 'OK: '.$message.PHP_EOL;
}
$front = get_option('page_on_front');
stp_initial_import();
stp_test(get_option('stp_imported'), 'Migration erfolgreich');
stp_test(count(stp_posts('stp_antrag'))===6,'Sechs Bestandsanträge');
stp_test(count(stp_posts('stp_gremium'))===6,'Sechs Gremien');
stp_test(get_option('page_on_front')===$front,'Keine Startseitenumschaltung');
stp_test(get_post_status(get_option('stp_portal_page'))==='draft','Startseite ist Entwurf');
$portal = (int)get_option('stp_portal_page');
$original_blocks = get_post_field('post_content',$portal);
stp_test(stp_portal_id()===0,'Portalentwurf aktiviert kein Layout für andere Seiten');
wp_update_post(['ID'=>$portal,'post_status'=>'publish']);
stp_test(stp_portal_id()===$portal,'Veröffentlichtes Portal aktiviert konsistentes Layout');
update_post_meta($portal,'_wp_page_template','default');
stp_test(stp_portal_id()===0,'Standard-Theme deaktiviert eigenes Layout auch für Einzelansichten');
update_post_meta($portal,'_wp_page_template','stp-portal.php');
wp_update_post(['ID'=>$portal,'post_status'=>'draft']);
stp_test(get_post_field('post_content',$portal)===$original_blocks,'Blockinhalte bleiben beim Layoutwechsel unverändert');
// Simulate an existing 1.3 portal with locally edited blocks before migration.
$edited_blocks=str_replace('Jeder Antrag und jede Anfrage','Redaktionell angepasste Einleitung: Jeder Antrag und jede Anfrage',$original_blocks).stp_paragraph('Zusätzlicher Startseitentext bleibt erhalten.');
wp_update_post(wp_slash(['ID'=>$portal,'post_content'=>$edited_blocks,'post_status'=>'publish']));
update_option('show_on_front','page'); update_option('page_on_front',$portal);
$result=stp_migrate_portal_pages(false);
stp_test(!is_wp_error($result) && count(stp_page_map())===6,'Sechs echte WordPress-Seiten aus vorhandenem Portal erstellt');
$map=stp_page_map();
stp_test(get_option('stp_portal_page')==$portal && (int)get_option('page_on_front')===$portal,'Vorbereitung verändert aktuelle öffentliche Startseite nicht');
foreach ($map as $id) stp_test(get_post_status($id)==='draft','Neue Seite bleibt zunächst Entwurf');
stp_test(strpos(get_post_field('post_content',$map['antraege']),'Redaktionell angepasste Einleitung')!==false,'Individuell bearbeitete Abschnittstexte übernommen');
stp_test(strpos(get_post_field('post_content',$map['home']),'Zusätzlicher Startseitentext bleibt erhalten.')!==false,'Zusätzliche Blöcke bleiben auf der Startseite');
stp_test(strpos(get_post_field('post_content',$map['home']),'stadtrat_start')!==false && strpos(get_post_field('post_content',$map['home']),'stadtrat_antraege')===false,'Startseite zeigt Aktivitätsübersicht statt vollständigem Archiv');
stp_test(stp_has_primary_heading(parse_blocks(get_post_field('post_content',$map['antraege']))),'Antragsseite hat Hauptüberschrift');
stp_test(!is_wp_error(stp_publish_portal_pages()) && (int)get_option('page_on_front')===$map['home'],'Aktivierung wechselt nur bisherige Portal-Startseite');
stp_test(get_post_status($portal)==='draft' && get_post_field('post_content',$portal)===$edited_blocks,'Alte Startseite als vollständiger unveränderter Entwurf erhalten');
$antraege_edited=get_post_field('post_content',$map['antraege']).stp_paragraph('Eigene Anpassung nach Umstellung.');
wp_update_post(wp_slash(['ID'=>$map['antraege'],'post_content'=>$antraege_edited]));
stp_migrate_portal_pages(true);
stp_test(stp_page_map()===$map && get_post_field('post_content',$map['antraege'])===$antraege_edited,'Wiederholte Umstellung überschreibt keine Seiten');
stp_initial_import();
stp_test((int)get_option('stp_portal_page')===$map['home'],'Erneuter Datenimport reaktiviert alte Startseite nicht');
$base_snapshot=[];
foreach ($map as $key=>$id) $base_snapshot[$key]=get_post_field('post_content',$id);
stp_test(!is_wp_error(stp_prepare_editorial_pages(false)) && count(stp_page_map())===10,'Vier zusätzliche Seiten als Entwürfe erstellt');
$extended=stp_page_map();
foreach (stp_editorial_page_specs() as $key=>$spec) stp_test(get_post_status($extended[$key])==='draft','Zusätzliche Seite bleibt Entwurf: '.$key);
stp_test(stp_topic_url()==='', 'Entwurfs-Themenseite ist nicht öffentlich verlinkt');
stp_test(!is_wp_error(stp_prepare_editorial_pages(true)) && get_option('stp_editorial_ready'),'Zusätzliche Seiten veröffentlicht');
foreach ($map as $key=>$id) stp_test(get_post_field('post_content',$id)===$base_snapshot[$key],'Bestehende Seite unverändert: '.$key);
stp_test((int)get_option('page_on_front')===$map['home'],'Erweiterung ändert die bisherige Startseiten-ID nicht');
stp_test(stp_page_map()===$extended && !is_wp_error(stp_prepare_editorial_pages(true)),'Wiederholung überschreibt nichts');
stp_test(get_term_by('slug','bildung','stp_thema')!==false && get_term_by('slug','monatsbericht','stp_format')!==false,'Themen und Formate für Redaktion angelegt');
stp_test(stp_item_has_term(stp_find('stp_antrag','ris:AN/261/2026'),'stp_thema','bildung'),'Bekannter Bestandsantrag einem Thema zugeordnet');
$_GET['thema']='bildung';
stp_test(strpos(stp_render_themen(),'Hermann-Kesten')!==false && strpos(stp_render_themen(),'Kernnachtruhe')===false,'Themenansicht zeigt passende öffentliche Anträge');
unset($_GET['thema']);
stp_test(strpos(stp_render_kontakt(),'Thema einbringen')!==false && stp_section_url('mitmachen')===stp_public_page_url($extended['contact']),'Kontaktseite nutzt einen gemeinsamen redaktionellen Quellblock');
stp_test(count(stp_search_public_items(stp_public_content_items(),'Flughafen'))===1,'Inhaltssuche findet veröffentlichte Anträge');
stp_test(count(stp_search_public_items(stp_public_content_items(),'AN/261/2026'))===1,'Aktenzeichen durchsuchbar');
stp_test(count(stp_search_public_items(stp_public_content_items(),'BILDUNG'))===2,'Taxonomie und Großschreibung in Suche berücksichtigt');
$_GET['jahr']='2026';
stp_test(strpos(stp_render_arbeit(),'Arbeitsbilanz')!==false && strpos(stp_render_arbeit(),'6</strong><span>Anträge &amp; Anfragen')!==false,'Arbeitsbilanz zeigt die sechs tatsächlich erfassten Anträge');
unset($_GET['jahr']);

$feed = stp_public_items()->get_data();
stp_test($feed['schema_version']===2 && count($feed['items'])===6,'Allgemeine Schnittstelle zeigt sechs öffentliche Anträge');
stp_test(!isset(stp_fields('stp_antrag')['teilen']) && stp_fields('stp_bericht')===[], 'Keine Vereins-Freigabe auf der Mandatsinstallation');
$motion = stp_posts('stp_antrag')[0];
function stp_test_feed($slug) {
    $rss = simplexml_load_string(stp_rss_document($slug));
    stp_test($rss !== false && (string)$rss['version'] === '2.0', 'Gültiges RSS-2.0-XML: '.$slug);
    return $rss;
}
stp_test(count(stp_test_feed('antraege')->channel->item)===6,'Antragsfeed enthält nur sechs öffentliche Anträge');
stp_test(count(stp_test_feed('berichte')->channel->item)===0,'Berichtefeed bleibt bei leerem Bestand gültig');
stp_test(count(stp_test_feed('stadtratsarbeit')->channel->item)===6,'Kombinierter Feed enthält alle veröffentlichten Inhalte');
foreach (stp_feed_definitions() as $slug=>$definition) {
    stp_test(has_action('do_feed_'.$slug), 'WordPress-RSS-Endpunkt registriert: '.$slug);
}
stp_test(strpos(stp_rss_xml("A & B < C \x01"), '&amp;')!==false && strpos(stp_rss_xml("A & B < C \x01"), "\x01")===false,'XML-Sonder- und Steuerzeichen sicher behandelt');
$test = wp_insert_post(['post_type'=>'stp_bericht','post_title'=>'Test-Bericht & Aktualität','post_status'=>'draft','post_content'=>'Test'],true);
stp_test(!is_wp_error($test),'Testentwurf erstellt');
stp_set($test,'teilen','1'); // Alte gespeicherte Freigaben aus 1.0 sind ohne Bedeutung.
wp_set_object_terms($test,[(int)get_term_by('slug','bildung','stp_thema')->term_id],'stp_thema');
wp_set_object_terms($test,[(int)get_term_by('slug','monatsbericht','stp_format')->term_id,(int)get_term_by('slug','pressespiegel','stp_format')->term_id],'stp_format');
stp_test(!stp_format_items(['monatsbericht']) && strpos(stp_render_themen(),'Test-Bericht')===false,'Entwurf erscheint nicht in Themen oder Monatsberichten');
stp_test(!stp_search_public_items(stp_public_content_items(),'Test-Bericht'),'Entwurf fehlt in Inhaltssuche');
stp_test(count(stp_public_items()->get_data()['items'])===6,'Entwurf auch mit altem Freigabewert nicht öffentlich');
stp_test(count(stp_test_feed('berichte')->channel->item)===0,'Entwurf nicht im RSS-Feed');
stp_test(strpos(stp_render_start(),'Test-Bericht &amp; Aktualität')===false,'Startseiten-Aktivität enthält keine Entwürfe');
wp_update_post(['ID'=>$test,'post_status'=>'publish','post_password'=>'test']);
stp_test(count(stp_public_items()->get_data()['items'])===6,'Passwortgeschützter Bericht bleibt intern');
stp_test(count(stp_test_feed('berichte')->channel->item)===0,'Passwortgeschützter Bericht nicht im RSS-Feed');
stp_test(!stp_format_items(['pressespiegel']) && strpos(stp_render_themen(),'Test-Bericht')===false,'Passwortgeschützter Bericht bleibt in neuen Ansichten verborgen');
stp_test(!stp_search_public_items(stp_public_content_items(),'Test-Bericht'),'Passwortgeschützter Beitrag fehlt in Inhaltssuche');
wp_update_post(['ID'=>$test,'post_password'=>'']);
stp_test(count(stp_format_items(['monatsbericht']))===1 && strpos(stp_render_presse(),'Test-Bericht')!==false && strpos(stp_render_themen(),'Test-Bericht')!==false,'Veröffentlichter Bericht erscheint in zugeordneten Übersichten');
stp_test(count(stp_search_public_items(stp_public_content_items(),'Test-Bericht'))===1,'Veröffentlichter Bericht erscheint in Inhaltssuche');
$feed = stp_public_items()->get_data();
stp_test(count($feed['items'])===7,'Öffentlicher Bericht im neutralen Feed');
$reports_rss = stp_test_feed('berichte');
stp_test(count($reports_rss->channel->item)===1 && (string)$reports_rss->channel->item[0]->title==='Test-Bericht & Aktualität','RSS enthält veröffentlichten Bericht mit korrekt dekodierten Sonderzeichen');
$guid = (string)$reports_rss->channel->item[0]->guid;
wp_update_post(['ID'=>$test,'post_name'=>'geaendert','post_title'=>'Test-Bericht aktualisiert']);
stp_test((string)stp_test_feed('berichte')->channel->item[0]->guid===$guid,'GUID bleibt bei Titel-/Slug-Änderung stabil');
stp_test(count(stp_test_feed('antraege')->channel->item)===6 && count(stp_test_feed('stadtratsarbeit')->channel->item)===7,'Feeds werden nach Inhaltstyp getrennt');

wp_trash_post($test);
stp_test(count(stp_public_items()->get_data()['items'])===6,'Gelöschter Bericht nicht im Feed');
stp_test(count(stp_test_feed('berichte')->channel->item)===0,'Entfernte Veröffentlichung verschwindet aus RSS');
$private = wp_insert_post(['post_type'=>'stp_bericht','post_title'=>'Privat','post_status'=>'private'],true);
stp_test(count(stp_public_items()->get_data()['items'])===6,'Privater Beitrag bleibt intern');
stp_test(count(stp_test_feed('berichte')->channel->item)===0,'Privater Beitrag nicht im RSS-Feed');
wp_trash_post($private);
stp_test(rest_do_request(new WP_REST_Request('POST','/stadtrat/v1/inhalte'))->is_error(),'Keine schreibende öffentliche Schnittstelle');
stp_test(rest_do_request(new WP_REST_Request('GET','/stadtrat/v1/freigaben'))->is_error(),'Alte Freigabe-Schnittstelle entfernt');
$employee = wp_insert_user(['user_login'=>'test-mandatsmitarbeiter','user_pass'=>'test-only','role'=>'editor']);
stp_test(!is_wp_error($employee),'Testrolle eingerichtet');
$original_user = get_current_user_id();
wp_set_current_user($employee);
stp_test(current_user_can('edit_posts') && !current_user_can('manage_options'), 'Redakteur hat keine Administratorrechte');
wp_set_current_user($original_user);
$before = count(stp_posts('stp_antrag'));
stp_initial_import();
stp_test(count(stp_posts('stp_antrag'))===$before,'Wiederholter Import erzeugt keine Duplikate');
wp_update_post(['ID'=>$motion->ID,'post_title'=>'Redaktionell geändert']);
stp_set($motion->ID,'status','angenommen');
$data = stp_seed('antraege');
$data['antraege'][]=['nummer'=>'AN/999/2099','titel'=>'Automatischer neuer Testantrag','datum'=>'01.02.2099',
    'status'=>'offen','beratungen'=>[]];
$sync = stp_import_motions($data);
stp_test($sync['new']===1,'RIS-Abgleich erkennt neuen Antrag');
$new = stp_find('stp_antrag','ris:AN/999/2099');
stp_test(get_post_status($new)==='draft','RIS-Neufund bleibt Entwurf');
stp_test(get_the_title($motion->ID)==='Redaktionell geändert' && stp_meta($motion->ID,'status')==='angenommen','RIS-Abgleich schützt Redaktion');
$expense = wp_insert_post(['post_type'=>'stp_ausgabe','post_title'=>'Testausgabe','post_status'=>'publish'],true);
stp_set($expense,'betrag',stp_cents('12,34'));
stp_set($expense,'datum','2026-07-01');
stp_set($expense,'kategorie','IT');
$_GET['ausgabenjahr']='2026';
stp_test(strpos(stp_render_budget(),'12,34 €')!==false && strpos(stp_render_budget(),'IT')!==false,'Budget filtert erfasste Buchungen nach Jahr und Kategorie');
unset($_GET['ausgabenjahr']);

stp_test(stp_spent()===1234,'Ausgabensumme centgenau');
stp_test(!in_array('ausgabe',array_column(stp_public_items()->get_data()['items'],'type'),true) && count(stp_public_items()->get_data()['items'])===6,'Budget bleibt aus der Leseschnittstelle ausgeschlossen');
stp_test(strpos(stp_rss_document('stadtratsarbeit'),'Testausgabe')===false && count(stp_test_feed('stadtratsarbeit')->channel->item)===6,'Budget und neue RIS-Entwürfe bleiben aus den RSS-Feeds ausgeschlossen');
wp_trash_post($expense);
stp_test(stp_spent()===0 && strpos(stp_render_budget(),'Testausgabe')===false,'Unveröffentlichte Ausgaben ausgeschlossen');
$calendar = stp_calendar_data(['events'=>[['title'=>'Geheim','location'=>'nicht öffentlich','allDay'=>true,'start'=>'2027-01-01','end'=>'2027-01-02','class'=>'PRIVATE']]]);
stp_test($calendar['events'][0]['title']==='Interner Termin' && $calendar['events'][0]['location']==='', 'Privattermin redigiert');
foreach (['antraege','ausschuesse','termine','budget','ueberblick','berichte','sprechstunde','start','arbeit','themen','presse','kontakt'] as $shortcode) {
    stp_test(strpos(do_shortcode('[stadtrat_'.$shortcode.']'),'stp-widget')!==false,'Shortcode '.$shortcode.' rendert');
}
$original_budget = get_option('stp_budget');
stp_test(stp_budget()['anspruch']===100000 && stp_budget()['anspruch_stand']==='Dezember 2026','Neuimport: 1.000 Euro monatlicher Mandatsbudgetanspruch');
stp_test(strpos(stp_render_ueberblick(),'1.000 €')!==false && strpos(stp_render_budget(),'1.000 €')!==false,'Startseite und Transparenz zeigen denselben aktuellen Anspruch');
stp_test(strpos(stp_render_budget(),'nicht dem Verein')!==false && strpos(stp_render_budget(),'Stand Auszahlungsangaben · Oktober 2026')!==false,'Persönlicher Mandatsanspruch und früherer Auszahlungsstand eindeutig getrennt');
// Existing installations should correct only the old rate, not financial records or custom texts.
$legacy=$original_budget; $legacy['anspruch']=105000; unset($legacy['anspruch_stand']);
$legacy['ausgezahlt']=123456; $legacy['text']='Eigener Redaktionstext'; $legacy['stand']='November 2026';
update_option('stp_budget',$legacy); delete_option('stp_budget_claim_161');
stp_maybe_update_budget_claim();
$expected=$legacy; $expected['anspruch']=100000; $expected['anspruch_stand']='Dezember 2026';
stp_test(get_option('stp_budget')==$expected,'Bestandsupgrade korrigiert nur Betrag und dessen Stand');
$expected['anspruch']=95000; update_option('stp_budget',$expected);
stp_maybe_update_budget_claim();
stp_test(get_option('stp_budget')==$expected,'Spätere manuelle Pflege bleibt nach Upgrade erhalten');
delete_option('stp_budget_claim_161');
stp_maybe_update_budget_claim();
stp_test(get_option('stp_budget')==$expected,'Abweichender bereits gepflegter Monatsbetrag bleibt beim Upgrade unverändert');
$legacy['text']='Das Arbeitsbudget wurde mir noch nicht ausgezahlt. Sobald Geld fließt und ausgegeben wird, steht hier jede Ausgabe.';
update_option('stp_budget',$legacy); delete_option('stp_budget_claim_161');
stp_maybe_update_budget_claim();
stp_test(strpos(stp_budget()['text'],'angegebenen Stand')!==false,'Veraltete Standarderläuterung durch datierten Hinweis ersetzt');
update_option('stp_budget',$original_budget);
$b = stp_budget(); $b['ausgezahlt']=100000;
update_option('stp_budget',$b);
stp_test(strpos(stp_render_budget(),'<progress max="100000"')!==false,'Budget-Fortschritt basiert auf Auszahlungen');
update_option('stp_budget',$original_budget);
// Launch preparation leaves all existing public/multi-page content alone apart from the agreed default contact migration.
$before_privacy=(int)get_option('wp_page_for_privacy_policy');
stp_test(!is_wp_error(stp_prepare_launch_pages()),'Rechtliche Seiten und Stellenausschreibung vorbereitet');
$launch=stp_launch_page_map();
stp_test(count($launch)===3,'Drei native WordPress-Seiten für den Livegang');
foreach ($launch as $key=>$id) stp_test(get_post_status($id)==='draft','Livegang-Seite bleibt Entwurf: '.$key);
$imprint=get_post_field('post_content',$launch['impressum']);
$privacy=get_post_field('post_content',$launch['datenschutz']);
stp_test(substr_count($imprint,'Interne Ausschussgemeinschaft – Bunte AG')===1 && strpos($imprint,'Theresienstraße 5')!==false && strpos($imprint,'Rechnungsanschrift')===false,'Impressum enthält die Büroanschrift im Kontaktblock ohne gesonderte Rechnungsanschrift');
stp_test(strpos($privacy,'Interne Ausschussgemeinschaft – Bunte AG')!==false,'Datenschutz verwendet dieselbe Anschrift');
$old_imprint=str_replace(stp_launch_contact(),stp_launch_contact_170(),$imprint);
$old_imprint=str_replace(stp_heading('Transparenz der Finanzierung',2),stp_launch_billing_170().stp_heading('Transparenz der Finanzierung',2),$old_imprint).stp_paragraph('Eigene redaktionelle Ergänzung.');
$old_privacy=str_replace(stp_launch_contact(),stp_launch_contact_170(),$privacy);
wp_update_post(wp_slash(['ID'=>$launch['impressum'],'post_content'=>$old_imprint]));
wp_update_post(wp_slash(['ID'=>$launch['datenschutz'],'post_content'=>$old_privacy]));
delete_option('stp_launch_address_172');
stp_test(!is_wp_error(stp_launch_migrate_address()),'Bereits erstellte Entwürfe erhalten die korrigierte Anschrift');
stp_test(get_post_field('post_content',$launch['impressum'])===$imprint.stp_paragraph('Eigene redaktionelle Ergänzung.') && get_post_field('post_content',$launch['datenschutz'])===$privacy,'Gezielte Migration erhält andere redaktionelle Inhalte');

stp_test(strpos($imprint,'Stadtratsmitglied für PIRATEN &amp; Humanisten e.V.')!==false && strpos($privacy,'Stadtratsmitglied für PIRATEN &amp; Humanisten e.V.')!==false,'Impressum und Datenschutz verwenden die gewünschte Mandatsbezeichnung');
foreach (['impressum'=>$imprint,'datenschutz'=>$privacy] as $key=>$content) {
    wp_update_post(wp_slash(['ID'=>$launch[$key],'post_content'=>str_replace(stp_launch_contact(),stp_launch_contact_171(),$content)]));
}
update_option('stp_launch_address_171',true);
delete_option('stp_launch_address_172');
stp_test(!is_wp_error(stp_launch_migrate_address()) && get_post_field('post_content',$launch['impressum'])===$imprint && get_post_field('post_content',$launch['datenschutz'])===$privacy,'Auch Entwürfe der Version 1.7.1 erhalten die neue Mandatsbezeichnung');

stp_test(strpos(get_post_field('post_content',$launch['stellen']),'16 € brutto')!==false && strpos(get_post_field('post_content',$launch['stellen']),'32 Stunden')!==false && strpos(get_post_field('post_content',$launch['stellen']),'Februar 2027')!==false,'Stellenanzeige enthält bestätigte Konditionen');
stp_test(!stp_launch_job_url() && !stp_launch_imprint_url() && (int)get_option('wp_page_for_privacy_policy')===$before_privacy,'Keine ungeprüften Entwürfe öffentlich verlinkt');
wp_update_post(['ID'=>$launch['datenschutz'],'post_status'=>'publish']);
stp_test(get_post_status($launch['datenschutz'])==='draft','Datenschutz mit offenen Prüfhinweisen nicht veröffentlichbar');
wp_update_post(['ID'=>$launch['stellen'],'post_status'=>'publish']);
stp_test(get_post_status($launch['stellen'])==='draft','Job ohne veröffentlichte Bewerbungsdatenschutzinformationen bleibt Entwurf');
$job=get_post_field('post_content',$launch['stellen']);
wp_update_post(wp_slash(['ID'=>$launch['stellen'],'post_content'=>$job.stp_paragraph('Redaktionelle Ergänzung.')]));
stp_test(!is_wp_error(stp_prepare_launch_pages()) && stp_launch_page_map()===$launch && strpos(get_post_field('post_content',$launch['stellen']),'Redaktionelle Ergänzung.')!==false,'Wiederholung überschreibt keine bearbeiteten Seiten');
stp_test(strpos(get_post_field('post_content',$extended['home']),'mailto:lukas.kueffner@stadt.nuernberg.de')!==false,'Städtische Kontaktadresse auf der Startseite');
stp_test(strpos(stp_render_kontakt(),'mailto:lukas.kueffner@stadt.nuernberg.de')!==false,'Städtische Kontaktadresse auf der Kontaktseite');
// Only on the disposable test site: simulate completed privacy review.
wp_update_post(['ID'=>$launch['impressum'],'post_status'=>'publish']);
wp_update_post(wp_slash(['ID'=>$launch['datenschutz'],'post_content'=>stp_paragraph('Nur Test: freigegebene Datenschutzhinweise.'),'post_status'=>'publish']));
wp_update_post(['ID'=>$launch['stellen'],'post_status'=>'publish']);
stp_test(stp_launch_imprint_url() && stp_launch_privacy_url() && stp_launch_job_url(),'Freigegebene native Rechtliches-/Stellenseiten sind verlinkbar');
stp_test(strpos(stp_render_start(),'Zur Stellenausschreibung')!==false && strpos(stp_render_bewerbungsdatenschutz(),'Bewerbungsdaten')!==false,'Jobhinweis auf der Startseite und Datenschutzlink an der Ausschreibung');
stp_test(count(stp_public_content_items())===6,'Stellenangebot und Rechtstexte sind keine RSS-Inhalte');
stp_test(strpos(stp_render_antraege(),'stp-status-')!==false,'Antragsstatus als verständliche Textkennzeichnung');
echo "ALLE TESTS BESTANDEN\n";
