<?php
defined('ABSPATH') || exit;

// Dedicated taxonomies: no mixing with the host's normal blog or the association.
function stp_register_editorial_taxonomies() {
    foreach ([
        'stp_thema'=>['Themen','Thema',['stp_antrag','stp_bericht']],
        'stp_format'=>['Beitragsformate','Beitragsformat',['stp_bericht']],
    ] as $taxonomy=>[$plural,$singular,$types]) {
        register_taxonomy($taxonomy,$types,[
            'labels'=>['name'=>$plural,'singular_name'=>$singular,'add_new_item'=>$singular.' hinzufügen','all_items'=>$plural],
            'hierarchical'=>true,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>true,
            'public'=>false,'publicly_queryable'=>false,'rewrite'=>false,'query_var'=>false,
        ]);
    }
}
function stp_seed_editorial_terms() {
    if (get_option('stp_editorial_terms_seeded')) return true;
    $topics=[
        'demokratie'=>'Demokratie & Transparenz','digitalisierung'=>'Digitalisierung & Bürgerrechte',
        'bildung'=>'Bildung & Jugend','mobilitaet'=>'Mobilität & Verkehr',
        'haushalt'=>'Haushalt & Finanzen','soziales'=>'Soziales & Wohnen',
        'klima'=>'Klima & Umwelt','kultur'=>'Kultur & Sport',
    ];
    $formats=['bericht'=>'Bericht','monatsbericht'=>'Monatsbericht','rede'=>'Rede',
        'pressemitteilung'=>'Pressemitteilung','pressespiegel'=>'Pressespiegel','video'=>'Video'];
    foreach (['stp_thema'=>$topics,'stp_format'=>$formats] as $taxonomy=>$terms) foreach ($terms as $slug=>$name) {
        if (get_term_by('slug',$slug,$taxonomy)) continue;
        $result=wp_insert_term($name,$taxonomy,['slug'=>$slug]);
        if (is_wp_error($result)) return $result;
    }
    // Only classify the known original records once, never change editorial assignments.
    $assignments=[
        'AN/261/2026'=>['bildung','demokratie'],
        'AN/198/2026'=>['mobilitaet','klima'],
        'AN/134/2026'=>['demokratie'],
        'AN/093/2026'=>['demokratie','mobilitaet'],
        'AN/098/2026'=>['demokratie','digitalisierung'],
        'AN/097/2026'=>['bildung','soziales'],
    ];
    foreach ($assignments as $number=>$slugs) {
        $id=stp_find('stp_antrag','ris:'.$number);
        if (!$id || get_the_terms($id,'stp_thema')) continue;
        $ids=[];
        foreach ($slugs as $slug) if ($term=get_term_by('slug',$slug,'stp_thema')) $ids[]=(int)$term->term_id;
        $result=wp_set_object_terms($id,$ids,'stp_thema');
        if (is_wp_error($result)) return $result;
    }
    update_option('stp_editorial_terms_seeded',true,false);
    return true;
}
function stp_prepare_editorial_pages($publish=false) {
    $map=stp_page_map();
    if (!get_option('stp_multipage_published') || !stp_portal_multipage())
        return new WP_Error('stp_base_required','Bitte zuerst die vorhandenen sechs Portalseiten veröffentlichen.');
    if ($publish && get_option('stp_editorial_ready')) return 'Zusätzliche Seiten bereits eingerichtet.';
    if (!stp_lock()) return new WP_Error('stp_busy','Ein Import läuft bereits.');
    try {
        $seed=stp_seed_editorial_terms();
        if (is_wp_error($seed)) return $seed;
        $body=[
            'work'=>stp_paragraph('Anträge und Anfragen, Reden, Ausschüsse und Berichte aus meiner Arbeit im Nürnberger Stadtrat.').stp_shortcode_block('stadtrat_arbeit'),
            'topics'=>stp_paragraph('Anträge und Berichte nach Themen. Die Zuordnung wird redaktionell gepflegt.').stp_shortcode_block('stadtrat_themen'),
            'press'=>stp_paragraph('Veröffentlichte Pressemitteilungen und Beiträge im Pressespiegel.').stp_shortcode_block('stadtrat_presse'),
            'contact'=>stp_shortcode_block('stadtrat_kontakt'),
        ];
        foreach (stp_editorial_page_specs() as $key=>[$title,$slug,$anchors]) {
            if (!empty($map[$key])) continue;
            $id=stp_create_portal_page($key,$title,$slug,stp_group($body[$key],$anchors[0],'stp-section'));
            if (is_wp_error($id) || !$id) return is_wp_error($id)?$id:new WP_Error('stp_create','Zusätzliche Seite konnte nicht angelegt werden.');
            $map[$key]=$id;
            update_option('stp_multipage_pages',$map,false);
        }
        if ($publish) {
            foreach (stp_editorial_page_specs() as $key=>$spec) {
                $id=$map[$key];
                if (get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id))
                    return new WP_Error('stp_protected','Eine zusätzliche Seite ist geschützt oder gelöscht. Bitte manuell prüfen.');
            }
            foreach (stp_editorial_page_specs() as $key=>$spec) {
                if (get_post_status($map[$key])==='publish') continue;
                $updated=wp_update_post(['ID'=>$map[$key],'post_status'=>'publish'],true);
                if (is_wp_error($updated) || !$updated) return is_wp_error($updated)?$updated:new WP_Error('stp_publish','Zusätzliche Seite konnte nicht veröffentlicht werden.');
            }
            update_option('stp_editorial_ready',true,false);
        }
        return $publish?'Vier zusätzliche Portalseiten veröffentlicht. Bestehende Seiten und Beiträge bleiben unverändert.':'Vier zusätzliche Portalseiten als Entwürfe vorbereitet. Bitte prüfen.';
    } finally {delete_option('stp_import_lock');}
}
// All displayed content comes from the same public-only dataset as RSS.
function stp_item_has_term($id,$taxonomy,$slug) {
    $terms=get_the_terms($id,$taxonomy);
    if (!$terms || is_wp_error($terms)) return false;
    return in_array($slug,wp_list_pluck($terms,'slug'),true);
}
function stp_format_items($slugs) {
    return array_values(array_filter(stp_public_content_items(),function($item) use($slugs) {
        if ($item['type']!=='bericht') return false;
        foreach ($slugs as $slug) if (stp_item_has_term($item['id'],'stp_format',$slug)) return true;
        return false;
    }));
}
function stp_item_list($items,$empty,$limit=0) {
    if (!$items) return '<p class="stp-empty">'.esc_html($empty).'</p>';
    $out='<div class="stp-editorial-list">';
    foreach ($limit ? array_slice($items,0,$limit) : $items as $item) {
        $id=$item['id'];
        $format=$item['type']==='antrag'?'Antrag / Anfrage':'Bericht';
        $terms=get_the_terms($id,'stp_format');
        if ($terms && !is_wp_error($terms)) $format=implode(' · ',wp_list_pluck($terms,'name'));
        $image=$item['type']==='bericht' && has_post_thumbnail($id)?get_the_post_thumbnail($id,'medium',['loading'=>'lazy','alt'=>'']):'';
        $out.='<article class="stp-editorial-entry'.($image?' stp-entry-image':'').'">'.($image?'<div class="stp-entry-thumb">'.$image.'</div>':'').'<div><div class="stp-latest-meta"><span>'.esc_html($format).'</span><time datetime="'.esc_attr($item['date']).'">'.esc_html(stp_date_label($item['date'])).'</time>'.($item['status']?'<span class="stp-status">'.esc_html($item['status']).'</span>':'').'</div><h3><a href="'.esc_url($item['url']).'">'.esc_html($item['title']).'</a></h3>'.($item['summary']?'<p>'.esc_html(wp_trim_words($item['summary'],32)).'</p>':'').'</div></article>';
    }
    return $out.'</div>';
}
function stp_request_string($key,$default='') {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : $default;
}
function stp_work_url($args=[]) {
    $base=stp_public_page_url(stp_page_map()['work']??0);
    return $base && $args ? add_query_arg($args,$base) : $base;
}
// Forms also work with the default WordPress (?page_id=...) permalinks.
function stp_get_form_target($url) {
    $parts=wp_parse_url($url);
    $query=[];
    if (!empty($parts['query'])) parse_str($parts['query'],$query);
    $hidden='';
    foreach ($query as $name=>$value) if (is_scalar($value))
        $hidden.='<input type="hidden" name="'.esc_attr($name).'" value="'.esc_attr($value).'">';
    $action=explode('?',$url,2)[0];
    return [$action,$hidden];
}
function stp_search_text($value) {
    $value=remove_accents(wp_strip_all_tags((string)$value));
    return function_exists('mb_strtolower') ? mb_strtolower($value,'UTF-8') : strtolower($value);
}
function stp_search_public_items($items,$query) {
    $words=preg_split('/\s+/',stp_search_text(trim($query)),-1,PREG_SPLIT_NO_EMPTY);
    if (!$words) return [];
    $matches=[];
    foreach ($items as $item) {
        $id=$item['id'];
        $post=get_post($id);
        if (!$post || $post->post_status!=='publish' || $post->post_password || !in_array($post->post_type,['stp_antrag','stp_bericht'],true)) continue;
        $parts=[$item['title'],$item['summary'],$item['status'],$item['result'],stp_text($post)];
        if ($item['type']==='antrag') {
            $parts[]=stp_meta($id,'nummer'); $parts[]=stp_meta($id,'gremium'); $parts[]=stp_meta($id,'art');
        }
        foreach (['stp_thema','stp_format'] as $tax) {
            $terms=get_the_terms($id,$tax);
            if ($terms && !is_wp_error($terms)) $parts[]=implode(' ',wp_list_pluck($terms,'name'));
        }
        $hay=stp_search_text(implode(' ',$parts));
        foreach ($words as $word) if (strpos($hay,$word)===false) continue 2;
        $matches[]=$item;
    }
    return $matches;
}
function stp_render_content_search($items) {
    $url=stp_work_url();
    if (!$url) return '';
    [$action,$hidden]=stp_get_form_target($url);
    $query=wp_html_excerpt(stp_request_string('stp_suche'),240,'');
    $out='<section id="inhaltssuche" class="stp-content-search" aria-labelledby="stp-search-heading"><h2 id="stp-search-heading">Stadtratsarbeit durchsuchen</h2><form role="search" method="get" action="'.esc_url($action).'#inhaltssuche">'.$hidden.
        '<label for="stp-content-query">Anträge, Berichte, Themen oder Aktenzeichen</label><div class="stp-content-search-row"><input id="stp-content-query" name="stp_suche" type="search" maxlength="240" required value="'.esc_attr($query).'" placeholder="z. B. Bildung, Flughafen, Haushalt"><button type="submit">Suchen</button></div></form>';
    if ($query!=='') {
        $matches=stp_search_public_items($items,$query);
        $total=count($matches);
        $pages=max(1,(int)ceil($total/20));
        $page=min($pages,max(1,(int)stp_request_string('stp_seite','1')));
        $out.='<div class="stp-search-results"><p><strong>'.esc_html($total).' Treffer</strong> für „'.esc_html($query).'“ · <a href="'.esc_url($url).'#inhaltssuche">Suche zurücksetzen</a></p>';
        $out.=stp_item_list(array_slice($matches,($page-1)*20,20),'Keine passenden öffentlichen Anträge oder Berichte gefunden.');
        if ($pages>1) {
            $out.='<nav class="stp-result-pagination" aria-label="Suchergebnisse">';
            if ($page>1) $out.='<a href="'.esc_url(stp_work_url(['stp_suche'=>$query,'stp_seite'=>$page-1])).'#inhaltssuche">← Zurück</a>';
            $out.='<span>Seite '.esc_html($page).' von '.esc_html($pages).'</span>';
            if ($page<$pages) $out.='<a href="'.esc_url(stp_work_url(['stp_suche'=>$query,'stp_seite'=>$page+1])).'#inhaltssuche">Weiter →</a>';
            $out.='</nav>';
        }
        $out.='</div>';
    }
    return $out.'</section>';
}
function stp_render_arbeit() {
    $items=stp_public_content_items();
    $links=[
        ['antraege','Anträge & Anfragen','Alle Anträge, Ergebnisse und Dokumente'],
        ['ausschuesse','Ausschüsse','Mitgliedschaften und nächste Sitzungen'],
        ['termine','Termine','Öffentlicher Kalender'],
        ['berichte','Berichte','Aktuelles aus der Stadtratsarbeit'],
    ];
    $out=stp_render_content_search($items).'<div class="stp-editorial-index">';
    foreach ($links as [$anchor,$label,$desc]) $out.='<a href="'.esc_url(stp_section_url($anchor)).'"><strong>'.esc_html($label).'</strong><span>'.esc_html($desc).'</span><span aria-hidden="true">↗</span></a>';
    $out.='</div>';
    $years=[wp_date('Y')=>wp_date('Y')];
    foreach ($items as $item) {
        $year=substr($item['date'],0,4);
        if (preg_match('/^\d{4}$/D',$year)) $years[$year]=$year;
    }
    krsort($years);
    $year=stp_request_string('jahr',wp_date('Y'));
    if ($year!=='alle' && !isset($years[$year])) $year=wp_date('Y');
    $selected=array_values(array_filter($items,function($item) use($year) {
        return $year==='alle' || substr($item['date'],0,4)===$year;
    }));
    $motions=array_values(array_filter($selected,function($item){return $item['type']==='antrag';}));
    $status_counts=array_fill_keys(array_keys(stp_statuses()),0);
    foreach ($motions as $item) $status_counts[stp_status(stp_meta($item['id'],'status'))]++;
    $accepted=array_values(array_filter($motions,function($item) {
        return in_array(stp_status(stp_meta($item['id'],'status')),['angenommen','teilweise'],true);
    }));
    $reports=array_values(array_filter($selected,function($item){return $item['type']==='bericht';}));
    $out.='<section class="stp-editorial-section stp-year-balance" id="bilanz"><div class="stp-home-heading"><h2>Arbeitsbilanz</h2></div><nav class="stp-topic-nav stp-year-nav" aria-label="Jahr der Arbeitsbilanz">';
    foreach (['alle'=>'Gesamt']+$years as $value=>$label) $out.='<a href="'.esc_url(stp_work_url(['jahr'=>(string)$value])).'#bilanz"'.((string)$value===$year?' aria-current="page"':'').'>'.esc_html($label).'</a>';
    $out.='</nav><div class="stp-balance-stats">';
    foreach ([[count($motions),'Anträge & Anfragen'],[$status_counts['angenommen']+$status_counts['teilweise'],'Angenommen / teilweise'],[$status_counts['offen'],'Offen'],[count($reports),'Veröffentlichte Berichte']] as [$count,$label])
        $out.='<div><strong>'.esc_html($count).'</strong><span>'.esc_html($label).'</span></div>';
    $out.='</div><p class="stp-muted">Einreichungs- bzw. Veröffentlichungsjahr; Status entspricht dem aktuellen veröffentlichten Datenstand. Die Bilanz bildet nur erfasste Inhalte ab, keine vollständige Erfolgsquote.</p>';
    if ($motions) {
        $out.='<div class="stp-balance-status" aria-label="Status der Anträge">';
        foreach ($status_counts as $status=>$count) if ($count) $out.='<span class="stp-status stp-status-'.esc_attr($status).'">'.esc_html(stp_statuses()[$status]).' · '.esc_html($count).'</span>';
        $out.='</div>';
    }
    $out.='<h3>Angenommene Anträge</h3>'.stp_item_list($accepted,'Keine angenommenen oder teilweise angenommenen Anträge in dieser Auswahl.').'</section>';
    $formats=function($slugs) use($reports) {return array_values(array_filter($reports,function($item) use($slugs) {
        foreach ($slugs as $slug) if (stp_item_has_term($item['id'],'stp_format',$slug)) return true;
        return false;
    }));};
    $out.='<section class="stp-editorial-section" id="monatsberichte"><h2>Monatsberichte</h2>'.stp_item_list($formats(['monatsbericht']),'Noch keine Monatsberichte für diese Auswahl veröffentlicht.').'</section>';
    $out.='<section class="stp-editorial-section" id="reden"><h2>Reden & Videos</h2>'.stp_item_list($formats(['rede','video']),'Noch keine Reden oder Videos für diese Auswahl veröffentlicht.').'</section>';
    return $out;
}
function stp_topic_url($slug='') {
    $url=stp_public_page_url(stp_page_map()['topics']??0);
    return $url && $slug ? add_query_arg('thema',$slug,$url) : $url;
}
function stp_render_themen() {
    $terms=get_terms(['taxonomy'=>'stp_thema','hide_empty'=>false,'orderby'=>'name']);
    if (is_wp_error($terms) || !$terms) return '<p>Noch keine Themen vorhanden.</p>';
    $slug=isset($_GET['thema']) && is_string($_GET['thema'])?sanitize_title(wp_unslash($_GET['thema'])):'';
    $items=stp_public_content_items(); $grouped=[];
    foreach ($items as $item) {
        $assigned=get_the_terms($item['id'],'stp_thema');
        if ($assigned && !is_wp_error($assigned)) foreach ($assigned as $term) $grouped[$term->slug][]=$item;
    }
    $out='<nav class="stp-topic-nav" aria-label="Themenfilter"><a href="'.esc_url(stp_topic_url()).'"'.(!$slug?' aria-current="page"':'').'>Alle Themen</a>';
    foreach ($terms as $term) $out.='<a href="'.esc_url(stp_topic_url($term->slug)).'"'.($slug===$term->slug?' aria-current="page"':'').'>'.esc_html($term->name).' <small>('.count($grouped[$term->slug]??[]).')</small></a>';
    $out.='</nav>';
    $found=false;
    foreach ($terms as $term) {
        if ($slug && $term->slug!==$slug) continue;
        $found=true; $entries=$grouped[$term->slug]??[];
        if (!$slug && !$entries) continue;
        $out.='<section class="stp-editorial-section stp-theme-section"><div class="stp-home-heading"><h2>'.esc_html($term->name).'</h2>'.(!$slug && count($entries)>3?'<a href="'.esc_url(stp_topic_url($term->slug)).'">Alle '.count($entries).' Beiträge →</a>':'').'</div>';
        $description=trim(wp_strip_all_tags($term->description));
        if ($description) $out.='<p>'.esc_html($description).'</p>';
        $out.=stp_item_list($entries,'Noch keine Beiträge zu diesem Thema.',$slug?0:3).'</section>';
    }
    if (!$slug && !$grouped) $out.='<p class="stp-empty">Noch keine veröffentlichten Inhalte mit Themenzuordnung.</p>';
    if (!$found) $out.='<p>Dieses Thema wurde nicht gefunden. <a href="'.esc_url(stp_topic_url()).'">Alle Themen anzeigen</a></p>';
    return $out;
}
function stp_render_presse() {
    return '<p><a class="stp-text-link" href="'.esc_url(stp_section_url('mitmachen')).'">Pressekontakt →</a></p><section class="stp-editorial-section"><h2>Pressemitteilungen</h2>'.stp_item_list(stp_format_items(['pressemitteilung']),'Noch keine Pressemitteilungen veröffentlicht.').'</section><section class="stp-editorial-section"><h2>Pressespiegel</h2>'.stp_item_list(stp_format_items(['pressespiegel']),'Noch keine Presseberichte eingetragen.').'</section>';
}
function stp_render_kontakt() {
    // One editorial source: public contact block of the original profile page.
    static $rendering=false;
    if ($rendering) return '';
    $id=stp_page_map()['profil']??0;
    if (!stp_public_page_url($id)) return '<p>Kontaktinformationen derzeit nicht verfügbar.</p>';
    foreach (parse_blocks(get_post_field('post_content',$id)) as $block) {
        if (($block['attrs']['anchor']??'')!=='mitmachen') continue;
        $rendering=true;
        try { return do_shortcode(render_block($block)); }
        finally { $rendering=false; }
    }
    return '<p>Kontaktinformationen derzeit nicht verfügbar. <a href="'.esc_url(stp_public_page_url($id)).'">Zum Profil</a></p>';
}

