<?php
defined('ABSPATH') || exit;
const STP_SOURCE = 'https://raw.githubusercontent.com/vwt1812-glitch/stadtrat-transparenz/main/data/';

function stp_seed($file) {
    $path = STP_DIR.'seed/'.$file.'.json';
    return is_readable($path) ? json_decode(file_get_contents($path), true) : null;
}
function stp_find($type, $key) {
    $ids = get_posts(['post_type'=>$type, 'post_status'=>array_values(get_post_stati()), 'numberposts'=>1,
        'fields'=>'ids', 'meta_key'=>'_stp_source_key', 'meta_value'=>$key, 'suppress_filters'=>true]);
    return $ids ? (int)$ids[0] : 0;
}
function stp_insert($type, $key, $title, $content, $status, $fields) {
    $id = stp_find($type, $key);
    if ($id) return $id;
    $meta = ['_stp_source_key'=>$key];
    foreach ($fields as $k=>$v) $meta['_stp_'.$k] = $v;
    return wp_insert_post(wp_slash([
        'post_type'=>$type, 'post_title'=>$title, 'post_content'=>$content, 'post_status'=>$status,
        'meta_input'=>$meta, 'comment_status'=>'closed', 'ping_status'=>'closed',
    ]), true);
}
function stp_beratungen($rows) {
    $out = [];
    if (!is_array($rows)) return $out;
    foreach (array_slice($rows, 0, 100) as $row) {
        if (!is_array($row)) continue;
        $item = [];
        foreach (['datum','gremium','top','beschluss','abstimmung'] as $key) $item[$key] = sanitize_text_field($row[$key] ?? '');
        $item['url'] = stp_https($row['url'] ?? '');
        $out[] = $item;
    }
    return $out;
}
function stp_import_motions($data, $initial = false) {
    if (!is_array($data['antraege'] ?? null) || count($data['antraege']) > 5000) return new WP_Error('stp_data','Ungültige Antragsdaten.');
    $new = 0; $updated = 0; $errors = 0;
    foreach ($data['antraege'] as $a) {
        if (!is_array($a) || !is_string($a['nummer'] ?? null) || !is_string($a['titel'] ?? null)) { $errors++; continue; }
        $nr = sanitize_text_field($a['nummer']);
        if (!$nr || !$a['titel']) { $errors++; continue; }
        $key = 'ris:'.$nr;
        $id = stp_find('stp_antrag', $key);
        // Handeinträge mit gleichem Aktenzeichen ebenfalls erkennen.
        if (!$id) {
            $matching = get_posts(['post_type'=>'stp_antrag','post_status'=>array_values(get_post_stati()),'numberposts'=>1,
                'fields'=>'ids','meta_key'=>'_stp_nummer','meta_value'=>$nr,'suppress_filters'=>true]);
            if ($matching) { $id=(int)$matching[0]; stp_set($id, 'source_key', $key); }
        }
        $automatic = ['kagnr'=>sanitize_text_field($a['kagnr'] ?? ''), 'beratungen'=>stp_beratungen($a['beratungen'] ?? [])];
        if ($id) {
            if (get_post_status($id) !== 'trash') {
                if ($automatic['kagnr']) stp_set($id, 'kagnr', $automatic['kagnr']);
                if (array_key_exists('beratungen', $a)) stp_set($id, 'beratungen', $automatic['beratungen']);
                $updated++;
            }
            continue;
        }
        $fields = array_merge($automatic, ['nummer'=>$nr]);
        foreach (stp_fields('stp_antrag') as $k=>[$label,$type]) {
            if (isset($fields[$k])) continue;
            $fields[$k] = stp_clean($type, $a[$k] ?? '');
        }
        $id = stp_insert('stp_antrag', $key, sanitize_text_field($a['titel']),
            stp_paragraph(sanitize_textarea_field($a['zusammenfassung'] ?? '')),
            $initial ? 'publish' : 'draft', $fields);
        if (is_wp_error($id) || !$id) $errors++; else $new++;
    }
    return ['new'=>$new, 'updated'=>$updated, 'errors'=>$errors];
}
function stp_event_date($raw, $allday) {
    if (!is_string($raw)) return '';
    if ($allday) return stp_date($raw);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $raw)) return '';
    try { return (new DateTimeImmutable($raw))->format(DATE_ATOM); } catch (Exception $e) { return ''; }
}
function stp_calendar_data($data) {
    if (!is_array($data['events'] ?? null) || count($data['events']) > 1000) return new WP_Error('stp_data', 'Ungültige Kalenderdaten.');
    $events = [];
    foreach ($data['events'] as $item) {
        if (!is_array($item) || !isset($item['allDay']) || !is_bool($item['allDay'])) return new WP_Error('stp_data', 'Ungültiger Kalendereintrag.');
        $all = $item['allDay'];
        $start = stp_event_date($item['start'] ?? '', $all);
        $end = empty($item['end']) ? '' : stp_event_date($item['end'], $all);
        if (!$start || (!empty($item['end']) && !$end)) return new WP_Error('stp_data','Ungültiges Termindatum.');
        $title = sanitize_text_field($item['title'] ?? '') ?: 'Termin';
        $private = in_array(strtoupper((string)($item['class'] ?? '')), ['PRIVATE','CONFIDENTIAL'],true) || $title === 'Interner Termin';
        $events[] = ['title'=>$private?'Interner Termin':$title, 'location'=>$private?'':sanitize_text_field($item['location'] ?? ''),
            'start'=>$start, 'end'=>$end, 'allDay'=>$all];
    }
    return ['updated'=>sanitize_text_field($data['updated'] ?? ''), 'events'=>$events];
}
function stp_remote_json($name) {
    $response = wp_safe_remote_get(STP_SOURCE.$name.'.json', [
        'timeout'=>12, 'redirection'=>0, 'limit_response_size'=>2*1024*1024, 'headers'=>['Accept'=>'application/json'],
    ]);
    if (is_wp_error($response)) return $response;
    if (wp_remote_retrieve_response_code($response) !== 200) return new WP_Error('stp_http','HTTP '.wp_remote_retrieve_response_code($response));
    $data = json_decode(wp_remote_retrieve_body($response), true);
    return is_array($data) ? $data : new WP_Error('stp_json','Ungültige JSON-Antwort.');
}
function stp_lock() {
    // Atomare Option; TTL erlaubt Erholung nach abgebrochenem PHP-Prozess.
    $existing = get_option('stp_import_lock', 0);
    if ($existing && (int)$existing < time()-900) delete_option('stp_import_lock');
    return add_option('stp_import_lock', time(), '', false);
}
function stp_refresh_sources() {
    if (!get_option('stp_imported') || !stp_lock()) return;
    try {
        $now = wp_date('d.m.Y H:i');
        $calendar = stp_remote_json('termine');
        if (!is_wp_error($calendar)) $calendar = stp_calendar_data($calendar);
        $log = ['calendar'=>$now.' – '];
        if (is_wp_error($calendar)) $log['calendar'] .= 'Fehler: '.$calendar->get_error_message().'; letzter Stand bleibt erhalten.';
        else { update_option('stp_calendar', $calendar, false); $log['calendar'] .= count($calendar['events']).' Termine übernommen'; }
        $motions = stp_remote_json('antraege');
        if (!is_wp_error($motions)) $motions = stp_import_motions($motions);
        $log['motions'] = $now.' – '.(is_wp_error($motions) ? 'Fehler: '.$motions->get_error_message() :
            $motions['new'].' neue Entwürfe, '.$motions['updated'].' bestehende Einträge geprüft, '.$motions['errors'].' Fehler');
        update_option('stp_sync_log', $log, false);
    } finally { delete_option('stp_import_lock'); }
}
function stp_initial_import() {
    if (!stp_lock()) return 'Ein anderer Import läuft bereits.';
    try {
        $motions = stp_import_motions(stp_seed('antraege'), true);
        $committees = stp_seed('ausschuesse');
        $budget = stp_seed('budget');
        $calendar = stp_calendar_data(stp_seed('termine'));
        if (is_wp_error($motions) || !isset($committees['ausschuesse'], $budget['ausgaben']) || is_wp_error($calendar)) return 'Mitgelieferte Daten unvollständig; bitte Paket prüfen.';
        $errors = $motions['errors'];
        foreach ($committees['ausschuesse'] as $row) {
            $result = stp_insert('stp_gremium', 'gremium:'.$row['name'], sanitize_text_field($row['name']),
                stp_paragraph($row['beschreibung']), 'publish', ['art'=>sanitize_text_field($row['art']),
                'muster'=>sanitize_text_field($row['muster']), 'ris'=>stp_https($row['ris'])]);
            if (is_wp_error($result) || !$result) $errors++;
        }
        foreach ($budget['ausgaben'] as $i=>$row) {
            $result = stp_insert('stp_ausgabe', 'seed-ausgabe:'.$i, sanitize_text_field($row['zweck']), '', 'publish',
                ['datum'=>stp_date($row['datum']), 'betrag'=>stp_cents((string)$row['betrag'])]);
            if (is_wp_error($result) || !$result) $errors++;
        }
        add_option('stp_budget', [
            'stand'=>sanitize_text_field($budget['stand']), 'seit'=>sanitize_text_field($budget['seit']),
            'anspruch'=>stp_cents((string)$budget['anspruch_monat']), 'anspruch_stand'=>sanitize_text_field($budget['anspruch_stand']??''), 'entschaedigung'=>254900,
            'ausgezahlt'=>stp_cents((string)$budget['ausgezahlt']), 'text'=>sanitize_text_field($budget['text']),
            'geplant'=>sanitize_text_field($budget['geplant']),
        ], '', false);
        add_option('stp_calendar', $calendar, '', false);
        $home = stp_find('page', 'seed:portal');
        if (!$home) {
            $home = stp_insert('page', 'seed:portal', 'Transparenzplattform Lukas Küffner', stp_home_blocks(), 'draft', []);
            if (!is_wp_error($home) && $home) update_post_meta($home, '_wp_page_template', 'stp-portal.php');
        }
        if (is_wp_error($home) || !$home) $errors++; else if (!stp_page_map()) update_option('stp_portal_page', $home);
        $legal = stp_find('page', 'seed:impressum');
        if (!$legal) $legal = stp_insert('page', 'seed:impressum', 'Impressum – Stadtrat', stp_legal_blocks(), 'draft', []);
        if (is_wp_error($legal) || !$legal) $errors++; else update_option('stp_legal_page', $legal);
        if (!$errors) update_option('stp_imported', true, false);
        return 'Import: '.$motions['new'].' neue Anträge, Gremien, Budget und Startseitenentwurf. '.
            ($errors ? $errors.' Fehler – Import erneut versuchen.' : 'Erfolgreich. Die aktuelle WordPress-Startseite wurde nicht geändert.');
    } finally { delete_option('stp_import_lock'); }
}

