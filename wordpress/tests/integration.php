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
$feed = stp_public_items()->get_data();
stp_test($feed['schema_version']===2 && count($feed['items'])===6,'Allgemeine Schnittstelle zeigt sechs öffentliche Anträge');
stp_test(!isset(stp_fields('stp_antrag')['teilen']) && stp_fields('stp_bericht')===[], 'Keine Vereins-Freigabe auf der Mandatsinstallation');
$motion = stp_posts('stp_antrag')[0];
stp_test(function_exists('stpsync_select_items'),'Vereinsplugin für isolierten Integrationstest aktiv');
stp_test(stpsync_is_mandate_installation() && !stpsync_can_manage() && do_shortcode('[stadtrat_sync]') === '', 'Empfängerplugin auf Mandatsinstallation gesperrt');
stp_test(count(stpsync_select_items($feed['items'],[]))===0,'Ohne vereinsseitige Auswahl keine Anzeige');
$key = stpsync_key($feed['items'][0]);
stp_test(count(stpsync_select_items($feed['items'],[$key,'bericht:999999']))===1,'Nur ausgewählte existierende öffentliche Inhalte');
$endpoint = 'https://example.test/wp-json/stadtrat/v1/inhalte';
update_option('stpsync_selection',['endpoint'=>$endpoint,'keys'=>[$key]],false);
stp_test(count(stpsync_selected_keys($endpoint))===1 && stpsync_selected_keys('https://another.test/')===[], 'Auswahl ist an die Quelle gebunden');
$test = wp_insert_post(['post_type'=>'stp_bericht','post_title'=>'Test-Bericht','post_status'=>'draft','post_content'=>'Test'],true);
stp_test(!is_wp_error($test),'Testentwurf erstellt');
stp_set($test,'teilen','1'); // Alte gespeicherte Freigaben aus 1.0 sind ohne Bedeutung.
stp_test(count(stp_public_items()->get_data()['items'])===6,'Entwurf auch mit altem Freigabewert nicht öffentlich');
wp_update_post(['ID'=>$test,'post_status'=>'publish','post_password'=>'test']);
stp_test(count(stp_public_items()->get_data()['items'])===6,'Passwortgeschützter Bericht bleibt intern');
wp_update_post(['ID'=>$test,'post_password'=>'']);
$feed = stp_public_items()->get_data();
stp_test(count($feed['items'])===7,'Öffentlicher Bericht im neutralen Feed');
stp_test(count(stpsync_select_items($feed['items'],[$key]))===1,'Neuer Bericht wird nicht automatisch auf Vereinsseite angezeigt');
wp_trash_post($test);
stp_test(count(stp_public_items()->get_data()['items'])===6,'Gelöschter Bericht nicht im Feed');
$private = wp_insert_post(['post_type'=>'stp_bericht','post_title'=>'Privat','post_status'=>'private'],true);
stp_test(count(stp_public_items()->get_data()['items'])===6,'Privater Beitrag bleibt intern');
wp_trash_post($private);
stp_test(rest_do_request(new WP_REST_Request('POST','/stadtrat/v1/inhalte'))->is_error(),'Keine schreibende öffentliche Schnittstelle');
stp_test(rest_do_request(new WP_REST_Request('GET','/stadtrat/v1/freigaben'))->is_error(),'Alte Freigabe-Schnittstelle entfernt');
$employee = wp_insert_user(['user_login'=>'test-mandatsmitarbeiter','user_pass'=>'test-only','role'=>'editor']);
stp_test(!is_wp_error($employee),'Testrolle eingerichtet');
$original_user = get_current_user_id();
wp_set_current_user($employee);
stp_test(current_user_can('edit_posts') && !current_user_can('manage_options'), 'Redakteur hat keine Berechtigung für Vereinsauswahl');
wp_set_current_user($original_user);
delete_option('stpsync_selection');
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
stp_test(stp_spent()===1234,'Ausgabensumme centgenau');
stp_test(!in_array('ausgabe',array_column(stp_public_items()->get_data()['items'],'type'),true) && count(stp_public_items()->get_data()['items'])===6,'Budget bleibt aus der Leseschnittstelle ausgeschlossen');
wp_trash_post($expense);
stp_test(stp_spent()===0,'Unveröffentlichte Ausgaben ausgeschlossen');
$calendar = stp_calendar_data(['events'=>[['title'=>'Geheim','location'=>'nicht öffentlich','allDay'=>true,'start'=>'2027-01-01','end'=>'2027-01-02','class'=>'PRIVATE']]]);
stp_test($calendar['events'][0]['title']==='Interner Termin' && $calendar['events'][0]['location']==='', 'Privattermin redigiert');
foreach (['antraege','ausschuesse','termine','budget','ueberblick','berichte','sprechstunde'] as $shortcode) {
    stp_test(strpos(do_shortcode('[stadtrat_'.$shortcode.']'),'stp-widget')!==false,'Shortcode '.$shortcode.' rendert');
}
echo "ALLE TESTS BESTANDEN\n";