function stp_content_topics($id) {
    $terms=get_the_terms($id,'stp_thema');
    if (!$terms || is_wp_error($terms) || !stp_topic_url()) return '';
    $out='<div class="stp-topic-tags" aria-label="Themen">';
    foreach ($terms as $term) $out.='<a href="'.esc_url(stp_topic_url($term->slug)).'">'.esc_html($term->name).'</a>';
    return $out.'</div>';
}
function stp_render_home_links($show_topics=true) {
    if (!stp_public_page_url(stp_page_map()['work']??0)) return '';
    $out='<nav class="stp-home-shortcuts'.($show_topics?'':' stp-two-shortcuts').'" aria-label="Stadtratsarbeit entdecken">';
    foreach ([['stadtratsarbeit','Stadtratsarbeit','Anträge, Ausschüsse & Bilanz'],['themen','Themen','Anträge und Berichte nach Themen'],['transparenz','Transparenz','Entschädigung, Budget & Ausgaben']] as [$anchor,$label,$desc]) {
        if (($anchor==='themen' && !$show_topics) || !stp_public_page_url(stp_page_map()[stp_section_page($anchor)]??0)) continue;
        $out.='<a href="'.esc_url(stp_section_url($anchor,false)).'"><span><strong>'.esc_html($label).'</strong><small>'.esc_html($desc).'</small></span><span aria-hidden="true">↗</span></a>';
    }
    return $out.'</nav>';
}
function stp_public_profile() {
    $id=stp_page_map()['home']??0;
    if (!stp_public_page_url($id)) return '';
    foreach (parse_blocks(get_post_field('post_content',$id)) as $block) {
        if (($block['attrs']['anchor']??'')!=='start') continue;
        foreach ($block['innerBlocks']??[] as $child) {
            if (in_array('stp-profile',explode(' ',$child['attrs']['className']??''),true)) {
                return '<div class="stp-about-profile">'.render_block($child).'</div>';
            }
        }
    }
    return '';
}

