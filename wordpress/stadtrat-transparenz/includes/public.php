<?php
defined('ABSPATH') || exit;

function stp_assets() {
    // Alles lokal, keine externen Fonts, JS-Bibliotheken oder Kalender-Requests beim Besucher.
    wp_enqueue_style('stp-portal', STP_URL.'assets/portal.css', [], STP_VERSION);
    if (stp_200_enabled()) wp_enqueue_style('stp-design-200', STP_URL.'assets/design-200.css', ['stp-portal'], STP_VERSION);
    else wp_enqueue_style('stp-design-190', STP_URL.'assets/design-190.css', ['stp-portal'], STP_VERSION);
    wp_enqueue_script('stp-portal', STP_URL.'assets/portal.js', [], STP_VERSION, true);
}
function stp_register_shortcodes() {
    foreach (['ueberblick','antraege','ausschuesse','termine','budget','sprechstunde','berichte','start','arbeit','themen','presse','kontakt','bewerbungsdatenschutz'] as $name) {
        add_shortcode('stadtrat_'.$name, function () use ($name) {
            return '<div class="stp-widget stp-'.esc_attr($name).'">'.call_user_func('stp_render_'.$name).'</div>';
        });
    }
}
function stp_berlin() { return new DateTimeZone('Europe/Berlin'); }
function stp_event_time($value) {
    try { return new DateTimeImmutable($value, stp_berlin()); } catch (Exception $e) { return null; }
}
// The source calendar is curated by the mandate owner. Preserve only the explicit
// private/confidential protection; no title allowlist or per-event approval.
function stp_event_is_public($event) {
    return ($event['title']??'')!=='Interner Termin' && !in_array(strtoupper((string)($event['class']??'')),['PRIVATE','CONFIDENTIAL'],true);
}
function stp_events($now = null, $public_only = true) {
    $data = get_option('stp_calendar', []);
    $now = $now ?? time();
    $events = [];
    foreach ($data['events'] ?? [] as $event) {
        if ($public_only && !stp_event_is_public($event)) continue;
        $start = stp_event_time($event['start']);
        $end = empty($event['end']) ? ($event['allDay'] && $start ? $start->modify('+1 day') : $start) : stp_event_time($event['end']);
        if (!$start || !$end || $end->getTimestamp() <= $now) continue;
        $event['timestamp'] = $start->getTimestamp();
        $events[] = $event;
    }
    usort($events, function ($a,$b) { return $a['timestamp'] <=> $b['timestamp']; });
    return $events;
}
function stp_german_date($date) {
    $date=$date->setTimezone(stp_berlin());
    $weekdays=['Mo.','Di.','Mi.','Do.','Fr.','Sa.','So.'];
    return $weekdays[(int)$date->format('N')-1].', '.$date->format('d.m.Y');
}
function stp_event_label($event, $with_time = true) {
    $start = stp_event_time($event['start']);
    if (!$start) return '';
    $end = !empty($event['end']) ? stp_event_time($event['end']) : null;
    $label = stp_german_date($start);
    if (!$with_time) return $label;
    if ($event['allDay']) {
        $last = $end ? $end->modify('-1 day') : $start;
        return $label.($last > $start?' bis '.stp_german_date($last):' · ganztägig');
    }
    $label .= ' · '.wp_date('H:i', $start->getTimestamp(), stp_berlin());
    if ($end) {
        $same = $start->setTimezone(stp_berlin())->format('Y-m-d') === $end->setTimezone(stp_berlin())->format('Y-m-d');
        $label .= '–'.wp_date($same?'H:i':'d.m.Y H:i', $end->getTimestamp(), stp_berlin());
    }
    return $label.' Uhr';
}
function stp_event_row($event) {
    return '<div class="stp-event"><time datetime="'.esc_attr($event['start']).'">'.esc_html(stp_event_label($event)).'</time><div><strong>'.esc_html($event['title']).'</strong>'.
        ($event['location']?'<div class="stp-muted">'.esc_html($event['location']).'</div>':'').'</div></div>';
}
function stp_render_termine() {
    $events = stp_events();
    $data = get_option('stp_calendar', []);
    if (!$data) return '<p>Kalender noch nicht geladen.</p>';
    $h = $events ? implode('',array_map('stp_event_row',array_slice($events,0,5))) : '<p>Aktuell keine kommenden Termine eingetragen.</p>';
    if (count($events)>5) $h .= '<details class="stp-more"><summary>Alle weiteren Termine anzeigen ('.(count($events)-5).')</summary>'.implode('',array_map('stp_event_row',array_slice($events,5))).'</details>';
    if (!empty($data['updated'])) {
        $updated = stp_event_time($data['updated']);
        if ($updated) $h .= '<p class="stp-muted">Datenstand: '.esc_html(wp_date('d.m.Y H:i',$updated->getTimestamp(),stp_berlin())).' Uhr</p>';
    }
    return $h;
}
function stp_render_sprechstunde() {
    foreach (stp_events() as $event) {
        if (stripos($event['title'],'sprechstunde')!==false) return '<p><strong>Nächste Bürgersprechstunde:</strong> '.esc_html(stp_event_label($event)).($event['location']?' · '.esc_html($event['location']):'').'</p>';
    }
    return '<p>Gerade ist keine Bürgersprechstunde eingetragen. Schreib mir oder ruf an – dann finden wir einen Termin.</p>';
}
function stp_next_session($pattern, $events) {
    if (!$pattern) return null;
    // Nur redaktionelle Muster, Zeilenlänge und PCRE-Arbeit begrenzen.
    if (strlen($pattern)>300) return null;
    $regex = '~(*LIMIT_MATCH=10000)(*LIMIT_DEPTH=1000)'.str_replace('~','\~',$pattern).'~iu';
    foreach ($events as $event) if (@preg_match($regex, $event['title']) === 1) return $event;
    return null;
}
function stp_render_ausschuesse() {
    $events = stp_events();
    $posts = array_reverse(stp_posts('stp_gremium'));
    if (!$posts) return '<p>Noch keine Gremien eingetragen.</p>';
    $out = '';
    foreach ($posts as $post) {
        $next = stp_next_session(stp_meta($post->ID,'muster'),$events);
        $url = stp_https(stp_meta($post->ID,'ris'));
        $out .= '<details class="stp-record"><summary><span><small>'.esc_html(stp_meta($post->ID,'art')).'</small><strong>'.esc_html($post->post_title).'</strong></span>'.
            '<span class="stp-record-side"><small>Nächste Sitzung</small>'.esc_html($next?stp_event_label($next):'Noch nicht im Kalender').'</span></summary>'.
            '<div class="stp-record-body">'.wpautop(esc_html(stp_text($post))).($url?'<a href="'.esc_url($url).'">Sitzungen im Ratsinformationssystem</a>':'').'</div></details>';
    }
    return $out;
}
function stp_group_status($status) {
    if (in_array($status,['angenommen','teilweise','beantwortet'],true)) return 'angenommen';
    if ($status==='bericht') return 'bericht';
    if ($status==='offen') return 'offen';
    return 'abgelehnt';
}
function stp_motion_meta($id) {
    $details = array_filter([stp_meta($id,'art'),stp_meta($id,'gremium')]);
    $result = '<p class="stp-muted">'.esc_html(implode(' · ',$details)).'</p>';
    $with = stp_meta($id,'mit');
    if ($with) $result .= '<p>Gemeinsam mit '.esc_html($with).'</p>';
    return $result.stp_content_topics($id);
}
function stp_motion_result($id) {
    $out = '';
    $result = stp_meta($id,'ergebnis');
    if ($result) $out .= '<p><strong>Ergebnis:</strong> '.nl2br(esc_html($result)).'</p>';
    $rows = stp_meta($id,'beratungen',[]);
    if ($rows) {
        $out .= '<div class="stp-ris"><strong>Beratungen laut Ratsinformationssystem:</strong><ul>';
        foreach ($rows as $item) {
            $label = implode(' · ',array_filter([$item['datum'],$item['gremium'],$item['top']?'TOP '.$item['top']:'',$item['beschluss'],$item['abstimmung']]));
            $out .= '<li>'.($item['url']?'<a href="'.esc_url($item['url']).'">'.esc_html($label).'</a>':esc_html($label)).'</li>';
        }
        $out .= '</ul></div>';
    }
    foreach (stp_links(stp_meta($id,'links',[])) as $link) $out .= '<p class="stp-source"><a href="'.esc_url($link['url']).'">'.esc_html($link['label']).' ↗</a></p>';
    return $out;
}
function stp_render_antraege() {
    $posts = stp_dated_posts('stp_antrag');
    if (!$posts) return '<p>Noch keine Anträge eingetragen.</p>';
    $groups = ['alle'=>'Alle','offen'=>'Offen','angenommen'=>'Angenommen / beantwortet','bericht'=>'Bericht der Verwaltung','abgelehnt'=>'Abgelehnt / nicht übernommen'];
    $counts = array_fill_keys(array_keys($groups),0);
    $counts['alle'] = count($posts);
    foreach ($posts as $post) $counts[stp_group_status(stp_status(stp_meta($post->ID,'status')))]++;
    $years=[];
    foreach ($posts as $post) { $year=substr(stp_meta($post->ID,'datum'),0,4); if (preg_match('/^\d{4}$/D',$year)) $years[$year]=$year; }
    krsort($years);
    $out = '<div class="stp-archive-controls" hidden><div class="stp-search-row"><label class="stp-search-label">Anträge durchsuchen<input class="stp-motion-search" type="search" placeholder="Titel, Thema oder Aktenzeichen …" autocomplete="off"></label><label>Jahr<select class="stp-motion-year"><option value="alle">Alle Jahre</option>';
    foreach ($years as $year) $out .= '<option value="'.esc_attr($year).'">'.esc_html($year).'</option>';
    $topics=[];
    foreach ($posts as $post) {
        $assigned=get_the_terms($post->ID,'stp_thema');
        if ($assigned && !is_wp_error($assigned)) foreach ($assigned as $term) $topics[$term->slug]=$term->name;
    }
    asort($topics,SORT_NATURAL|SORT_FLAG_CASE);
    $out .= '</select></label>';
    if ($topics) {
        $out.='<label>Thema<select class="stp-motion-topic"><option value="alle">Alle Themen</option>';
        foreach ($topics as $slug=>$name) $out.='<option value="'.esc_attr($slug).'">'.esc_html($name).'</option>';
        $out.='</select></label>';
    }
    $out .= '</div><div class="stp-filter" role="group" aria-label="Statusfilter" hidden>';
    foreach ($groups as $key=>$label) if ($counts[$key]) $out .= '<button type="button" data-stp-filter="'.esc_attr($key).'" aria-pressed="'.($key==='alle'?'true':'false').'">'.esc_html($label).' ('.$counts[$key].')</button>';
    $out .= '</div><div class="stp-filter-footer"><p class="stp-filter-count" role="status" aria-live="polite"></p><button class="stp-filter-reset" type="button">Filter zurücksetzen</button></div></div>';
    foreach ($posts as $post) {
        $id = $post->ID;
        $status = stp_status(stp_meta($id,'status'));
        $terms=get_the_terms($id,'stp_thema');
        $slugs=$terms && !is_wp_error($terms)?implode(' ',wp_list_pluck($terms,'slug')):'';
        $out .= '<details data-stp-topics="'.esc_attr($slugs).'" class="stp-record stp-motion" data-stp-status="'.esc_attr(stp_group_status($status)).'" data-stp-year="'.esc_attr(substr(stp_meta($id,'datum'),0,4)).'"><summary><span><small class="stp-status stp-status-'.esc_attr($status).'">'.esc_html(stp_statuses()[$status]).'</small><strong>'.esc_html($post->post_title).'</strong></span>'.
            '<span class="stp-record-side">'.esc_html(implode(' · ',array_filter([stp_meta($id,'nummer'),stp_date_label(stp_meta($id,'datum'))]))).'</span></summary><div class="stp-record-body">'.
            stp_motion_meta($id).($post->post_content?wpautop(esc_html(stp_text($post))):'<p>Eine Zusammenfassung folgt.</p>').
            stp_motion_result($id).'<p><a href="'.esc_url(get_permalink($post)).'">Einzelansicht →</a></p></div></details>';
    }
    return $out.'<p class="stp-filter-empty stp-empty" hidden>Keine passenden Anträge gefunden.</p><button class="stp-load-more" type="button" hidden>Weitere Anträge anzeigen</button>';
}
function stp_render_budget() {
    $b = stp_budget(); $snapshot=stp_ag_budget_summary(); $manual=stp_posts('stp_ausgabe'); $spent=stp_spent();
    $out = '<div class="stp-metrics"><article><small>Aufwandsentschädigung · monatlich</small><strong>'.esc_html(stp_euro($b['entschaedigung'])).'</strong><p>Persönliches Einkommen als Stadtrat.</p></article>'.
        '<article><small>Mein Anteil am Arbeitsbudget der Bunten AG · monatlich</small><strong>'.esc_html(stp_euro($b['anspruch'])).'</strong><p>Dieser Anteil steht mir als Stadtrat für meine Mandatsarbeit zur Verfügung. Die Mittel sind zweckgebunden und werden über die interne Ausschussgemeinschaft abgerechnet.</p>'.($b['anspruch_stand']?'<small>Stand Monatsanspruch: '.esc_html($b['anspruch_stand']).'</small>':'').'</article></div>'.
        '<div class="stp-budget-card"><small>Stand Auszahlungsangaben · '.esc_html($b['stand'] ?: 'Noch nicht angegeben').'</small>'.
        '<h3>'.esc_html(stp_budget_expense_summary()).'</h3>'.
        (!$snapshot && $manual && $b['ausgezahlt'] > 0 ? '<div class="stp-budget-progress"><progress max="'.esc_attr($b['ausgezahlt']).'" value="'.esc_attr(min($spent,$b['ausgezahlt'])).'" aria-label="Ausgaben bezogen auf ausgezahltes Arbeitsbudget"></progress><small>'.esc_html(stp_euro($spent).' ausgegeben · '.stp_euro($b['ausgezahlt']).' ausgezahlt').'</small></div>' : '').
        '<p>'.esc_html($b['text']).'</p>'.
        '<dl>'.($b['seit']?'<div><dt>Budgetanspruch besteht seit</dt><dd>'.esc_html($b['seit']).'</dd></div>':'').
        '<div><dt>Erfasste Auszahlungen zum angegebenen Stand</dt><dd>'.esc_html(stp_euro($b['ausgezahlt'])).'</dd></div>'.
        ($snapshot?'<div><dt>Ausgaben laut Buchhaltung · '.esc_html((string)$snapshot['year']).'</dt><dd>'.esc_html(stp_euro($snapshot['spent_cents'])).'</dd></div><div><dt>Stand der Buchhaltung</dt><dd>'.esc_html(($snapshot['date']?stp_date_label($snapshot['date']):'Derzeit nicht angegeben')).'</dd></div>':($manual?'<div><dt>Summe veröffentlichter Einzelbuchungen</dt><dd>'.esc_html(stp_euro($spent)).'</dd></div>':'')).
        ($b['geplant']?'<div><dt>Geplante Verwendung</dt><dd>'.esc_html($b['geplant']).'</dd></div>':'').'</dl>';
    $out.='<p class="stp-muted">'.($snapshot?'Die Ausgabensumme stammt aus dem vorhandenen AG-Finanzportal. Veröffentlichte Einzelbuchungen unten sind eine separate redaktionelle Auswahl und werden nicht hinzugerechnet.':'Die Buchhaltungssumme wurde noch nicht übernommen. Veröffentlichte Einzelbuchungen sind keine vollständige Ausgabenbilanz.').'</p></div>';
    return $out.stp_render_expenses();
}
/** The public individual records can also stand alone beside the accounting API. */
function stp_render_expenses($separate=false) {
    $expenses = stp_dated_posts('stp_ausgabe');
    $url=stp_public_page_url(stp_page_map()['transparenz']??0);
    $years=[];
    foreach ($expenses as $post) {
        $date=stp_date(stp_meta($post->ID,'datum'));
        if ($date) $years[substr($date,0,4)]=substr($date,0,4);
    }
    krsort($years);
    $year=stp_request_string('ausgabenjahr','alle');
    if ($year!=='alle' && !isset($years[$year])) $year='alle';
    $out='<section class="stp-editorial-section stp-expenses" id="ausgaben">'.($separate?'':'<h3>Einzelne Ausgaben</h3>');
    if (!$expenses) return $out.'<p>Noch keine einzelnen Buchungen veröffentlicht.</p></section>';
    if ($url && $years) {
        $out.='<nav class="stp-topic-nav" aria-label="Ausgabenjahr">';
        foreach (['alle'=>'Gesamt']+$years as $value=>$label) $out.='<a href="'.esc_url(add_query_arg('ausgabenjahr',(string)$value,$url)).'#ausgaben"'.((string)$value===$year?' aria-current="page"':'').'>'.esc_html($label).'</a>';
        $out.='</nav>';
    }
    $selected=array_values(array_filter($expenses,function($post) use($year) {
        $date=stp_date(stp_meta($post->ID,'datum'));
        return $year==='alle' || ($date && substr($date,0,4)===$year);
    }));
    $sum=0; $unrecorded=0; $categories=[];
    foreach ($selected as $post) {
        $amount=stp_meta($post->ID,'betrag','');
        if ($amount==='') {$unrecorded++; continue;}
        $category=trim((string)stp_meta($post->ID,'kategorie')) ?: 'Ohne Kategorie';
        $sum+=(int)$amount;
        $categories[$category]=($categories[$category]??0)+(int)$amount;
    }
    arsort($categories,SORT_NUMERIC);
    $out.='<div class="stp-expense-total"><strong>'.esc_html(stp_euro($sum)).'</strong><span>'.($separate?'Summe dieser Einzelbuchungen':'Erfasste Ausgaben').' · '.esc_html($year==='alle'?'Gesamt':$year).'</span></div>';
    if ($unrecorded) $out.='<p class="stp-muted">'.esc_html($unrecorded).' Einträge ohne erfassten Betrag.</p>';
    if ($categories) {
        $out.='<h4>Nach Kategorie</h4><div class="stp-expense-categories">';
        foreach ($categories as $label=>$amount) {
            $share=$sum>0?(int)round($amount/$sum*100):0;
            $out.='<div class="stp-expense-category"><div><span>'.esc_html($label).'</span><strong>'.esc_html(stp_euro($amount)).'</strong></div><div class="stp-expense-track" aria-hidden="true"><span style="width:'.esc_attr($share).'%"></span></div></div>';
        }
        $out.='</div>';
    }
    $out.='<h4>Veröffentlichte Buchungen</h4><dl class="stp-expense-list">';
    foreach ($selected as $post) {
        $parts=array_filter([stp_date_label(stp_meta($post->ID,'datum')),stp_meta($post->ID,'kategorie')]);
        $amount=stp_meta($post->ID,'betrag','');
        $out.='<div><dt>'.esc_html($post->post_title).'<small>'.esc_html(implode(' · ',$parts)?:'Datum / Kategorie nicht erfasst').'</small></dt><dd>'.esc_html($amount===''?'Betrag noch nicht erfasst':stp_euro($amount)).'</dd></div>';
    }
    return $out.'</dl></section>';
}

