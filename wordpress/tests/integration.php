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
stp_test(count(stp_freigaben()->get_data()['items'])===0,'Keine automatische Freigabe');
$motion = stp_posts('stp_antrag')[0];
stp_set($motion->ID,'teilen','1');
stp_test(count(stp_freigaben()->get_data()['items'])===1,'Nur markierter veröffentlichter Antrag');
stp_set($motion->ID,'teilen','0');
stp_test(count(stp_freigaben()->get_data()['items'])===0,'Freigabe widerrufen');
$test = wp_insert_post(['post_type'=>'stp_bericht','post_title'=>'Test-Bericht','post_status'=>'draft','post_content'=>'Test'],true);
stp_test(!is_wp_error($test),'Testentwurf erstellt');
stp_set($test,'teilen','1');
stp_test(count(stp_freigaben()->get_data()['items'])===0,'Freigegebener Entwurf bleibt intern');
wp_update_post(['ID'=>$test,'post_status'=>'publish','post_password'=>'test']);
stp_test(count(stp_freigaben()->get_data()['items'])===0,'Passwortgeschützter Bericht bleibt intern');
wp_update_post(['ID'=>$test,'post_password'=>'']);
stp_test(count(stp_freigaben()->get_data()['items'])===1,'Öffentlicher Bericht im Feed');
wp_trash_post($test);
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
wp_trash_post($expense);
stp_test(stp_spent()===0,'Unveröffentlichte Ausgaben ausgeschlossen');
$calendar = stp_calendar_data(['events'=>[['title'=>'Geheim','location'=>'nicht öffentlich','allDay'=>true,'start'=>'2027-01-01','end'=>'2027-01-02','class'=>'PRIVATE']]]);
stp_test($calendar['events'][0]['title']==='Interner Termin' && $calendar['events'][0]['location']==='', 'Privattermin redigiert');
foreach (['antraege','ausschuesse','termine','budget','ueberblick','berichte','sprechstunde'] as $shortcode) {
    stp_test(strpos(do_shortcode('[stadtrat_'.$shortcode.']'),'stp-widget')!==false,'Shortcode '.$shortcode.' rendert');
}
echo "ALLE TESTS BESTANDEN\n";