/** Serve the original, lightweight seeded portrait even on sites with an old
 * saved thumbnail block. The editor content and other attachments stay intact. */
function stp_profile_full_portrait($html, $block) {
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '', -1, PREG_SPLIT_NO_EMPTY);
    if (!in_array('stp-profile', $classes, true)) return $html;
    $id = (int)get_option('stp_portrait_attachment');
    if (!$id) return $html;
    $matches = false;
    foreach ($block['innerBlocks'] ?? [] as $child) {
        if (($child['blockName'] ?? '') === 'core/image' && (int)($child['attrs']['id'] ?? 0) === $id) {
            $matches = true;
            break;
        }
    }
    if (!$matches || !($full = wp_get_attachment_image_src($id, 'full'))) return $html;
    $image = new WP_HTML_Tag_Processor($html);
    while ($image->next_tag('IMG')) {
        if (!$image->has_class('wp-image-'.$id)) continue;
        $image->set_attribute('src', $full[0]);
        // The entire supplied portrait is only about 36 KB; a single full-size
        // source avoids WordPress reselecting a blurred historical thumbnail.
        $image->set_attribute('srcset', $full[0].' 1x');
        $image->remove_attribute('sizes');
        $image->set_attribute('width', (int)$full[1]);
        $image->set_attribute('height', (int)$full[2]);
        break;
    }
    return $image->get_updated_html();
}