function stp_render_ueberblick() {
    $events = stp_events();
    $motions = stp_dated_posts('stp_antrag'); $committees = stp_posts('stp_gremium'); $b = stp_budget();
    $n = count(array_filter($events, function($event){return $event['timestamp'] <= time()+30*DAY_IN_SECONDS;}));
    $cards = [
        ['#termine',$n,'Termine in 30 Tagen',$events?'Nächster: '.stp_event_label($events[0],false):'Keine kommenden Termine'],
        ['#antraege',count($motions),'Anträge und Anfragen',count(array_filter($motions,function($p){return stp_status(stp_meta($p->ID,'status'))==='offen';})).' offen'],
        ['#ausschuesse',count($committees),'Ausschüsse & Kommissionen','Mitgliedschaften'],
        ['#transparenz',stp_euro($b['anspruch']),'Mein Arbeitsbudget monatlich',stp_budget_expense_summary()],
    ];
    $h = '<div class="stp-metrics">';
    foreach ($cards as [$anchor,$value,$label,$sub]) $h .= '<a class="stp-metric" href="'.esc_url(stp_section_url(substr($anchor,1))).'"><strong>'.esc_html($value).'</strong><span>'.esc_html($label).'</span>'.($sub?'<small>'.esc_html($sub).'</small>':'').'</a>';
    return $h.'</div>';
}
function stp_render_start() {
    $all=stp_public_content_items();
    $items=array_slice($all,0,3);
    $events=array_slice(stp_events(),0,3);
    $out='<div class="stp-home-grid"><section class="stp-latest stp-news-band" aria-labelledby="stp-latest-title"><div class="stp-shell stp-news-inner"><div class="stp-home-heading"><h2 id="stp-latest-title">Aktuell aus dem Stadtrat</h2><a href="'.esc_url(stp_section_url('berichte',false)).'">Alle Berichte →</a></div>';
    if (!$items) $out.='<p class="stp-empty">Noch keine Anträge oder Berichte veröffentlicht.</p>';
    else {
        $out.='<div class="stp-news-grid'.(count($items)===1?' stp-news-single':'').'">';
        foreach ($items as $index=>$item) {
            $motion=$item['type']==='antrag';
            $status=$motion?stp_status(stp_meta($item['id'],'status')):'';
            $image=has_post_thumbnail($item['id'])?get_the_post_thumbnail($item['id'],$index===0?'large':'medium',['loading'=>'lazy','alt'=>'']):'';
            $summary=$item['summary'];
            if (!$summary && $motion) $summary=stp_meta($item['id'],'gremium');
            $out.='<article class="stp-latest-item'.($index===0?' stp-news-lead':' stp-news-secondary').($image?' stp-latest-with-image':'').'">'.($image?'<div class="stp-latest-image">'.$image.'</div>':'').
                '<div class="stp-news-copy"><div class="stp-latest-meta"><span>'.($motion?'Antrag':'Bericht').'</span><time datetime="'.esc_attr($item['date']).'">'.esc_html(stp_date_label($item['date'])).'</time>'.
                ($motion?'<span class="stp-status stp-status-'.esc_attr($status).'">'.esc_html($item['status']).'</span>':'').'</div>'.
                '<h3><a href="'.esc_url($item['url']).'">'.esc_html($item['title']).'</a></h3>'.($summary?'<p>'.esc_html(wp_trim_words($summary,$index===0?36:20)).'</p>':'').'</div></article>';
        }
        $out.='</div>';
    }
    $out.='<div class="stp-news-links"><a class="stp-text-link" href="'.esc_url(stp_section_url('antraege',false)).'">Alle Anträge und Anfragen →</a>';
    if (stp_public_page_url(stp_page_map()['press']??0)) $out.='<a class="stp-text-link" href="'.esc_url(stp_section_url('presse',false)).'">Presse →</a>';
    $out.='</div></div></section><aside class="stp-upcoming stp-calendar-band" aria-labelledby="stp-upcoming-title"><div class="stp-shell"><div class="stp-home-heading"><h2 id="stp-upcoming-title">Nächste Termine</h2><a href="'.esc_url(stp_section_url('termine',false)).'">Zum vollständigen Kalender →</a></div>';
    if (!$events) $out.='<p>Aktuell keine kommenden Termine eingetragen.</p>';
    else {
        $out.='<div class="stp-calendar-grid">';
        foreach ($events as $event) $out.=stp_event_row($event);
        $out.='</div>';
    }
    $out.='</div></aside></div>';
    $topics=stp_home_topics($all);
    return $out.$topics.'<div class="stp-shell stp-home-end">'.stp_render_home_links(!$topics).stp_launch_job_link().'</div>';
}
function stp_render_berichte() {
    $posts = stp_posts('stp_bericht');
    if (!$posts) return '<p class="stp-empty">Noch keine Berichte veröffentlicht.</p>';
    $out = '';
    foreach ($posts as $post) {
        $image = has_post_thumbnail($post) ? get_the_post_thumbnail($post,'medium_large',['loading'=>'lazy','alt'=>'']) : '';
        $out .= '<article class="stp-report'.($image?' stp-report-with-image':'').'">'.
            ($image?'<a class="stp-report-image" href="'.esc_url(get_permalink($post)).'" aria-hidden="true" tabindex="-1">'.$image.'</a>':'').
            '<div><small><time datetime="'.esc_attr(get_the_date('c',$post)).'">'.esc_html(get_the_date('d.m.Y',$post)).'</time></small><h3><a href="'.esc_url(get_permalink($post)).'">'.esc_html($post->post_title).'</a></h3><p>'.esc_html(stp_summary($post)).'</p>'.stp_content_topics($post->ID).'</div></article>';
    }
    return $out;
}
function stp_single_content($content) {
    if (!is_singular('stp_antrag') || !in_the_loop() || !is_main_query() || post_password_required()) return $content;
    $id = get_the_ID();
    $status = stp_status(stp_meta($id,'status'));
    return '<div class="stp-widget"><p class="stp-single-meta"><span class="stp-status stp-status-'.esc_attr($status).'">'.esc_html(stp_statuses()[$status]).'</span> · '.esc_html(stp_meta($id,'nummer')).' · '.esc_html(stp_date_label(stp_meta($id,'datum'))).'</p>'.
        stp_motion_meta($id).$content.stp_motion_result($id).'</div>';
}
function stp_rest_routes() {
    register_rest_route('stadtrat/v1','/inhalte', [
        'methods'=>WP_REST_Server::READABLE,
        'permission_callback'=>'__return_true',
        'callback'=>'stp_public_items',
    ]);
}
function stp_public_content_items() {
    $posts = get_posts([
        'post_type'=>['stp_antrag','stp_bericht'],'post_status'=>'publish','has_password'=>false,
        'numberposts'=>-1,'orderby'=>'date','order'=>'DESC',
    ]);
    $items = [];
    foreach ($posts as $post) {
        // Expliziter zweiter Schutz, auch wenn ein anderes Plugin Query-Filter verändert.
        if ($post->post_status !== 'publish' || $post->post_password ||
            !in_array($post->post_type,['stp_antrag','stp_bericht'],true)) continue;
        $is_motion = $post->post_type==='stp_antrag';
        $items[] = [
            'id'=>(int)$post->ID, 'type'=>$is_motion?'antrag':'bericht',
            'title'=>$post->post_title, 'summary'=>stp_summary($post),
            'date'=>$is_motion?(stp_meta($post->ID,'datum') ?: get_the_date('Y-m-d',$post)):get_the_date('Y-m-d',$post),
            'modified_gmt'=>get_post_modified_time('c',true,$post),
            'status'=>$is_motion?stp_statuses()[stp_status(stp_meta($post->ID,'status'))]:'',
            'result'=>$is_motion?stp_meta($post->ID,'ergebnis'):'',
            'url'=>get_permalink($post),
        ];
    }
    usort($items,function($a,$b){return strcmp($b['date'],$a['date']) ?: ($b['id'] <=> $a['id']);});
    return $items;
}
function stp_public_items() {
    $response = rest_ensure_response(['schema_version'=>2,'items'=>stp_public_content_items()]);
    // Änderungen des öffentlichen Veröffentlichungsstatus sollen am Quellserver unmittelbar gelten.
    $response->header('Cache-Control','no-store, max-age=0');
    return $response;
}
function stp_page_templates($templates) {
    $templates['stp-portal.php'] = 'Stadtrat-Transparenz (eigenes Layout)';
    return $templates;
}
function stp_portal_id() {
    $id = (int)get_option('stp_portal_page');
    return $id && get_post_status($id) === 'publish' && !get_post_field('post_password', $id) && get_page_template_slug($id) === 'stp-portal.php' ? $id : 0;
}
function stp_template_include($template) {
    $id = get_queried_object_id();
    $portal_template=STP_DIR.'includes/'.(stp_200_enabled()?'template-200.php':'template.php');
    if (is_page() && get_page_template_slug($id) === 'stp-portal.php') return $portal_template;
    // Nur bei aktiviertem Portal-Layout bleiben zugehörige Einzelansichten im selben Design.
    if (stp_portal_id() && (is_singular(['stp_antrag','stp_bericht','stp_dossier']) ||
        (is_page() && $id && in_array($id, [(int)get_option('stp_legal_page'), (int)get_option('wp_page_for_privacy_policy')], true)))) return $portal_template;
    return $template;
}