function stp_paragraph($text) {
    return $text === '' ? '' : '<!-- wp:paragraph --><p>'.esc_html($text).'</p><!-- /wp:paragraph -->'."\n";
}
function stp_heading($text, $level=2) {
    return '<!-- wp:heading '.wp_json_encode(['level'=>$level]).' --><h'.$level.' class="wp-block-heading">'.esc_html($text).'</h'.$level.'><!-- /wp:heading -->'."\n";
}
function stp_shortcode_block($name) {
    return '<!-- wp:shortcode -->['.$name.']<!-- /wp:shortcode -->'."\n";
}
function stp_group($content, $anchor='', $class='') {
    $attributes = ['className'=>$class, 'layout'=>['type'=>'default']];
    if ($anchor) $attributes['anchor'] = $anchor;
    return '<!-- wp:group '.wp_json_encode($attributes).' --><div'.($anchor?' id="'.esc_attr($anchor).'"':'').
        ' class="wp-block-group'.($class?' '.esc_attr($class):'').'">'.$content.'</div><!-- /wp:group -->'."\n";
}
function stp_image_seed() {
    $existing = (int)get_option('stp_portrait_attachment');
    if ($existing && get_post($existing)) return $existing;
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    $tmp = wp_tempnam('lukas-kueffner.webp');
    if (!$tmp || !copy(STP_DIR.'assets/portrait.webp', $tmp)) return 0;
    $id = media_handle_sideload(['name'=>'lukas-kueffner.webp','tmp_name'=>$tmp], 0, 'Lukas Küffner');
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    update_post_meta($id,'_wp_attachment_image_alt','Lukas Küffner');
    update_option('stp_portrait_attachment', $id);
    return $id;
}
function stp_home_blocks() {
    $id = stp_image_seed();
    $portrait = $id ? '<!-- wp:image '.wp_json_encode(['id'=>$id,'sizeSlug'=>'full','linkDestination'=>'none']).' --><figure class="wp-block-image size-full"><img src="'.esc_url(wp_get_attachment_image_url($id,'full') ?: wp_get_attachment_url($id)).'" alt="Lukas Küffner" class="wp-image-'.(int)$id.'"/></figure><!-- /wp:image -->' : '';
    $profile = stp_group($portrait.stp_heading('Lukas Küffner',2).stp_paragraph('Stadtrat für PIRATEN & Humanisten e.V. · seit Mai 2026').
        stp_paragraph('Ich setze mich für digitale Transparenz, Bürgerrechte, Mitbestimmung, Open Source und eine soziale, ökologische Stadtpolitik ein.').
        stp_mandate_contact_links(), '', 'stp-profile');
    $content = stp_group(stp_group(stp_heading('Meine Arbeit im Nürnberger Stadtrat',1).
        stp_paragraph('Hier informiere ich über meine Anträge, Ausschussarbeit, öffentliche Termine und die Verwendung meines Mandatsbudgets.').
        '<!-- wp:paragraph --><p><a href="#termine">Nächste Termine</a> · <a href="#mitmachen">Kontakt &amp; Sprechstunde</a></p><!-- /wp:paragraph -->','', 'stp-intro').$profile,'start','stp-hero');
    $content .= stp_group(stp_heading('Auf einen Blick').stp_shortcode_block('stadtrat_ueberblick'), '', 'stp-section');
    $topics = [
        ['Stadtratssitzungen online','Öffentliche Sitzungen des Stadtrats und seiner Ausschüsse sollen live übertragen und anschließend als Video verfügbar sein.'],
        ['Open Antrag & Beteiligung','Bürgerinnen und Bürger sollen wichtige kommunale Themen digital und analog mitgestalten können.'],
        ['Schulen fit machen','Moderne IT, starke SMV, Jugendstadtrat und kostenlose Zugänge zu Museen und Bildungseinrichtungen.'],
        ['ÖPNV, Radwege, weniger Autodruck','Mehr Kapazität im ÖPNV, bessere Radinfrastruktur, faire Parkraumbewirtschaftung und Entlastung der Innenstadt.'],
        ['Housing First & Sicherheit','Wohnen als Grundlage für Teilhabe sowie ein kommunales Sicherheitsprogramm mit echten Hilfsangeboten.'],
        ['Kühle Orte, Grünflächen, Solar','Mehr Begrünung, Entsiegelung, klimaresiliente Quartiere und Förderung von Photovoltaik und Solarthermie.'],
    ];
    $cards = '';
    foreach ($topics as [$title,$text]) $cards .= stp_group(stp_heading($title,3).stp_paragraph($text),'','stp-topic');
    $content .= stp_group(stp_heading('Meine politischen Schwerpunkte').stp_paragraph('Schwerpunkte meiner Arbeit im Nürnberger Stadtrat: Transparenz, Bildung, Beteiligung, Mobilität, soziale Stadt, Bürgerrechte und Open Source.').stp_group($cards,'','stp-grid'),'arbeit','stp-section');
    $content .= stp_group(stp_heading('Ausschüsse: Wo ich direkt mitarbeite').stp_paragraph('Meine Sitze in den Ausschüssen erhalte ich über die politbande.').stp_shortcode_block('stadtrat_ausschuesse').
        stp_heading('Bunte AG: interne Ausschussgemeinschaft',3).
        stp_paragraph('Als Einzelstadtrat arbeite ich mit Mitgliedern von politbande, Tierschutzpartei und Linke Liste in der internen Ausschussgemeinschaft zusammen. Fünf Stadtratsmitglieder nutzen gemeinsam ein Büro und erhalten zweckgebundene Mittel für ihre Stadtratsarbeit.').
        stp_paragraph('Die Stadt führt die Bunte AG nicht als reguläre, sondern als interne Ausschussgemeinschaft innerhalb der Verwaltung. Die Ausschusssitze selbst laufen über die politbande.'),'ausschuesse','stp-section');
    $content .= stp_group(stp_heading('Anträge und Anfragen').stp_paragraph('Jeder Antrag und jede Anfrage – mit dem, was daraus geworden ist. Auch dann, wenn es nicht geklappt hat.').
        '<!-- wp:paragraph --><p>Quelle: <a href="https://online-service2.nuernberg.de/buergerinfo/ag0040.asp">Ratsinformationssystem der Stadt Nürnberg</a>.</p><!-- /wp:paragraph -->'.stp_shortcode_block('stadtrat_antraege'),'antraege','stp-section');
    $content .= stp_group(stp_heading('Berichte & Aktuelles').stp_shortcode_block('stadtrat_berichte'),'berichte','stp-section');
    $content .= stp_group(stp_heading('Öffentliche Termine meiner Stadtratsarbeit').stp_paragraph('Hier stehen die öffentlichen Termine meiner Stadtratsarbeit, einschließlich Sitzungen, Gesprächen und weiteren mandatsbezogenen Veranstaltungen.').stp_shortcode_block('stadtrat_termine'),'termine','stp-section');
    $content .= stp_group(stp_heading('Geld & Budget').stp_paragraph('Die Aufwandsentschädigung erhalte ich persönlich. Das Arbeitsbudget steht mir ausschließlich für die Kosten meiner Stadtratsarbeit zur Verfügung.').stp_shortcode_block('stadtrat_budget'),'transparenz','stp-section');
    $content .= stp_group(stp_heading('Nürnberg soll sehen, was entschieden wird.').stp_paragraph('Eine Frage, eine Idee oder ein Thema, das in den Stadtrat gehört? Schreib mir oder ruf an.').stp_shortcode_block('stadtrat_sprechstunde').
        '<!-- wp:paragraph --><p><a href="mailto:lukas.kueffner@stadt.nuernberg.de">Thema einbringen</a> · <a href="tel:+4915678363792">01567 8363792</a></p><!-- /wp:paragraph -->','mitmachen','stp-section');
    return $content;
}
function stp_legal_blocks() {
    return stp_heading('Impressum').stp_paragraph('Lukas Küffner · PIRATEN & Humanisten e.V. · Rathausplatz 2 · 90403 Nürnberg').
        '<!-- wp:paragraph --><p><a href="mailto:Lukas.kueffner@piraten-und-humanisten.de">Lukas.kueffner@piraten-und-humanisten.de</a> · <a href="tel:+4915678363792">01567 8363792</a></p><!-- /wp:paragraph -->'.
        stp_heading('Hinweis',3).stp_paragraph('Dies ist die persönliche Website von Lukas Küffner als ehrenamtliches Mitglied des Nürnberger Stadtrats. Es handelt sich nicht um ein Angebot der Stadt Nürnberg.');
}

