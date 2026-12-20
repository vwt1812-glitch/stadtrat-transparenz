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
$seat='Meine Sitze in den Ausschüssen erhalte ich über die politbande.';
$group='Als Einzelstadtrat arbeite ich mit Mitgliedern von politbande, Tierschutzpartei und Linke Liste in der internen Ausschussgemeinschaft zusammen. Fünf Stadtratsmitglieder nutzen gemeinsam ein Büro und erhalten zweckgebundene Mittel für ihre Stadtratsarbeit.';
$role='Die Stadt führt die Bunte AG nicht als reguläre, sondern als interne Ausschussgemeinschaft innerhalb der Verwaltung. Die Ausschusssitze selbst laufen über die politbande.';
$ag=stp_200_ag_intro(parse_blocks(stp_paragraph($seat).stp_paragraph($group).stp_paragraph($role).stp_paragraph('Meine eigene Ergänzung.')));
stp_200_test(substr_count($ag,'über die politbande')===1 && strpos($ag,'Fünf Stadtratsmitglieder')===false && strpos($ag,'interne Ausschussgemeinschaft')!==false && strpos($ag,'Meine eigene Ergänzung.')!==false,'AG-Erklärung ohne doppelte Aussagen, eigene Absätze bleiben erhalten');
$stock='Ein Standardabsatz.';
$nested='<!-- wp:group --><div class="wp-block-group">'.stp_paragraph($stock).stp_paragraph('Eigene Ergänzung.').'<!-- wp:paragraph --><p><strong>Ein Standardabsatz.</strong></p><!-- /wp:paragraph --></div><!-- /wp:group -->';
$pruned=serialize_blocks(stp_200_prune_stock_paragraphs(parse_blocks($nested),$stock));
stp_200_test(substr_count($pruned,$stock)===1 && strpos($pruned,'Eigene Ergänzung.')!==false && strpos($pruned,'<strong>')!==false,'Nur unveränderte Standardabsätze in Gruppen ausgeblendet');
stp_200_test(strpos(stp_200_budget(),'Aufwandsentschädigung')!==false,'Persönliche Entschädigung vorhanden');
stp_200_test(strpos(stp_render_expenses(true),'Aufwandsentschädigung')===false && strpos(stp_render_expenses(true),'Mein Anteil am Arbeitsbudget')===false,'Einzelbuchungen wiederholen die Budgetübersicht nicht');
stp_200_test($old===$snapshot(),'Keine Änderung an bestehenden Daten durch wiederholte Aktivierung');
WP_CLI::success('Design 2.0: Integrationstests bestanden.');
