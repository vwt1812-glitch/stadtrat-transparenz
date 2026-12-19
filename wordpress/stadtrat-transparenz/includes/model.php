<?php
defined('ABSPATH') || exit;

function stp_types() {
    return [
        'stp_antrag' => ['Anträge & Anfragen', 'Antrag / Anfrage', true, 'stadtratsantrag'],
        'stp_bericht' => ['Berichte & Aktuelles', 'Bericht', true, 'stadtratsbericht'],
        'stp_gremium' => ['Ausschüsse', 'Gremium', false, 'stadtratsgremium'],
        'stp_ausgabe' => ['Budget-Ausgaben', 'Ausgabe', false, 'stadtratsausgabe'],
    ];
}
function stp_register_types() {
    foreach (stp_types() as $key => $type) {
        [$plural, $singular, $public, $slug] = $type;
        $supports = ['title', 'revisions', 'author'];
        if ($key !== 'stp_ausgabe') $supports[] = 'editor';
        if ($key === 'stp_bericht') $supports = array_merge($supports, ['excerpt', 'thumbnail']);
        register_post_type($key, [
            'labels' => ['name' => $plural, 'singular_name' => $singular,
                'add_new_item' => $singular . ' hinzufügen', 'edit_item' => $singular . ' bearbeiten',
                'all_items' => $plural, 'add_new' => 'Neu hinzufügen', 'search_items' => $plural . ' suchen'],
            'public' => $public, 'publicly_queryable' => $public, 'show_ui' => true,
            'show_in_menu' => 'stp-dashboard', 'show_in_rest' => true,
            'exclude_from_search' => !$public, 'has_archive' => false,
            'rewrite' => $public ? ['slug' => $slug, 'with_front' => false] : false,
            'supports' => $supports, 'map_meta_cap' => true, 'capability_type' => 'post',
        ]);
    }
}
function stp_statuses() {
    return ['offen'=>'Offen', 'angenommen'=>'Angenommen', 'teilweise'=>'Teilweise angenommen',
        'abgelehnt'=>'Abgelehnt', 'gescheitert'=>'Gescheitert', 'nicht_uebernommen'=>'Nicht übernommen',
        'bericht'=>'Bericht der Verwaltung', 'zurueckgezogen'=>'Zurückgezogen', 'beantwortet'=>'Beantwortet'];
}
function stp_status($value) {
    return isset(stp_statuses()[$value]) ? $value : 'offen';
}
function stp_fields($type) {
    $text = 'text';
    $date = 'date';
    $area = 'textarea';
    $url = 'url';
    switch ($type) {
        case 'stp_antrag':
            return [
                'nummer'=>['Aktenzeichen (z. B. AN/198/2026)', $text],
                'datum'=>['Antragsdatum', $date],
                'art'=>['Art (Antrag, Anfrage, Änderungsantrag …)', $text],
                'gremium'=>['Gremium', $text],
                'mit'=>['Mitantragsteller', $text],
                'status'=>['Status', 'status'],
                'ergebnis'=>['Ergebnis (eigene Erläuterung)', $area],
                'links'=>['Dokumente & Quellen (pro Zeile: Bezeichnung | https://…)', 'links'],
            ];
        case 'stp_bericht':
            return [];
        case 'stp_gremium':
            return ['art'=>['Art (Ausschuss, Werkausschuss, Kommission)', $text],
                'muster'=>['Kalendermuster (regulärer Ausdruck; optional)', $text],
                'ris'=>['Link zum Ratsinformationssystem', $url]];
        case 'stp_ausgabe':
            return ['datum'=>['Ausgabedatum', $date], 'betrag'=>['Betrag in Euro (z. B. 12,50)', 'money'], 'kategorie'=>['Ausgabenkategorie (z. B. Personal, IT, Reisekosten)', $text]];
        default: return [];
    }
}
function stp_meta($id, $key, $default = '') {
    $value = get_post_meta($id, '_stp_' . $key, true);
    return $value === '' ? $default : $value;
}
function stp_set($id, $key, $value) {
    update_post_meta($id, '_stp_' . $key, wp_slash($value));
}
function stp_date($raw) {
    $raw = trim((string)$raw);
    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/D', $raw, $m)) $raw = "$m[3]-$m[2]-$m[1]";
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $raw, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return '';
    return $raw;
}
function stp_date_label($date) {
    $date = stp_date($date);
    return $date ? substr($date,8,2).'.'.substr($date,5,2).'.'.substr($date,0,4) : '';
}
// Intern in Cent rechnen, damit die Summe der Ausgaben keine Rundungsfehler enthält.
function stp_money_valid($raw) {
    return is_scalar($raw) && preg_match('/^\d{1,9}(?:[.,]\d{1,2})?$/D', trim((string)$raw));
}
function stp_cents($raw) {
    if (!stp_money_valid($raw)) return 0;
    return (int)round((float)str_replace(',', '.', trim((string)$raw)) * 100);
}
function stp_euro($cents) {
    return number_format(((int)$cents)/100, ((int)$cents % 100 === 0) ? 0 : 2, ',', '.') . ' €';
}
function stp_https($value) {
    if (!is_string($value)) return '';
    $url = esc_url_raw(trim($value), ['https']);
    return strtolower((string)wp_parse_url($url, PHP_URL_SCHEME)) === 'https' && wp_parse_url($url, PHP_URL_HOST) ? $url : '';
}
function stp_links($value) {
    $items = [];
    if (is_string($value)) {
        foreach (explode("\n", $value) as $line) {
            $parts = explode('|', $line, 2);
            if (count($parts) === 2) $items[] = ['label'=>$parts[0], 'url'=>$parts[1]];
        }
    } elseif (is_array($value)) $items = $value;
    $out = [];
    foreach (array_slice($items, 0, 100) as $item) {
        if (!is_array($item) || !($url = stp_https($item['url'] ?? ''))) continue;
        $out[] = ['label'=>sanitize_text_field($item['label'] ?? '') ?: 'Quelle', 'url'=>$url];
    }
    return $out;
}
function stp_clean($type, $raw) {
    switch ($type) {
        case 'date': return stp_date($raw);
        case 'money': return stp_cents($raw);
        case 'url': return stp_https($raw);
        case 'status': return stp_status($raw);
        case 'textarea': return sanitize_textarea_field($raw);
        case 'links': return stp_links($raw);
        default: return sanitize_text_field($raw);
    }
}
function stp_posts($type) {
    return get_posts([
        'post_type'=>$type, 'post_status'=>'publish', 'has_password'=>false,
        'numberposts'=>-1, 'orderby'=>'date', 'order'=>'DESC', 'suppress_filters'=>false,
    ]);
}
function stp_dated_posts($type) {
    $posts = stp_posts($type);
    usort($posts, function ($a, $b) {
        $by_date = strcmp(stp_meta($b->ID, 'datum'), stp_meta($a->ID, 'datum'));
        return $by_date ?: ($b->ID <=> $a->ID);
    });
    return $posts;
}
function stp_text($post) {
    return trim(wp_strip_all_tags(strip_shortcodes($post->post_content), false));
}
function stp_summary($post) {
    return wp_trim_words($post->post_excerpt ?: stp_text($post), 85);
}
function stp_budget() {
    $b=wp_parse_args(get_option('stp_budget', []), [
        'stand'=>'', 'seit'=>'', 'anspruch'=>0, 'anspruch_stand'=>'', 'entschaedigung'=>0,
        'ausgezahlt'=>0, 'text'=>'', 'geplant'=>'',
    ]);
    if (function_exists('stp_budget_legacy_copy')) $b['text']=stp_budget_legacy_copy($b['text']);
    return $b;
}
// One-time correction for the imported Lukas Küffner portal. Do not overwrite any
// differently entered monthly amount, recorded payment, expense or other editorial data.
function stp_maybe_update_budget_claim() {
    if (get_option('stp_budget_claim_161') || !get_option('stp_imported')) return;
    $b = get_option('stp_budget');
    if (!is_array($b)) return;
    if (isset($b['anspruch']) && (string)$b['anspruch']==='105000') {
        $b['anspruch']=100000;
        $b['anspruch_stand']='Dezember 2026';
    }
    if (($b['text']??'')==='Das Arbeitsbudget wurde mir noch nicht ausgezahlt. Sobald Geld fließt und ausgegeben wird, steht hier jede Ausgabe.')
        $b['text']='Die Auszahlungsangaben beziehen sich auf den angegebenen Stand.';
    update_option('stp_budget',$b,false);
    update_option('stp_budget_claim_161',true,false);
}
function stp_spent() {
    return array_sum(array_map(function ($post) { return (int)stp_meta($post->ID, 'betrag', 0); }, stp_posts('stp_ausgabe')));
}
