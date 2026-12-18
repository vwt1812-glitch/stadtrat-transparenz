<?php
// Run ONLY on a disposable WordPress site: receiver active, main plugin deactivated.
if (!defined('ABSPATH') || !function_exists('stpsync_can_manage')) throw new RuntimeException('Empfängerplugin aktivieren.');
function stpsync_test($condition, $message) {
    if (!$condition) throw new RuntimeException('FAIL: '.$message);
    echo 'OK: '.$message.PHP_EOL;
}
stpsync_test(!stpsync_is_mandate_installation(),'Separate Installation ohne Hauptplugin');
$admin = get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0];
wp_set_current_user($admin);
stpsync_test(stpsync_can_manage(),'Vereinsadministrator darf Konfiguration und Auswahl pflegen');
$editor = get_user_by('login','test-mandatsmitarbeiter');
if ($editor) {
    wp_set_current_user($editor->ID);
    stpsync_test(!stpsync_can_manage(),'Redakteur ohne manage_options darf keine Vereinsauswahl speichern');
    wp_set_current_user($admin);
}
$url = 'https://example.com/wp-json/stadtrat/v1/inhalte';
update_option('stpsync_endpoint',$url);
delete_transient('stpsync_v2_'.md5($url));
$fake = [
    ['id'=>41,'type'=>'antrag','title'=>'Öffentlicher Antrag A','summary'=>'Kurztext A','date'=>'2026-12-18','status'=>'Offen','result'=>'','url'=>'https://example.com/antrag-a/'],
    ['id'=>42,'type'=>'bericht','title'=>'Öffentlicher Bericht B','summary'=>'Kurztext B','date'=>'2026-12-19','status'=>'','result'=>'','url'=>'https://example.com/bericht-b/'],
    ['id'=>43,'type'=>'ausgabe','title'=>'Nicht vorgesehenes Budgetobjekt','url'=>'https://example.com/budget/']
];
add_filter('pre_http_request', function($pre,$args,$request_url) use ($url,&$fake) {
    if ($request_url !== $url) return $pre;
    return ['headers'=>[],'body'=>wp_json_encode(['schema_version'=>2,'items'=>$fake]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
},10,3);
stpsync_test(strpos(do_shortcode('[stadtrat_sync]'),'keine ausgewählten Inhalte')!==false,'Ohne Auswahl keine Übernahme');
$received = stpsync_items();
stpsync_test(is_array($received) && count($received)===2,'Empfänger akzeptiert nur Anträge und Berichte');
update_option('stpsync_selection',['endpoint'=>$url,'keys'=>['antrag:41']],false);
$out = do_shortcode('[stadtrat_sync]');
stpsync_test(strpos($out,'Öffentlicher Antrag A')!==false && strpos($out,'Öffentlicher Bericht B')===false,'Shortcode zeigt nur vereinsseitig ausgewählten Eintrag');
$fake = array_values(array_filter($fake,function($i){return $i['id']!==41;}));
delete_transient('stpsync_v2_'.md5($url));
$out = do_shortcode('[stadtrat_sync]');
stpsync_test(strpos($out,'Öffentlicher Antrag A')===false && strpos($out,'Öffentlicher Bericht B')===false,'Nicht mehr öffentlich verfügbare Inhalte verschwinden; kein Ersatz durch ungewählten Inhalt');
update_option('stpsync_endpoint','https://example.org/wp-json/stadtrat/v1/inhalte');
stpsync_test(stpsync_selected_keys('https://example.org/wp-json/stadtrat/v1/inhalte')===[],'Quellenwechsel übernimmt keine Auswahl');
echo "ALLE EMPFÄNGERTESTS BESTANDEN\n";
