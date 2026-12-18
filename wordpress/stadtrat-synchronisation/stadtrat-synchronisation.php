<?php
/**
 * Plugin Name: Stadtrat-Synchronisation
 * Description: Zeigt ausdrücklich freigegebene Stadtratsinhalte auf der Vereinswebsite an. Einseitig, ohne API-Schlüssel und ohne doppelte Redaktion.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: PIRATEN & Humanisten e.V.
 */
defined('ABSPATH') || exit;

function stpsync_https($value) {
    if (!is_string($value)) return '';
    $url = esc_url_raw(trim($value), ['https']);
    return strtolower((string)wp_parse_url($url, PHP_URL_SCHEME)) === 'https' && wp_parse_url($url, PHP_URL_HOST) ? $url : '';
}
function stpsync_sanitize_endpoint($value) {
    if ($value === '') return '';
    $url = stpsync_https($value);
    if (!$url || !wp_http_validate_url($url)) {
        add_settings_error('stpsync_endpoint','stpsync_url','Bitte einen gültigen öffentlichen HTTPS-Endpunkt eingeben.');
        return get_option('stpsync_endpoint', '');
    }
    return $url;
}
add_action('admin_init', function () {
    register_setting('stpsync_settings','stpsync_endpoint',['type'=>'string','sanitize_callback'=>'stpsync_sanitize_endpoint','default'=>'']);
});
add_action('admin_menu', function () {
    add_options_page('Stadtrat-Synchronisation','Stadtrat-Synchronisation','manage_options','stpsync','stpsync_settings_page');
});
add_action('update_option_stpsync_endpoint', function ($old, $new) {
    delete_transient('stpsync_'.md5($old));
    delete_transient('stpsync_'.md5($new));
},10,2);
function stpsync_settings_page() {
    if (!current_user_can('manage_options')) return;
    ?>
    <div class="wrap"><h1>Stadtrat-Synchronisation</h1>
    <p>Die Stadtratsseite bleibt die einzige Quelle. Dieses Plugin zeigt aktuelle Freigaben automatisch an, ohne Beiträge zu duplizieren oder bestehende Inhalte zu ändern.</p>
    <form method="post" action="options.php">
    <?php settings_fields('stpsync_settings'); ?>
    <table class="form-table"><tr><th><label for="stpsync_endpoint">Freigabe-URL</label></th>
    <td><input class="large-text" type="url" id="stpsync_endpoint" name="stpsync_endpoint" value="<?php echo esc_attr(get_option('stpsync_endpoint','')); ?>">
      <p class="description">Den konkreten Link im Dashboard der Stadtratsseite kopieren.</p></td></tr></table>
    <?php submit_button(); ?></form>
    <p>In einer Seite oder einem Beitrag einen Shortcode-Block ergänzen:</p>
    <ul><li><code>[stadtrat_sync]</code> – Berichte und Anträge</li><li><code>[stadtrat_sync typ="antrag" limit="10"]</code> – nur Anträge</li><li><code>[stadtrat_sync typ="bericht" limit="6"]</code> – nur Berichte</li></ul>
    <p>Der Abruf läuft serverseitig bei Bedarf und wird höchstens fünf Minuten zwischengespeichert. Bei einer Störung wird nach Ablauf des Caches kein veralteter Inhalt angezeigt.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <?php wp_nonce_field('stpsync_refresh'); ?><input type="hidden" name="action" value="stpsync_refresh">
      <?php submit_button('Cache leeren und Verbindung prüfen','secondary','submit',false); ?>
    </form>
    <?php if (isset($_GET['stpsync_status'])) echo '<p>'.esc_html(sanitize_text_field(wp_unslash($_GET['stpsync_status']))).'</p>'; ?>
    </div>
    <?php
}
add_action('admin_post_stpsync_refresh', function () {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stpsync_refresh');
    delete_transient('stpsync_'.md5(get_option('stpsync_endpoint','')));
    $data = stpsync_items();
    $message = is_wp_error($data) ? 'Verbindungsfehler: '.$data->get_error_message() : count($data).' Freigaben erfolgreich abgerufen.';
    wp_safe_redirect(add_query_arg('stpsync_status',$message,admin_url('options-general.php?page=stpsync'))); exit;
});
function stpsync_items() {
    $url = stpsync_https(get_option('stpsync_endpoint',''));
    if (!$url || !wp_http_validate_url($url)) return new WP_Error('stpsync_url','Keine gültige Freigabe-URL eingerichtet.');
    $key = 'stpsync_'.md5($url);
    $cached = get_transient($key);
    if (is_array($cached)) return $cached;
    $response = wp_safe_remote_get($url,['timeout'=>6,'redirection'=>0,'limit_response_size'=>2*1024*1024,
        'headers'=>['Accept'=>'application/json']]);
    if (is_wp_error($response)) return $response;
    if (wp_remote_retrieve_response_code($response)!==200) return new WP_Error('stpsync_http','HTTP '.wp_remote_retrieve_response_code($response));
    $data = json_decode(wp_remote_retrieve_body($response),true);
    if (($data['schema_version'] ?? null)!==1 || !is_array($data['items'] ?? null) || count($data['items'])>5000)
        return new WP_Error('stpsync_format','Unbekanntes Antwortformat.');
    $items = [];
    foreach ($data['items'] as $item) {
        if (!is_array($item) || !in_array($item['type'] ?? null,['antrag','bericht'],true) ||
            !($link=stpsync_https($item['url'] ?? ''))) continue;
        $safe = ['url'=>$link,'type'=>$item['type']];
        foreach (['title','summary','date','status','result'] as $field)
            $safe[$field] = is_string($item[$field]??null) ? sanitize_textarea_field($item[$field]) : '';
        if ($safe['title']) $items[] = $safe;
    }
    set_transient($key,$items,5*MINUTE_IN_SECONDS);
    return $items;
}
add_shortcode('stadtrat_sync', function ($atts) {
    $atts = shortcode_atts(['typ'=>'alle','limit'=>10],$atts,'stadtrat_sync');
    $items = stpsync_items();
    if (is_wp_error($items)) return '<div class="stpsync"><p>Stadtratsinhalte sind derzeit nicht verfügbar.</p></div>';
    $type = in_array($atts['typ'],['antrag','bericht'],true) ? $atts['typ'] : 'alle';
    $items = array_values(array_filter($items,function($item) use ($type){return $type==='alle'||$item['type']===$type;}));
    if (!$items) return '<div class="stpsync"><p>Derzeit keine freigegebenen Inhalte.</p></div>';
    $out = '<div class="stpsync">';
    foreach (array_slice($items,0,max(1,min(100,(int)$atts['limit']))) as $item) {
        $meta = implode(' · ',array_filter([$item['type']==='antrag'?'Antrag':'Bericht',$item['date'],$item['status']]));
        $out .= '<article class="stpsync-item"><small>'.esc_html($meta).'</small><h3><a href="'.esc_url($item['url']).'">'.esc_html($item['title']).'</a></h3>'.
            ($item['summary']?'<p>'.nl2br(esc_html($item['summary'])).'</p>':'').
            ($item['result']?'<p><strong>Ergebnis:</strong> '.nl2br(esc_html($item['result'])).'</p>':'').
            '<p><a href="'.esc_url($item['url']).'">Auf der Transparenzplattform lesen →</a></p></article>';
    }
    return $out.'</div>';
});
