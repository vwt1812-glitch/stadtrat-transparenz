<?php
/**
 * Plugin Name: Stadtrat-Synchronisation
 * Description: Vereinsseitige Auswahl und Anzeige bereits öffentlich zugänglicher Stadtratsinhalte. Kein Zugriff auf das Mandats-Backend, kein Rückschreiben.
 * Version: 1.1.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: PIRATEN & Humanisten e.V.
 */
defined('ABSPATH') || exit;

function stpsync_is_mandate_installation() {
    return defined('STP_DIR') || function_exists('stp_register_types');
}
function stpsync_can_manage() {
    return !stpsync_is_mandate_installation() && current_user_can('manage_options');
}
add_action('admin_notices', function () {
    if (stpsync_is_mandate_installation() && current_user_can('activate_plugins')) {
        echo '<div class="notice notice-error"><p>Stadtrat-Synchronisation ist hier gesperrt: Das Empfängerplugin gehört ausschließlich in die separate Vereinsinstallation. Bitte auf der Mandatsinstallation deaktivieren.</p></div>';
    }
});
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
    if (stpsync_is_mandate_installation()) return;
    register_setting('stpsync_settings','stpsync_endpoint',['type'=>'string','sanitize_callback'=>'stpsync_sanitize_endpoint','default'=>'']);
});
add_action('admin_menu', function () {
    if (stpsync_is_mandate_installation()) return;
    add_options_page('Stadtrat-Synchronisation','Stadtrat-Synchronisation','manage_options','stpsync','stpsync_settings_page');
});
add_action('update_option_stpsync_endpoint', function ($old, $new) {
    delete_transient('stpsync_v2_'.md5($old));
    delete_transient('stpsync_v2_'.md5($new));
    // IDs können sich zwischen Quellen überschneiden. Neue Quelle beginnt ohne Auswahl.
    if ($old !== $new) delete_option('stpsync_selection');
},10,2);
function stpsync_key($item) {
    $id = $item['id'] ?? null;
    $type = $item['type'] ?? '';
    if (!is_int($id) || $id < 1 || !in_array($type, ['antrag','bericht'], true)) return '';
    return $type.':'.$id;
}
function stpsync_selected_keys($endpoint) {
    $selection = get_option('stpsync_selection', []);
    if (!is_array($selection) || ($selection['endpoint'] ?? null) !== $endpoint || !is_array($selection['keys'] ?? null)) return [];
    return array_values(array_filter($selection['keys'], 'is_string'));
}
function stpsync_select_items($items, $keys) {
    if (!is_array($items) || !is_array($keys)) return [];
    return array_values(array_filter($items, function($item) use ($keys) {
        return is_array($item) && stpsync_key($item) !== '' && in_array(stpsync_key($item), $keys, true);
    }));
}
function stpsync_settings_page() {
    if (!stpsync_can_manage()) return;
    $url = get_option('stpsync_endpoint','');
    $items = $url ? stpsync_items() : [];
    $selected = stpsync_selected_keys($url);
    $last_page = is_array($items) ? max(1,(int)ceil(count($items)/100)) : 1;
    $page = max(1,min($last_page,absint($_GET['stpsync_page'] ?? 1)));
    $visible = is_array($items) ? array_slice($items,($page-1)*100,100) : [];
    ?>
    <div class="wrap"><h1>Stadtrat-Synchronisation – Vereinsredaktion</h1>
    <p>Diese Auswahl erfolgt ausschließlich auf der Vereinswebsite durch deren Administratoren. Die öffentliche Stadtratswebsite ist eine neutrale Datenquelle: keine Zugangsdaten, keine Freigabe durch Mandatsmitarbeitende, kein Rückschreiben und keine Budgetdaten.</p>
    <?php settings_errors(); ?>
    <?php if (isset($_GET['stpsync_status'])) echo '<p>'.esc_html(sanitize_text_field(wp_unslash($_GET['stpsync_status']))).'</p>'; ?>
    <h2>1. Öffentliche Datenquelle</h2>
    <form method="post" action="options.php">
    <?php settings_fields('stpsync_settings'); ?>
    <table class="form-table"><tr><th><label for="stpsync_endpoint">Öffentliche JSON-URL</label></th>
    <td><input class="large-text" type="url" id="stpsync_endpoint" name="stpsync_endpoint" value="<?php echo esc_attr($url); ?>">
      <p class="description">HTTPS-Adresse der öffentlichen Leseschnittstelle <code>stadtrat/v1/inhalte</code> (gegebenenfalls mit WordPress-REST-Queryparameter). Bei Änderung werden bestehende Auswahlen zurückgesetzt.</p></td></tr></table>
    <?php submit_button('Quelle speichern'); ?></form>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <?php wp_nonce_field('stpsync_refresh'); ?><input type="hidden" name="action" value="stpsync_refresh">
      <?php submit_button('Öffentliche Inhalte neu abrufen','secondary','submit',false); ?>
    </form>
    <h2>2. Vereinsseitige Inhaltsauswahl</h2>
    <p>Nur ausdrücklich auf dieser Seite ausgewählte, weiterhin öffentlich verfügbare Einträge werden angezeigt. Neue Veröffentlichungen der Mandatsseite erscheinen nie automatisch auf der Vereinswebsite.</p>
    <?php if (is_wp_error($items)): ?>
        <p>Der Abruf ist fehlgeschlagen: <?php echo esc_html($items->get_error_message()); ?>. Die gespeicherte Auswahl bleibt unverändert.</p>
    <?php elseif (!$items): ?>
        <p>Derzeit keine öffentlichen Anträge oder Berichte verfügbar. <?php echo $url ? 'Bitte die Datenquelle prüfen oder später erneut abrufen.' : 'Zuerst die Datenquelle speichern.'; ?></p>
    <?php else: ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('stpsync_select'); ?>
        <input type="hidden" name="action" value="stpsync_select">
        <input type="hidden" name="source_token" value="<?php echo esc_attr(hash('sha256',$url)); ?>">
        <table class="widefat striped" style="max-width:1100px">
          <thead><tr><th scope="col">Übernehmen</th><th scope="col">Öffentlicher Inhalt</th><th scope="col">Datum</th><th scope="col">Art / Status</th></tr></thead>
          <tbody>
          <?php foreach ($visible as $item): $key = stpsync_key($item); ?>
            <tr>
              <td><input type="hidden" name="shown[]" value="<?php echo esc_attr($key); ?>"><input type="checkbox" name="items[]" value="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr('Übernehmen: '.$item['title']); ?>" <?php checked(in_array($key,$selected,true)); ?>></td>
              <td><a href="<?php echo esc_url($item['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($item['title']); ?></a></td>
              <td><?php echo esc_html($item['date']); ?></td>
              <td><?php echo esc_html(($item['type']==='antrag'?'Antrag':'Bericht').($item['status']?' · '.$item['status']:'')); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php submit_button('Auswahl dieser Seite speichern'); ?>
    </form>
    <?php if ($last_page>1): ?>
      <p>Seite <?php echo esc_html($page); ?> von <?php echo esc_html($last_page); ?> · Auswahl auf anderen Seiten bleibt erhalten.
        <?php if ($page>1): ?><a href="<?php echo esc_url(add_query_arg('stpsync_page',$page-1,admin_url('options-general.php?page=stpsync'))); ?>">Zurück</a><?php endif; ?>
        <?php if ($page<$last_page): ?><a href="<?php echo esc_url(add_query_arg('stpsync_page',$page+1,admin_url('options-general.php?page=stpsync'))); ?>">Weiter</a><?php endif; ?>
      </p>
    <?php endif; ?>
    <?php endif; ?>
    <h2>3. Anzeige</h2>
    <ul><li><code>[stadtrat_sync]</code> – ausgewählte Berichte und Anträge</li><li><code>[stadtrat_sync typ="antrag" limit="10"]</code> – ausgewählte Anträge</li><li><code>[stadtrat_sync typ="bericht" limit="6"]</code> – ausgewählte Berichte</li></ul>
    <p>Der Abruf läuft serverseitig bei Bedarf und wird höchstens fünf Minuten zwischengespeichert (zusätzliche Seiten-/CDN-Caches separat beachten). Bei einer Störung wird nach Ablauf des Caches kein veralteter Inhalt angezeigt.</p>
    </div>
    <?php
}
function stpsync_admin_redirect($message) {
    wp_safe_redirect(add_query_arg('stpsync_status',$message,admin_url('options-general.php?page=stpsync'))); exit;
}
add_action('admin_post_stpsync_refresh', function () {
    if (!stpsync_can_manage()) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stpsync_refresh');
    delete_transient('stpsync_v2_'.md5(get_option('stpsync_endpoint','')));
    $data = stpsync_items();
    stpsync_admin_redirect(is_wp_error($data) ? 'Verbindungsfehler: '.$data->get_error_message() : count($data).' öffentliche Inhalte erfolgreich abgerufen.');
});
add_action('admin_post_stpsync_select', function () {
    if (!stpsync_can_manage()) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stpsync_select');
    $endpoint = get_option('stpsync_endpoint','');
    $token = isset($_POST['source_token']) && is_string($_POST['source_token']) ? sanitize_text_field(wp_unslash($_POST['source_token'])) : '';
    if (!$endpoint || !hash_equals(hash('sha256',$endpoint),$token)) stpsync_admin_redirect('Die Datenquelle wurde geändert. Bitte Auswahl erneut öffnen.');
    $items = stpsync_items();
    if (is_wp_error($items)) stpsync_admin_redirect('Abruf fehlgeschlagen. Auswahl nicht geändert.');
    $keys = isset($_POST['items']) && is_array($_POST['items']) ? wp_unslash($_POST['items']) : [];
    $keys = array_values(array_filter($keys,'is_string'));
    $shown = isset($_POST['shown']) && is_array($_POST['shown']) ? wp_unslash($_POST['shown']) : [];
    $shown = array_values(array_filter($shown,'is_string'));
    if (!$shown) stpsync_admin_redirect('Keine bearbeitete Auswahlseite übermittelt. Auswahl unverändert.');
    $available = array_map('stpsync_key',$items);
    $valid = array_values(array_intersect($keys,$shown,$available));
    $other = array_diff(stpsync_selected_keys($endpoint),$shown);
    $all = array_values(array_unique(array_merge($other,$valid)));
    update_option('stpsync_selection',['endpoint'=>$endpoint,'keys'=>$all],false);
    stpsync_admin_redirect(count(array_intersect($all,$available)).' öffentliche Inhalte für die Vereinswebsite ausgewählt.');
});
function stpsync_items() {
    $url = stpsync_https(get_option('stpsync_endpoint',''));
    if (!$url || !wp_http_validate_url($url)) return new WP_Error('stpsync_url','Keine gültige öffentliche JSON-URL eingerichtet.');
    $key = 'stpsync_v2_'.md5($url);
    $cached = get_transient($key);
    if (is_array($cached)) return $cached;
    $response = wp_safe_remote_get($url,['timeout'=>6,'redirection'=>0,'limit_response_size'=>2*1024*1024,
        'headers'=>['Accept'=>'application/json']]);
    if (is_wp_error($response)) return $response;
    if (wp_remote_retrieve_response_code($response)!==200) return new WP_Error('stpsync_http','HTTP '.wp_remote_retrieve_response_code($response));
    $data = json_decode(wp_remote_retrieve_body($response),true);
    if (($data['schema_version'] ?? null)!==2 || !is_array($data['items'] ?? null) || count($data['items'])>5000)
        return new WP_Error('stpsync_format','Unbekanntes Antwortformat. Bitte die neue öffentliche Leseschnittstelle verwenden.');
    $items = [];
    foreach ($data['items'] as $item) {
        if (!is_array($item) || stpsync_key($item)==='' || !($link=stpsync_https($item['url'] ?? ''))) continue;
        $safe = ['id'=>$item['id'],'url'=>$link,'type'=>$item['type']];
        foreach (['title','summary','date','status','result'] as $field)
            $safe[$field] = is_string($item[$field]??null) ? sanitize_textarea_field($item[$field]) : '';
        if ($safe['title']) $items[stpsync_key($safe)] = $safe;
    }
    $items = array_values($items);
    set_transient($key,$items,5*MINUTE_IN_SECONDS);
    return $items;
}
add_shortcode('stadtrat_sync', function ($atts) {
    if (stpsync_is_mandate_installation()) return '';
    $atts = shortcode_atts(['typ'=>'alle','limit'=>10],$atts,'stadtrat_sync');
    // Keine Auswahl bedeutet keinerlei Übernahme, auch bei einer neuen Veröffentlichung.
    $endpoint = get_option('stpsync_endpoint','');
    $selected = stpsync_selected_keys($endpoint);
    if (!$selected) return '<div class="stpsync"><p>Derzeit keine ausgewählten Inhalte.</p></div>';
    $items = stpsync_items();
    if (is_wp_error($items)) return '<div class="stpsync"><p>Stadtratsinhalte sind derzeit nicht verfügbar.</p></div>';
    $items = stpsync_select_items($items,$selected);
    $type = in_array($atts['typ'],['antrag','bericht'],true) ? $atts['typ'] : 'alle';
    $items = array_values(array_filter($items,function($item) use ($type){return $type==='alle'||$item['type']===$type;}));
    if (!$items) return '<div class="stpsync"><p>Derzeit keine ausgewählten Inhalte verfügbar.</p></div>';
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