function stp_mandate_contact_links_176() { return '<!-- wp:paragraph --><p><a href="mailto:lukas.kueffner@stadt.nuernberg.de">E-Mail</a> · <a href="tel:+4915678363792">01567 8363792</a></p><!-- /wp:paragraph -->'; }
function stp_mandate_contact_links() { return '<!-- wp:paragraph --><p><a href="mailto:lukas.kueffner@stadt.nuernberg.de">E-Mail</a> · <a href="tel:+4915678363792">01567 8363792</a> · <a href="https://piraten-partei.social/@vwt1812" rel="me">Mastodon</a> · <a href="https://x.com/vwt1812">X</a> · <a href="https://instagram.com/vwt1812">Instagram</a> · <a href="https://bsky.app/profile/vwt1812.bsky.social">Bluesky</a></p><!-- /wp:paragraph -->'; }
// Replace only unchanged, known seed blocks, never whole pages. Gutenberg edits
// and the archived pre-migration page remain untouched.
function stp_migrate_mandate_identity() {
    if (get_option('stp_mandate_identity_176')) return true;
    $map=stp_page_map();
    $ids=$map?[$map['home']??0,$map['profil']??0,$map['termine']??0,$map['transparenz']??0]:[(int)get_option('stp_portal_page')];
    $changes=[
        '>Mit nur einem Sitz im Stadtrat hätten PIRATEN &amp; Humanisten allein keinen Platz in den Ausschüssen. Deshalb arbeiten wir mit politbande, Tierschutzpartei und Linke Liste zusammen: fünf Stadträt:innen mit einem gemeinsamen Büro und einem gemeinsamen Budget.</p>'=> '>Als Einzelstadtrat arbeite ich mit Mitgliedern von politbande, Tierschutzpartei und Linke Liste in der internen Ausschussgemeinschaft zusammen. Fünf Stadtratsmitglieder nutzen gemeinsam ein Büro und erhalten zweckgebundene Mittel für ihre Stadtratsarbeit.</p>',
        '>Transparenz schaffen. Vertrauen stärken.</h1>'=>'>Meine Arbeit im Nürnberger Stadtrat</h1>',
        '>Meine Stadtratsarbeit für ein Nürnberg, das offen, gerecht, freiheitlich und zukunftsfähig ist.</p>'=>'>Hier informiere ich über meine Anträge, Ausschussarbeit, öffentliche Termine und die Verwendung meines Mandatsbudgets.</p>',
        '>Stadtrat seit Mai 2026 · PIRATEN &amp; Humanisten</p>'=>'>Stadtrat seit Mai 2026 · Wahlvorschlag: PIRATEN &amp; Humanisten e.V.</p>',
        '>Aus dem Programm von PIRATEN &amp; Humanisten: Transparenz, Bildung, Beteiligung, Mobilität, soziale Stadt, Bürgerrechte und Open Source.</p>'=>'>Schwerpunkte meiner Arbeit im Nürnberger Stadtrat: Transparenz, Bildung, Beteiligung, Mobilität, soziale Stadt, Bürgerrechte und Open Source.</p>',
        '>Mein Stadtratsalltag – sichtbar statt versteckt.</h1>'=>'>Öffentliche Termine meiner Stadtratsarbeit</h1>',
        '>Mein Stadtratsalltag – sichtbar statt versteckt.</h2>'=>'>Öffentliche Termine meiner Stadtratsarbeit</h2>',
        '>Sitzungen, Ausschüsse, Vorbereitungen und Gespräche. Nicht jeder Termin ist öffentlich – der Kalender zeigt vor allem, woran ich arbeite.</p>'=>'>Hier stehen die öffentlichen Termine meiner Stadtratsarbeit, einschließlich Sitzungen, Gesprächen und weiteren mandatsbezogenen Veranstaltungen.</p>',
    ];
    foreach (array_unique(array_filter($ids)) as $id) {
        if (get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id) || get_page_template_slug($id)!=='stp-portal.php') continue;
        $old=get_post_field('post_content',$id);
        $new=strtr($old,$changes);
        if ($new===$old) continue;
        $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
        if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_identity_update','Mandatsbeschreibung konnte nicht aktualisiert werden.');
    }
    if ($ids && array_filter($ids)) update_option('stp_mandate_identity_176',true,false);
    return true;
}
// Restore the exact shortened 1.7.6 contact block, preserving all other
// editorial text and any deliberately changed contact details.
function stp_migrate_profile_social_links() {
    if (get_option('stp_profile_social_177')) return true;
    $map=stp_page_map();
    $id=(int)($map['home']??get_option('stp_portal_page'));
    if (!$id || get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id) || get_page_template_slug($id)!=='stp-portal.php') return true;
    $old=get_post_field('post_content',$id);
    $needle=stp_mandate_contact_links_176();
    // Restrict replacement to the exact seed paragraph in the active profile.
    $blocks=parse_blocks($old);
    $has_profile=false;
    foreach ($blocks as $block) {
        if (($block['attrs']['anchor']??'')!=='start') continue;
        foreach ($block['innerBlocks']??[] as $child) {
            if (!in_array('stp-profile',preg_split('/\s+/',$child['attrs']['className']??'',-1,PREG_SPLIT_NO_EMPTY),true)) continue;
            if (strpos(serialize_block($child),$needle)!==false) $has_profile=true;
        }
    }
    if ($has_profile && substr_count($old,$needle)===1) {
        $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>str_replace($needle,stp_mandate_contact_links(),$old)]),true);
        if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_social_update','Profilkontakte konnten nicht aktualisiert werden.');
    }
    update_option('stp_profile_social_177',true,false);
    return true;
}
function stp_maybe_migrate_mandate_identity() {
    if (!current_user_can('manage_options')) return;
    if (is_wp_error(stp_migrate_mandate_identity())) return;
    if (is_wp_error(stp_migrate_profile_social_links())) return;
    if (is_wp_error(stp_migrate_profile_identity_178())) return;
    stp_migrate_budget_calendar_179();
}

