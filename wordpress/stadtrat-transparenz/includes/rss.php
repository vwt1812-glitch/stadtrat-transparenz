<?php
defined('ABSPATH') || exit;

/**
 * Allgemeine RSS-2.0-Feeds. Keine gesonderte Freigabe und kein Empfängerbezug.
 */
function stp_feed_definitions() {
    return [
        'antraege'=>['title'=>'Anträge und Anfragen', 'type'=>'antrag', 'description'=>'Öffentlich veröffentlichte Anträge und Anfragen aus der Stadtratsarbeit.'],
        'berichte'=>['title'=>'Berichte und Aktuelles', 'type'=>'bericht', 'description'=>'Öffentlich veröffentlichte Berichte aus der Stadtratsarbeit.'],
        'stadtratsarbeit'=>['title'=>'Stadtratsarbeit', 'type'=>null, 'description'=>'Öffentlich veröffentlichte Anträge, Anfragen und Berichte aus der Stadtratsarbeit.'],
    ];
}
function stp_register_feeds() {
    foreach (stp_feed_definitions() as $slug=>$definition) {
        add_feed($slug, function () use ($slug) { stp_send_rss($slug); });
    }
}
function stp_maybe_update_feed_rewrites() {
    // Aktivierung und Plugin-Updates benötigen genau einen Rewrite-Refresh.
    if (!current_user_can('manage_options') || get_option('stp_rss_rewrite_version') === '1') return;
    flush_rewrite_rules(false);
    update_option('stp_rss_rewrite_version', '1', false);
}
function stp_feed_discovery() {
    foreach (stp_feed_definitions() as $slug=>$definition) {
        echo '<link rel="alternate" type="application/rss+xml" title="'.esc_attr($definition['title']).'" href="'.esc_url(get_feed_link($slug)).'" />'."\n";
    }
}
function stp_rss_items($slug) {
    $definition = stp_feed_definitions()[$slug] ?? null;
    if (!$definition) return [];
    $items = array_filter(stp_public_content_items(), function ($item) use ($definition) {
        return $definition['type'] === null || $definition['type'] === $item['type'];
    });
    // RSS ist eine aktuelle Vorschau, kein Vollarchiv. JSON bleibt vollständig.
    return array_slice(array_values($items), 0, 50);
}
function stp_rss_xml($value) {
    // XML 1.0 verbietet bestimmte Steuerzeichen. Entitäten müssen wirklich XML-gültig sein.
    $value = wp_check_invalid_utf8((string)$value, true);
    $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
    return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function stp_rss_item_date($item) {
    // Bei Bestandsanträgen nicht das technische Importdatum als Antragsdatum ausgeben.
    if ($item['type'] === 'antrag' && stp_date($item['date'])) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', stp_date($item['date']), wp_timezone());
        if ($date) return gmdate(DATE_RSS, $date->getTimestamp());
    }
    $time = get_post_time('U', true, $item['id']);
    return $time !== false ? gmdate(DATE_RSS, (int)$time) : '';
}
function stp_rss_document($slug) {
    $definition = stp_feed_definitions()[$slug] ?? null;
    if (!$definition) return '';
    $items = stp_rss_items($slug);
    $site_title = get_bloginfo('name');
    $channel_title = $definition['title'].' – '.$site_title;
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'."\n";
    $xml .= '<title>'.stp_rss_xml($channel_title).'</title>'."\n";
    $xml .= '<link>'.stp_rss_xml(home_url('/')).'</link>'."\n";
    $xml .= '<description>'.stp_rss_xml($definition['description']).'</description>'."\n";
    $xml .= '<language>'.stp_rss_xml(get_bloginfo('language')).'</language>'."\n";
    $xml .= '<atom:link href="'.stp_rss_xml(get_feed_link($slug)).'" rel="self" type="application/rss+xml" />'."\n";
    $last = 0;
    foreach ($items as $item) {
        $modified = strtotime($item['modified_gmt']);
        if ($modified !== false) $last = max($last, $modified);
    }
    if ($last) $xml .= '<lastBuildDate>'.gmdate(DATE_RSS,$last).'</lastBuildDate>'."\n";
    foreach ($items as $item) {
        $description = wp_strip_all_tags($item['summary']);
        if ($item['type'] === 'antrag') {
            $description = 'Status: '.$item['status'].($description !== '' ? ' – '.$description : '');
            if ($item['result'] !== '') $description .= ' Ergebnis: '.wp_strip_all_tags($item['result']);
        }
        // GUID nicht von Änderungsdatum oder Slug abhängig machen.
        $guid = get_the_guid($item['id']) ?: $item['url'];
        $xml .= "<item>\n";
        $xml .= '<title>'.stp_rss_xml($item['title']).'</title>'."\n";
        $xml .= '<link>'.stp_rss_xml($item['url']).'</link>'."\n";
        $xml .= '<guid isPermaLink="false">'.stp_rss_xml($guid).'</guid>'."\n";
        $xml .= '<category>'.($item['type']==='antrag'?'Anträge und Anfragen':'Berichte').'</category>'."\n";
        $pub_date = stp_rss_item_date($item);
        if ($pub_date !== '') $xml .= '<pubDate>'.$pub_date.'</pubDate>'."\n";
        $xml .= '<description>'.stp_rss_xml($description).'</description>'."\n";
        $xml .= "</item>\n";
    }
    return $xml."</channel></rss>\n";
}
function stp_send_rss($slug) {
    if (!headers_sent()) {
        header('Content-Type: application/rss+xml; charset=UTF-8');
        // Keine alten Veröffentlichungszustände serverseitig zwischenspeichern.
        header('Cache-Control: no-store, max-age=0');
    }
    echo stp_rss_document($slug);
}
