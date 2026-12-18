<?php
defined('ABSPATH') || exit;

function stp_admin_menu() {
    add_menu_page('Stadtrat-Transparenz', 'Stadtrat', 'edit_posts', 'stp-dashboard', 'stp_dashboard', 'dashicons-building', 25);
    add_submenu_page('stp-dashboard', 'Übersicht', 'Übersicht', 'edit_posts', 'stp-dashboard', 'stp_dashboard');
    add_submenu_page('stp-dashboard', 'Budget-Stammdaten', 'Budget-Stammdaten', 'edit_others_posts', 'stp-budget', 'stp_budget_screen');
}
function stp_admin_notice() {
    if (isset($_GET['stp_done'])) {
        $message = sanitize_text_field(wp_unslash($_GET['stp_done']));
        echo '<div class="notice notice-info is-dismissible"><p>' . esc_html($message) . '</p></div>';
    }
}
function stp_dashboard() {
    if (!current_user_can('edit_posts')) return;
    $page_id = (int)get_option('stp_portal_page');
    $log = get_option('stp_sync_log', []);
    $calendar = get_option('stp_calendar', []);
    ?>
    <div class="wrap"><h1>Stadtrat-Transparenz</h1>
    <?php stp_admin_notice(); ?>
    <p>Hier pflegt ihr die Inhalte. Nutzt <strong>Entwurf</strong> für interne Vorbereitung und <strong>Veröffentlichen</strong> für öffentliche Inhalte. Freigaben für die Vereinswebsite sind separat.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px;max-width:1100px">
    <?php foreach (stp_types() as $key => $type): $counts = wp_count_posts($key); ?>
        <div class="card" style="margin:0"><h2><?php echo esc_html($type[0]); ?></h2>
        <p><?php echo esc_html((int)$counts->publish); ?> veröffentlicht · <?php echo esc_html((int)$counts->draft); ?> Entwürfe</p>
        <p><a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type='.$key)); ?>">Neu hinzufügen</a>
        <a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type='.$key)); ?>">Alle ansehen</a></p></div>
    <?php endforeach; ?>
    </div>
    <h2>Startseite</h2>
    <?php if ($page_id && get_post($page_id)): ?>
    <p><a class="button" href="<?php echo esc_url(get_edit_post_link($page_id)); ?>">Transparenzseite im Block-Editor bearbeiten</a></p>
    <?php else: ?><p>Noch keine Startseite importiert.</p><?php endif; ?>
    <h2>Automatische Aktualisierung</h2>
    <p>GitHub erzeugt wie bisher die öffentlichen Kalender- und RIS-Daten. WordPress übernimmt stündlich deren letzten Stand. Neue gefundene Anträge werden Entwürfe; bestehende redaktionelle Angaben bleiben erhalten.</p>
    <ul><li>Kalender: <?php echo esc_html($log['calendar'] ?? 'Noch nicht abgerufen'); ?> · Datenstand: <?php echo esc_html($calendar['updated'] ?? '–'); ?></li>
    <li>Anträge: <?php echo esc_html($log['motions'] ?? 'Noch nicht abgerufen'); ?></li></ul>
    <?php if (current_user_can('edit_others_posts')): ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('stp_sync'); ?><input type="hidden" name="action" value="stp_sync">
        <?php submit_button('Jetzt abgleichen', 'secondary', 'submit', false); ?>
    </form>
    <?php endif; ?>
    <h2>Vereinswebsite</h2>
    <p>Nur veröffentlichte und ausdrücklich freigegebene Anträge und Berichte werden über diese Schnittstelle geteilt. Entwürfe, passwortgeschützte Inhalte, Kalender und Budget sind ausgeschlossen.</p>
    <p><code><?php echo esc_html(rest_url('stadtrat/v1/freigaben')); ?></code></p>
    <p>Auf der Vereinswebsite das separate Plugin „Stadtrat-Synchronisation“ installieren, diese URL eintragen und dort <code>[stadtrat_sync]</code> platzieren.</p>
    <?php if (current_user_can('manage_options')): ?>
    <h2>Einrichtung / Migration</h2>
    <p>Importiert das mitgelieferte Abbild des bisherigen Hauptbranches: Anträge und Gremien sowie Budgetdaten und Kalenderstand. Bereits öffentliche Einträge werden veröffentlicht, Homepage und Impressum bleiben Entwürfe. Vorhandene Inhalte und Einstellungen werden nicht ersetzt; eure aktuelle Homepage bleibt bestehen.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
       <?php wp_nonce_field('stp_setup'); ?><input type="hidden" name="action" value="stp_setup">
       <label><input type="checkbox" name="confirm" value="1" required> Ich möchte die vorhandenen öffentlichen Daten in diese WordPress-Installation importieren.</label>
       <?php submit_button('Bestand übernehmen und Startseite anlegen'); ?>
    </form>
    <p>Vor dem Livegang: Datenschutzerklärung an den neuen Hoster und eure WordPress-Konfiguration anpassen, Impressum prüfen und Seiten veröffentlichen. Danach ggf. unter Einstellungen → Lesen die neue Startseite auswählen.</p>
    <?php endif; ?>
    <h2>Einzelne Bereiche einbinden</h2>
    <p><code>[stadtrat_antraege]</code> · <code>[stadtrat_ausschuesse]</code> · <code>[stadtrat_termine]</code> · <code>[stadtrat_budget]</code> · <code>[stadtrat_ueberblick]</code> · <code>[stadtrat_sprechstunde]</code> · <code>[stadtrat_berichte]</code></p>
    </div>
    <?php
}
function stp_metaboxes() {
    foreach (stp_types() as $type => $_) {
        add_meta_box('stp-details', 'Stadtrat – Angaben & Freigabe', 'stp_meta_box', $type, 'normal', 'high', ['__block_editor_compatible_meta_box'=>true]);
    }
}
function stp_meta_box($post) {
    wp_nonce_field('stp_meta_'.$post->ID, 'stp_meta_nonce');
    echo '<p>Titel und Inhalt pflegt ihr oben im Editor. Die folgenden Felder ergänzen die strukturierte Darstellung.</p>';
    foreach (stp_fields($post->post_type) as $key => [$label, $type]) {
        $value = stp_meta($post->ID, $key, $type === 'links' ? [] : '');
        $name = 'stp_field['.$key.']';
        echo '<p><label for="stp-'.esc_attr($key).'"><strong>'.esc_html($label).'</strong></label><br>';
        if ($type === 'status') {
            echo '<select name="'.esc_attr($name).'" id="stp-'.esc_attr($key).'">';
            foreach (stp_statuses() as $status=>$text) echo '<option value="'.esc_attr($status).'" '.selected(stp_status($value), $status, false).'>'.esc_html($text).'</option>';
            echo '</select>';
        } elseif ($type === 'checkbox') {
            echo '<input type="hidden" name="'.esc_attr($name).'" value="0"><label><input type="checkbox" id="stp-'.esc_attr($key).'" name="'.esc_attr($name).'" value="1" '.checked($value, '1', false).'> Ja, diesen Eintrag nach Veröffentlichung teilen.</label>';
        } elseif ($type === 'links' || $type === 'textarea') {
            if ($type === 'links') $value = implode("\n", array_map(function ($item) {return $item['label'].' | '.$item['url'];}, (array)$value));
            echo '<textarea class="large-text" rows="4" name="'.esc_attr($name).'" id="stp-'.esc_attr($key).'">'.esc_textarea($value).'</textarea>';
        } else {
            if ($type === 'money') $value = $value === '' ? '' : number_format((int)$value/100, 2, ',', '');
            $input = in_array($type, ['date','url'], true) ? $type : 'text';
            echo '<input class="regular-text" type="'.esc_attr($input).'" name="'.esc_attr($name).'" id="stp-'.esc_attr($key).'" value="'.esc_attr($value).'"'.($type==='money'?' required pattern="[0-9]+([.,][0-9]{1,2})?" inputmode="decimal"':''). '>';
        }
        echo '</p>';
    }
    if ($post->post_type === 'stp_antrag') {
        echo '<h4>Automatisch aus dem RIS (nur lesbar)</h4>';
        echo '<p>RIS-ID: '.esc_html(stp_meta($post->ID, 'kagnr', '–')).'</p>';
        foreach ((array)stp_meta($post->ID, 'beratungen', []) as $row) {
            echo '<p>'.esc_html(implode(' · ', array_filter([$row['datum']??'', $row['gremium']??'', $row['beschluss']??'', $row['abstimmung']??'']))).'</p>';
        }
    }
}
function stp_save_meta($id, $post) {
    if (!isset(stp_types()[$post->post_type]) || wp_is_post_revision($id) || wp_is_post_autosave($id) ||
        !isset($_POST['stp_meta_nonce'], $_POST['stp_field']) || !is_array($_POST['stp_field']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['stp_meta_nonce'])), 'stp_meta_'.$id) ||
        !current_user_can('edit_post', $id)) return;
    $values = wp_unslash($_POST['stp_field']);
    foreach (stp_fields($post->post_type) as $key=>[$label,$type]) {
        $raw = $values[$key] ?? '';
        if (!is_scalar($raw)) continue;
        if ($type === 'money' && !stp_money_valid($raw)) continue;
        stp_set($id, $key, stp_clean($type, $raw));
    }
}
function stp_budget_screen() {
    if (!current_user_can('edit_others_posts')) return;
    $b = stp_budget();
    ?>
    <div class="wrap"><h1>Budget-Stammdaten</h1><?php stp_admin_notice(); ?>
    <p>Nur öffentliche, geprüfte Angaben eintragen. Einzelne Ausgaben erfasst ihr separat unter Stadtrat → Budget-Ausgaben. Ihre Summe wird automatisch errechnet.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('stp_budget'); ?><input type="hidden" name="action" value="stp_budget">
    <table class="form-table"><tbody>
    <?php foreach (['stand'=>'Stand (z. B. Dezember 2026)','seit'=>'Seit','anspruch'=>'Arbeitsbudget monatlich (€)','entschaedigung'=>'Aufwandsentschädigung monatlich (€)','ausgezahlt'=>'Bisher ausgezahlt (€)','text'=>'Erläuterung','geplant'=>'Geplante Verwendung'] as $key=>$label): ?>
      <tr><th><label for="stp-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
      <td><input class="regular-text" name="<?php echo esc_attr($key); ?>" id="stp-<?php echo esc_attr($key); ?>" value="<?php echo esc_attr(in_array($key,['anspruch','entschaedigung','ausgezahlt'],true)?number_format($b[$key]/100,2,',',''):$b[$key]); ?>"></td></tr>
    <?php endforeach; ?>
    <tr><th>Bisher ausgegeben</th><td><?php echo esc_html(stp_euro(stp_spent())); ?> (aus veröffentlichten Ausgaben)</td></tr>
    </tbody></table><?php submit_button(); ?></form></div>
    <?php
}
function stp_budget_action() {
    if (!current_user_can('edit_others_posts')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stp_budget');
    $data = [];
    foreach (['stand','seit','text','geplant','anspruch','entschaedigung','ausgezahlt'] as $key) {
        $v = isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        if (in_array($key,['anspruch','entschaedigung','ausgezahlt'],true) && !stp_money_valid($v)) {
            wp_safe_redirect(add_query_arg('stp_done', 'Ungültiger Betrag: Bitte ohne Tausendertrennzeichen eingeben. Nichts gespeichert.', admin_url('admin.php?page=stp-budget'))); exit;
        }
        $data[$key] = in_array($key,['anspruch','entschaedigung','ausgezahlt'],true) ? stp_cents($v) : sanitize_text_field($v);
    }
    update_option('stp_budget', $data, false);
    wp_safe_redirect(add_query_arg('stp_done', 'Budget gespeichert.', admin_url('admin.php?page=stp-budget'))); exit;
}
function stp_setup_action() {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stp_setup');
    if (empty($_POST['confirm'])) wp_die('Bitte Import bestätigen.');
    $message = stp_initial_import();
    wp_safe_redirect(add_query_arg('stp_done', $message, admin_url('admin.php?page=stp-dashboard'))); exit;
}
function stp_sync_action() {
    if (!current_user_can('edit_others_posts')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stp_sync');
    stp_refresh_sources();
    wp_safe_redirect(add_query_arg('stp_done', 'Abgleich beendet. Einzelstatus siehe unten.', admin_url('admin.php?page=stp-dashboard'))); exit;
}