// Correct the exported 1.7.7 wording even on existing WordPress installations.
// Only replace known seed paragraphs: never overwrite custom copy or finances.
function stp_migrate_profile_identity_178() {
    if (get_option('stp_profile_identity_178')) return true;
    $map=stp_page_map();
    $ids=$map?[$map['home']??0,$map['profil']??0,$map['transparenz']??0]:[(int)get_option('stp_portal_page')];
    $changes=[
        '>Stadtrat seit Mai 2026 · Wahlvorschlag: PIRATEN &amp; Humanisten e.V.</p>'=>'>Stadtrat für PIRATEN &amp; Humanisten e.V. · seit Mai 2026</p>',
        '>Stadtrat seit Mai 2026 · PIRATEN &amp; Humanisten</p>'=>'>Stadtrat für PIRATEN &amp; Humanisten e.V. · seit Mai 2026</p>',
        '>Zwei Töpfe, sauber getrennt: Die Aufwandsentschädigung ist mein persönliches Einkommen als Stadtrat. Das Arbeitsbudget ist für meine Stadtratsarbeit bestimmt.</p>'=>'>Die Aufwandsentschädigung erhalte ich persönlich. Das Arbeitsbudget steht mir ausschließlich für die Kosten meiner Stadtratsarbeit zur Verfügung.</p>',
    ];
    $valid=false;
    foreach (array_unique(array_filter($ids)) as $id) {
        if (get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id) || get_page_template_slug($id)!=='stp-portal.php') continue;
        $valid=true;
        $old=get_post_field('post_content',$id);
        $new=strtr($old,$changes);
        if ($new===$old) continue;
        $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
        if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_profile_identity_update','Profiltext konnte nicht aktualisiert werden.');
    }
    if ($valid) update_option('stp_profile_identity_178',true,false);
    return true;
}