/** Render the name and mandate as one restrained, text-only identity unit. */
function stp_profile_identity_text($html, $block) {
    $classes=preg_split('/\s+/', $block['attrs']['className']??'', -1, PREG_SPLIT_NO_EMPTY);
    if (!in_array('stp-profile',$classes,true)) return $html;
    $roles=[
        'Stadtrat für PIRATEN &amp; Humanisten e.V. · seit Mai 2026',
        'Stadtrat seit Mai 2026 · Wahlvorschlag: PIRATEN &amp; Humanisten e.V.',
        'Stadtrat seit Mai 2026 · PIRATEN &amp; Humanisten',
    ];
    foreach ($roles as $role) {
        $pattern='~(<h2\b[^>]*>Lukas Küffner</h2>)\s*<p(?:\s[^>]*)?>'.preg_quote($role,'~').'</p>~u';
        if (preg_match_all($pattern,$html)!==1) continue;
        return preg_replace_callback($pattern,function($match) {
            return '<div class="stp-profile-identity"><div class="stp-profile-identity-text">'.$match[1].'<p class="stp-profile-role">Stadtrat für PIRATEN &amp; Humanisten e.V.<br><span>Seit Mai 2026</span></p></div></div>';
        },$html,1);
    }
    return $html;
}


/** Only promote the existing standard name on the portal home. No database
 * migration: custom headlines, profiles and the About page remain editable. */
