<?php
defined('ABSPATH') || exit;

function stp_admin_menu() {
    add_menu_page('Stadtrat-Transparenz', 'Stadtrat', 'edit_posts', 'stp-dashboard', 'stp_dashboard', 'dashicons-building', 25);
    add_submenu_page('stp-dashboard', 'Übersicht', 'Übersicht', 'edit_posts', 'stp-dashboard', 'stp_dashboard');
    add_submenu_page('stp-dashboard', 'Kalenderfreigabe', 'Kalenderfreigabe', 'manage_options', 'stp-calendar-review', 'stp_calendar_review_screen');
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
    <p>Hier pflegt ihr die Inhalte. Nutzt <strong>Entwurf</strong> für interne Vorbereitung und <strong>Veröffentlichen</strong> für öffentliche Inhalte. Diese WordPress-Installation dient ausschließlich der Mandatsarbeit.</p>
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
    <?php if (stp_page_map()): ?>
        <h2>Portalseiten bearbeiten</h2>
        <ul><?php foreach (stp_page_specs() as $key=>$spec): $id=stp_page_map()[$key]??0; if (!$id || !current_user_can('edit_post',$id)) continue; ?>
            <li><a href="<?php echo esc_url(get_edit_post_link($id)); ?>"><?php echo esc_html($spec[0]); ?></a> · <?php echo esc_html(get_post_status_object(get_post_status($id))->label ?? '–'); ?></li>
        <?php endforeach; ?></ul>
        <?php if (current_user_can('manage_options') && get_option('stp_multipage_published') && !get_option('stp_editorial_ready')): ?>
        <h3>Persönliche Mandatswebsite erweitern</h3>
        <p>Ergänzt Stadtratsarbeit, Themen, Presse und Kontakt als eigene Seiten. Bestehende Seiten und Beiträge bleiben erhalten.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('stp_pages'); ?><input type="hidden" name="action" value="stp_pages"><input type="hidden" name="mode" value="editorial-create">
            <label><input type="checkbox" name="confirm" value="1" required> Zusätzliche Seiten als Entwürfe vorbereiten.</label>
            <?php submit_button('Seiten vorbereiten', 'secondary'); ?>
        </form>
        <?php if (count(array_intersect_key(stp_page_map(),stp_editorial_page_specs()))===count(stp_editorial_page_specs())): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('stp_pages'); ?><input type="hidden" name="action" value="stp_pages"><input type="hidden" name="mode" value="editorial-publish">
            <label><input type="checkbox" name="confirm" value="1" required> Entwürfe geprüft und zusätzliche Seiten veröffentlichen.</label>
            <?php submit_button('Zusätzliche Seiten veröffentlichen', 'primary'); ?>
        </form>
        <?php endif; endif; ?>
        <p>Themen und Beitragsformate im WordPress-Editor vergeben. Monatsberichte, Reden, Videos und Presse werden automatisch zugeordnet. Kontaktangaben einmal unter „Über mich“ im Abschnitt Kontakt pflegen.</p>
        <?php $previous=(int)get_option('stp_previous_portal_page'); if ($previous && current_user_can('edit_post',$previous)): ?>
            <p><a href="<?php echo esc_url(get_edit_post_link($previous)); ?>">Bisherige Startseite (unveränderte Sicherung)</a></p>
        <?php endif; ?>
        <?php if (current_user_can('manage_options') && !get_option('stp_multipage_published')): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('stp_pages'); ?><input type="hidden" name="action" value="stp_pages"><input type="hidden" name="mode" value="publish">
            <label><input type="checkbox" name="confirm" value="1" required> Ich habe die neuen Seiten geprüft und möchte sie veröffentlichen. War das alte Portal die Startseite, wird es ersetzt; die bisherige Seite bleibt als Entwurf erhalten.</label>
            <?php submit_button('Portalseiten veröffentlichen', 'primary'); ?>
        </form>
        <?php endif; ?>
    <?php elseif ($page_id && current_user_can('manage_options')): ?>
        <h2>Mehrseitiges Portal einrichten</h2>
        <p>Erstellt sechs editierbare Seiten als Entwürfe aus der bisherigen Seite. Die alte Seite, Beiträge und Einstellungen bleiben zunächst unverändert. Nach Prüfung kannst du alle Portalseiten veröffentlichen.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('stp_pages'); ?><input type="hidden" name="action" value="stp_pages"><input type="hidden" name="mode" value="create">
            <label><input type="checkbox" name="confirm" value="1" required> Seiten aus bisherigen Inhalten erstellen.</label>
            <?php submit_button('Mehrseitiges Portal vorbereiten', 'secondary'); ?>
        </form>
    <?php endif; ?>
    <?php if (current_user_can('manage_options')): ?>
    <h2>Livegang: Impressum, Datenschutz und Stellenausschreibung</h2>
    <p>Die Seiten sind im Blockeditor pflegbar. Vor einer öffentlichen Veröffentlichung die Angaben zum tatsächlichen Hosting, Tunnel, Log-Löschfristen, Auftragsverarbeitung und Datenschutz prüfen. Keine echten Bewerbungsdaten in WordPress hochladen.</p>
    <p><strong>Mandatsfinanzierung:</strong> Website, Hosting, Mitarbeiterzeit und Inhalte strikt von Vereins- und Privatangelegenheiten trennen. Sachliche kommunale Mandatsinformation veröffentlichen; keine Werbung, Vereinsorganisation oder Wahlkampfinhalte. Für Hosting und Personalkosten die Zweckbindung und Abrechnung vorab mit den Zentralen Diensten klären.</p>
    <?php $launch=stp_launch_page_map(); if ($launch): ?>
        <ul><?php foreach (stp_launch_specs() as $key=>[$title,$slug]): $id=$launch[$key]??0; if (!$id || !current_user_can('edit_post',$id)) continue; ?>
            <li><a href="<?php echo esc_url(get_edit_post_link($id)); ?>"><?php echo esc_html($title); ?> bearbeiten</a> · <?php echo esc_html(get_post_status_object(get_post_status($id))->label??'–'); ?>
            <?php if (get_post_status($id)==='draft'): ?> · <a href="<?php echo esc_url(get_preview_post_link($id)); ?>">Vorschau</a><?php endif; ?></li>
        <?php endforeach; ?></ul>
        <p>Alle Hinweise „VOR LIVEGANG:“ in der Datenschutzerklärung konkretisieren und nach Prüfung entfernen. Veröffentliche zuerst Impressum und Datenschutzerklärung; gegebenenfalls unter <a href="<?php echo esc_url(admin_url('options-privacy.php')); ?>">Einstellungen → Datenschutz</a> die richtige Seite auswählen. Danach kann die Stellenausschreibung veröffentlicht werden. Sie wird dann automatisch auf der Startseite und im Fußbereich verlinkt; bei Rücknahme des Angebots wieder auf Entwurf setzen.</p>
    <?php endif; ?>
    <?php if (count($launch)<count(stp_launch_specs())): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('stp_launch'); ?><input type="hidden" name="action" value="stp_launch">
            <label><input type="checkbox" name="confirm" value="1" required> Seiten als Entwürfe vorbereiten. Den ursprünglichen Standard-Kontaktlink in den aktiven Mandatsseiten auf die städtische E-Mail-Adresse umstellen.</label>
            <?php submit_button('Livegang-Seiten vorbereiten','secondary'); ?>
        </form>
    <?php endif; endif; ?>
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
    <?php if (current_user_can('manage_options')): ?>
    <h2>Öffentliche RSS-Feeds</h2>
    <p>Die Feeds enthalten ausschließlich bereits veröffentlichte Anträge und Berichte. Entwürfe, passwortgeschützte Inhalte, Kalender und Budget-Stammdaten sind ausgeschlossen. Sie stehen allen Interessierten ohne Anmeldung zur Verfügung.</p>
    <ul>
    <?php foreach (stp_feed_definitions() as $slug=>$feed): $url = get_feed_link($slug); ?>
        <li><strong><?php echo esc_html($feed['title']); ?>:</strong> <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($url); ?></a></li>
    <?php endforeach; ?>
    </ul>
    <p>Auch eine allgemeine schreibgeschützte <a href="<?php echo esc_url(rest_url('stadtrat/v1/inhalte')); ?>">JSON-Schnittstelle</a> steht zur Verfügung.</p>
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
        if (!stp_fields($type)) continue;
        add_meta_box('stp-details', 'Stadtrat – Angaben', 'stp_meta_box', $type, 'normal', 'high', ['__block_editor_compatible_meta_box'=>true]);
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
    <p>Nur öffentliche, geprüfte Angaben zum zweckgebundenen Arbeitsbudget von Lukas Küffner als Stadtrat eintragen, nicht zum Vereinsbudget. Den Stand des monatlichen Anspruchs und den Stand der Auszahlungen getrennt pflegen. Einzelne Ausgaben erfasst ihr separat unter Stadtrat → Budget-Ausgaben mit Datum, Betrag und optionaler Kategorie. Die Summe und Jahres-/Kategorieübersicht werden automatisch berechnet.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('stp_budget'); ?><input type="hidden" name="action" value="stp_budget">
    <table class="form-table"><tbody>
    <?php foreach (['stand'=>'Stand der Auszahlungsangaben','seit'=>'Budgetanspruch besteht seit','anspruch'=>'Mandatsbezogenes Arbeitsbudget monatlich (€)','anspruch_stand'=>'Stand des Monatsanspruchs','entschaedigung'=>'Aufwandsentschädigung monatlich (€)','ausgezahlt'=>'Bisher ausgezahlt (€)','text'=>'Erläuterung','geplant'=>'Geplante Verwendung'] as $key=>$label): ?>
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
    foreach (['stand','seit','text','geplant','anspruch','anspruch_stand','entschaedigung','ausgezahlt'] as $key) {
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

function stp_pages_action() {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stp_pages');
    if (empty($_POST['confirm'])) wp_die('Bitte Umstellung bestätigen.');
    $mode=isset($_POST['mode']) && is_string($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : '';
    switch ($mode) {
        case 'create': $result=stp_migrate_portal_pages(false); break;
        case 'publish': $result=stp_publish_portal_pages(); break;
        case 'editorial-create': $result=stp_prepare_editorial_pages(false); break;
        case 'editorial-publish': $result=stp_prepare_editorial_pages(true); break;
        default: $result=new WP_Error('stp_mode','Unbekannte Aktion.');
    }
    wp_safe_redirect(add_query_arg('stp_done',is_wp_error($result)?$result->get_error_message():$result,admin_url('admin.php?page=stp-dashboard'))); exit;
}

function stp_calendar_review_screen() {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    $approved=(array)get_option('stp_mandate_approved_events',[]);
    $events=array_filter(stp_events(null,false),function($event) {
        return !stp_council_event($event) && ($event['title']??'')!=='Interner Termin';
    });
    echo '<div class="wrap"><h1>Mandatskalender: Termine prüfen</h1>';
    stp_admin_notice();
    echo '<p>Bekannte Stadtrats- und Ausschusssitzungen erscheinen automatisch. Alle anderen importierten Termine bleiben verborgen, bis sie einzeln geprüft werden. Nur öffentliche, eindeutig mandatsbezogene Termine freigeben, keine Privat-, Vereins-, Partei- oder Wahlkampftermine. Geänderte Termine müssen erneut geprüft werden.</p>';
    if (!$events) { echo '<p>Keine weiteren anstehenden Termine zur Prüfung.</p></div>'; return; }
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('stp_calendar_review');
    echo '<input type="hidden" name="action" value="stp_calendar_review"><table class="widefat striped"><thead><tr><th>Öffentlich anzeigen</th><th>Termin</th><th>Datum</th></tr></thead><tbody>';
    foreach ($events as $event) {
        $key=stp_event_review_key($event);
        echo '<tr><td><input type="checkbox" name="approved[]" value="'.esc_attr($key).'" aria-label="'.esc_attr('Öffentlich anzeigen: '.$event['title']).'" '.checked(in_array($key,$approved,true),true,false).'></td><td>'.esc_html($event['title']).'</td><td>'.esc_html(stp_event_label($event)).'</td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Freigaben speichern');
    echo '</form></div>';
}
function stp_calendar_review_action() {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stp_calendar_review');
    $requested=isset($_POST['approved']) && is_array($_POST['approved'])?wp_unslash($_POST['approved']):[];
    $allowed=[];
    foreach (stp_events(null,false) as $event) {
        if (stp_council_event($event) || ($event['title']??'')==='Interner Termin') continue;
        $key=stp_event_review_key($event);
        if (in_array($key,$requested,true)) $allowed[]=$key;
    }
    update_option('stp_mandate_approved_events',array_values(array_unique($allowed)),false);
    wp_safe_redirect(add_query_arg('stp_done','Kalenderfreigaben gespeichert.',admin_url('admin.php?page=stp-calendar-review')));
    exit;
}