// Correct legacy budget wording in the active portal and saved budget explanation.
// This does not rewrite other editorial text or amounts.
function stp_budget_legacy_copy($text) {
    return str_ireplace([
        'geregelter Anteil von PIRATEN und Humanisten e.V. innerhalb der Bunten AG',
        'geregelter Anteil von PIRATEN & Humanisten e.V. innerhalb der Bunten AG',
        'geregelter Anteil von PIRATEN &amp; Humanisten e.V. innerhalb der Bunten AG',
        'Unser Anteil am Budget der Bunten AG',
        'Unser Anteil am AG-Arbeitsbudget',
        'Mein Anteil am AG-Arbeitsbudget',
        'Hier stehen öffentliche Sitzungen und geprüfte Termine mit Bezug zu meiner Stadtratsarbeit. Private und vereinsbezogene Termine gehören nicht in diesen Kalender.',
    ],[
        'Mein Anteil am Arbeitsbudget der Bunten AG für meine Stadtratsarbeit',
        'Mein Anteil am Arbeitsbudget der Bunten AG für meine Stadtratsarbeit',
        'Mein Anteil am Arbeitsbudget der Bunten AG für meine Stadtratsarbeit',
        'Mein Anteil am Budget der Bunten AG',
        'Mein Anteil am Arbeitsbudget der Bunten AG',
        'Mein Anteil am Arbeitsbudget der Bunten AG',
        'Hier stehen die öffentlichen Termine meiner Stadtratsarbeit, einschließlich Sitzungen, Gesprächen und weiteren mandatsbezogenen Veranstaltungen.',
    ],(string)$text);
}
function stp_migrate_budget_calendar_179() {
    if (get_option('stp_budget_calendar_179')) return true;
    $map=stp_page_map();
    $ids=$map?[$map['home']??0,$map['transparenz']??0,$map['termine']??0]:[(int)get_option('stp_portal_page')];
    $valid=false;
    foreach (array_unique(array_filter($ids)) as $id) {
        if (get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id) || get_page_template_slug($id)!=='stp-portal.php') continue;
        $valid=true;
        $old=get_post_field('post_content',$id); $new=stp_budget_legacy_copy($old);
        if ($old!==$new) {
            $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
            if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_budget_copy','Budgettext konnte nicht geändert werden.');
        }
    }
    $b=get_option('stp_budget');
    if (is_array($b) && isset($b['text'])) {
        $new=stp_budget_legacy_copy($b['text']);
        if ($new!==$b['text']) { $b['text']=$new; update_option('stp_budget',$b,false); }
    }
    if ($valid) update_option('stp_budget_calendar_179',true,false);
    return true;
}