function stp_design_personal_hero_markup($html) {
    $heading='~(<h1\b[^>]*>)Meine Arbeit im Nürnberger Stadtrat(</h1>)~u';
    $name='~(<div class="stp-profile-identity-text">)<h2\b[^>]*>Lukas Küffner</h2>~u';
    if (preg_match_all($heading,$html)!==1 || preg_match_all($name,$html)!==1) return $html;
    $tag=new WP_HTML_Tag_Processor($html);
    if (!$tag->next_tag() || !$tag->has_class('stp-hero')) return $html;
    $tag->add_class('stp-hero-personal');
    $html=preg_replace($heading,'$1Lukas Küffner$2',$tag->get_updated_html(),1);
    $html=preg_replace($name,'$1',$html,1);
    // Keep the editable links, but remove their stock inline separator so
    // both actions can wrap independently without a stray dot on mobile.
    $actions='~(<p\\b[^>]*>)\\s*(<a\\b[^>]*>Nächste Termine</a>)\\s*(?:·|&middot;|&#0*183;|&#x0*b7;)\\s*(<a\\b[^>]*>Kontakt\\s*(?:&amp;|&#0*38;|&#x0*26;|&)\\s*Sprechstunde</a>)\\s*</p>~ui';
    return preg_replace_callback($actions,function($match) {
        $p=new WP_HTML_Tag_Processor($match[1]);
        $p->next_tag('P');
        $p->add_class('stp-hero-actions');
        return $p->get_updated_html().$match[2].$match[3].'</p>';
    },$html,1);
}
function stp_design_personal_hero($html,$block) {
    if (!in_array('stp-hero',preg_split('/\s+/',$block['attrs']['className']??'',-1,PREG_SPLIT_NO_EMPTY),true)
        || !stp_portal_multipage() || stp_page_key(get_queried_object_id())!=='home' || post_password_required()) return $html;
    return stp_design_personal_hero_markup($html);
}

