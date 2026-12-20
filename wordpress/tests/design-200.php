<?php
// Run against the disposable WordPress integration fixture AFTER integration.php.
function stp_200_test($condition,$name) {
    if (!$condition) WP_CLI::error($name);
    WP_CLI::log('OK: '.$name);
}
$map=stp_page_map(); $all=stp_public_content_items();
$snapshot=function() use($map) {
    $pages=[]; foreach ($map+stp_launch_page_map() as $id) $pages[$id]=[get_post_field('post_content',$id),get_post_status($id)];
    return [$pages,get_option('stp_budget'),get_option('stp_calendar'),stp_public_content_items(),stp_page_map(),stp_launch_page_map()];
};
$old=$snapshot();
stp_200_test(stp_200_enable()===true && stp_200_enabled(),'Layout aktiviert');
stp_200_test($old===$snapshot(),'Daten, Seiten, Kalender, Budget und RSS-Bestand unverändert');
stp_200_test(count(stp_200_dossiers())===4,'Vier Dossiers ohne neue Berichte');
$d=stp_find('stp_dossier','dossier-v200:offene-sitzungen');
$m=stp_find('stp_antrag','ris:AN/098/2026');
stp_200_test($d && $m && in_array($d,stp_200_related_ids($m),true),'Vorhandener RIS-Antrag verknüpft');
stp_200_test(strpos(stp_200_dossier_detail($d),'Chronik')!==false,'Chronik aus vorhandenen Anträgen');
wp_update_post(['ID'=>$d,'post_title'=>'Eigener Dossiertitel']);
stp_200_test(stp_200_enable()===true && get_the_title($d)==='Eigener Dossiertitel' && count(stp_200_dossiers())===4,'Wiederholte Aktivierung ändert keine Dossiers');
wp_update_post(['ID'=>$d,'post_status'=>'draft']);
stp_200_test(strpos(stp_200_backlinks($m),'Eigener Dossiertitel')===false,'Entwurfs-Dossier nicht öffentlich verknüpft');
wp_update_post(['ID'=>$d,'post_status'=>'publish']);
stp_200_test(strpos(stp_200_committees(),'Lukas Küffner · PIRATEN &amp; Humanisten e.V.')!==false,'Verein nur bei persönlicher Zugehörigkeit in Bunter AG');
stp_200_test(strpos(stp_200_budget(),'Aufwandsentschädigung')!==false,'Persönliche Entschädigung vorhanden');
stp_200_test($old===$snapshot(),'Keine Änderung an bestehenden Daten durch wiederholte Aktivierung');
WP_CLI::success('Design 2.0: Integrationstests bestanden.');