/** Show only topics attached to genuinely public items; topic names and
 * descriptions come from the same editable taxonomy as the theme archive. */
function stp_home_topics($items) {
    if (!stp_topic_url()) return '';
    $topics=[];
    foreach ($items as $item) {
        $terms=get_the_terms($item['id'],'stp_thema');
        if (!$terms || is_wp_error($terms)) continue;
        foreach ($terms as $term) {
            if (!isset($topics[$term->slug])) $topics[$term->slug]=['term'=>$term,'latest'=>$item];
        }
    }
    if (!$topics) return '';
    $out='<section class="stp-home-topics stp-shell" aria-labelledby="stp-home-topics-title"><div class="stp-home-heading"><h2 id="stp-home-topics-title">Themen meiner Arbeit</h2><a href="'.esc_url(stp_topic_url()).'">Alle Themen →</a></div><div class="stp-topic-grid">';
    foreach (array_slice($topics,0,6) as $entry) {
        $term=$entry['term']; $desc=trim(wp_strip_all_tags($term->description));
        $out.='<a class="stp-home-topic" href="'.esc_url(stp_topic_url($term->slug)).'"><h3>'.esc_html($term->name).'</h3><span aria-hidden="true" class="stp-topic-arrow">↗</span>'.
            '<p>'.esc_html($desc?wp_trim_words($desc,18):$entry['latest']['title']).'</p></a>';
    }
    return $out.'</div></section>';
}
