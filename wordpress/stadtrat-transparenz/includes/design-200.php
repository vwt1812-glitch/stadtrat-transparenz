<?php
defined('ABSPATH') || exit;

// Opt-in layout; existing pages, content, source configuration and REST/RSS are untouched.
function stp_200_enabled() { return (bool)get_option('stp_design_200_enabled') && stp_portal_multipage(); }
function stp_200_register() {
    register_post_type('stp_dossier',[
        'labels'=>['name'=>'Dossiers','singular_name'=>'Dossier','add_new_item'=>'Dossier erstellen','edit_item'=>'Dossier bearbeiten'],
        'public'=>true,'show_in_rest'=>true,'show_in_menu'=>'stp-dashboard','has_archive'=>false,
        'rewrite'=>['slug'=>'vorhaben','with_front'=>false],'query_var'=>false,'map_meta_cap'=>true,'capability_type'=>'post','supports'=>['title','editor','excerpt','thumbnail','revisions','author'],
        'show_in_nav_menus'=>false,
    ]);
}
function stp_200_dossiers() {
    return array_values(array_filter(stp_posts('stp_dossier'),function($p){return $p->post_status==='publish' && !$p->post_password;}));
}
function stp_200_related_ids($id) {
    return array_values(array_unique(array_filter(array_map('absint',(array)get_post_meta($id,'_stp_dossiers',true)))));
}
function stp_200_meta_boxes() {
    add_meta_box('stp-200-dossier','Dossier: Sachstand & Startseite','stp_200_dossier_box','stp_dossier','normal','high');
    foreach (['stp_antrag','stp_bericht'] as $type) add_meta_box('stp-200-links','Zugehörige Dossiers','stp_200_links_box',$type,'side');
}
function stp_200_dossier_box($post) {
    wp_nonce_field('stp_200_dossier','stp_200_nonce');
    echo '<p>Ziel: kurzer Auszug (für Übersichten). Hintergrund: normaler Blockeditor. Beitragsbild optional. Die Chronik entsteht aus zugeordneten Anträgen und Berichten.</p>';
    echo '<p><label for="stp-200-stand">Aktueller Sachstand</label><textarea class="widefat" rows="4" id="stp-200-stand" name="stp_200_stand">'.esc_textarea(get_post_meta($post->ID,'_stp_dossier_stand',true)).'</textarea></p>';
    echo '<p><label>Stand <input type="date" name="stp_200_date" value="'.esc_attr(get_post_meta($post->ID,'_stp_dossier_date',true)).'"></label></p>';
    echo '<p><label><input type="checkbox" name="stp_200_featured" value="1" '.checked(get_post_meta($post->ID,'_stp_dossier_featured',true),'1',false).'> Auf Startseite hervorheben (bis zu drei)</label></p>';
}
function stp_200_links_box($post) {
    wp_nonce_field('stp_200_links','stp_200_link_nonce');
    $ids=stp_200_related_ids($post->ID);
    $dossiers=get_posts(['post_type'=>'stp_dossier','post_status'=>['publish','draft','pending','private'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
    foreach ($dossiers as $dossier) {
        if (!current_user_can('edit_post',$dossier->ID) && ($dossier->post_status!=='publish'||$dossier->post_password)) continue;
        echo '<p><label><input type="checkbox" name="stp_200_dossiers[]" value="'.(int)$dossier->ID.'" '.checked(in_array($dossier->ID,$ids,true),true,false).'> '.esc_html($dossier->post_title).'</label></p>';
    }
    echo '<p>Nur veröffentlichte, ungeschützte Dossiers und Beiträge sind öffentlich miteinander verknüpft.</p>';
}
function stp_200_save($id,$post) {
    if (wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('edit_post',$id)) return;
    if ($post->post_type==='stp_dossier' && isset($_POST['stp_200_nonce']) && is_string($_POST['stp_200_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['stp_200_nonce'])),'stp_200_dossier')) {
        foreach (['stand','date'] as $key) {
            $value=isset($_POST['stp_200_'.$key]) && is_string($_POST['stp_200_'.$key])?wp_unslash($_POST['stp_200_'.$key]):'';
            update_post_meta($id,'_stp_dossier_'.$key,$key==='date'?stp_date($value):sanitize_textarea_field($value));
        }
        update_post_meta($id,'_stp_dossier_featured',isset($_POST['stp_200_featured'])?'1':'0');
    }
    if (in_array($post->post_type,['stp_antrag','stp_bericht'],true) && isset($_POST['stp_200_link_nonce']) && is_string($_POST['stp_200_link_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['stp_200_link_nonce'])),'stp_200_links')) {
        $ids=[];
        foreach (is_array($_POST['stp_200_dossiers']??null)?$_POST['stp_200_dossiers']:[] as $raw) {
            if (!is_scalar($raw)) continue;
            $d=get_post(absint($raw));
            if ($d && $d->post_type==='stp_dossier' && (current_user_can('edit_post',$d->ID)||($d->post_status==='publish'&&!$d->post_password))) $ids[]=$d->ID;
        }
        // Keep links the current editor cannot see/change.
        foreach (stp_200_related_ids($id) as $old) {
            $d=get_post($old);
            if ($d && $d->post_type==='stp_dossier' && !current_user_can('edit_post',$old) && ($d->post_status!=='publish'||$d->post_password)) $ids[]=$old;
        }
        update_post_meta($id,'_stp_dossiers',array_values(array_unique($ids)));
    }
}
function stp_200_enable() {
    if (!stp_portal_multipage()) return new WP_Error('stp_200_portal','Bestehendes mehrseitiges Portal fehlt.');
    if (!stp_lock()) return new WP_Error('stp_200_busy','Ein Import läuft bereits.');
    try {
        if (!get_option('stp_200_seeded')) {
            $specs=[
                ['offene-sitzungen','Öffentliche Sitzungen & Debatten','Öffentliche Sitzungen und Entscheidungen leichter nachvollziehbar machen.',['AN/134/2026','AN/098/2026'],1],
                ['bildung','Schulen & Bildungsangebote','Bildungsangebote sichern und die Schulgemeinschaft beteiligen.',['AN/261/2026','AN/097/2026'],1],
                ['nachtfluglaerm','Nachtfluglärm am Flughafen','Eine verbindliche Kernnachtruhe zwischen Mitternacht und fünf Uhr morgens.',['AN/198/2026'],1],
                ['frankenschnellweg','Bürgerentscheid Frankenschnellweg','Neutrale städtische Informationen bei der Bürgerbeteiligung.',['AN/093/2026'],0],
            ];
            foreach ($specs as [$slug,$title,$goal,$numbers,$featured]) {
                $id=stp_find('stp_dossier','dossier-v200:'.$slug);
                if (!$id) {
                    $id=wp_insert_post(wp_slash(['post_type'=>'stp_dossier','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,'post_excerpt'=>$goal,'comment_status'=>'closed','ping_status'=>'closed','meta_input'=>['_stp_source_key'=>'dossier-v200:'.$slug,'_stp_dossier_featured'=>(string)$featured]]),true);
                    if (is_wp_error($id)) return $id;
                }
                if (get_post_status($id)==='trash') continue;
                foreach ($numbers as $number) {
                    $motion=stp_find('stp_antrag','ris:'.$number);
                    if (!$motion) continue;
                    update_post_meta($motion,'_stp_dossiers',array_values(array_unique(array_merge(stp_200_related_ids($motion),[(int)$id]))));
                }
            }
            update_option('stp_200_seeded',true,false);
        }
        update_option('stp_design_200_enabled',true,false);
        return true;
    } finally { delete_option('stp_import_lock'); }
}
function stp_200_url($key,$args=[]) {
    $url=stp_public_page_url(stp_page_map()[$key]??0);
    return $url && $args ? add_query_arg($args,$url) : $url;
}
function stp_200_link($key,$label,$class='c31-link',$args=[]) {
    $url=stp_200_url($key,$args);
    return $url?'<a class="'.esc_attr($class).'" href="'.esc_url($url).'">'.esc_html($label).'</a>':'';
}
function stp_200_head($title,$key='',$label='',$args=[]) {
    return '<div class="c31-section-head"><h2>'.esc_html($title).'</h2>'.($key?stp_200_link($key,$label,'c31-link',$args):'').'</div>';
}
function stp_200_dossier_card($p,$heading='h3') {
    $stand=get_post_meta($p->ID,'_stp_dossier_stand',true);
    if (!$stand) { $states=[]; foreach (stp_public_content_items() as $item) if ($item['type']==='antrag' && in_array($p->ID,stp_200_related_ids($item['id']),true)) $states[]=$item['status']; $stand=implode(' · ',array_unique($states)); }
    return '<article class="c31-dossier-card"><'.$heading.'><a href="'.esc_url(get_permalink($p)).'">'.esc_html($p->post_title).'</a></'.$heading.'>'.($p->post_excerpt && trim($p->post_excerpt)!==trim($p->post_title)?'<p>'.esc_html($p->post_excerpt).'</p>':'').($stand && trim($stand)!==trim($p->post_excerpt)?'<p class="c31-card-state"><strong>Stand:</strong> '.esc_html(wp_trim_words($stand,18)).'</p>':'').'</article>';
}
function stp_200_story($item,$lead=false) {
    $id=$item['id']; $image=has_post_thumbnail($id)?get_the_post_thumbnail($id,'large',['loading'=>'lazy']):'';
    $format=$item['type']==='antrag'?'Antrag': 'Bericht';
    $terms=get_the_terms($id,'stp_format');
    if ($item['type']==='bericht' && $terms && !is_wp_error($terms)) $format=implode(' · ',wp_list_pluck($terms,'name'));
    return '<article class="c31-story'.($lead?' c31-lead':'').'">'.($image?'<figure class="c31-photo">'.$image.'</figure>':'').'<div class="c31-story-meta">'.esc_html($format.' · '.stp_date_label($item['date'])).'</div><h3><a href="'.esc_url($item['url']).'">'.esc_html($item['title']).'</a></h3>'.($item['summary'] && trim($item['summary'])!==trim($item['title'])?'<p>'.esc_html(wp_trim_words($item['summary'],$lead?35:18)).'</p>':'').'</article>';
}
function stp_200_event_list($events) {
    if (!$events) return '<p>Aktuell keine kommenden Termine eingetragen.</p>';
    $out='<ul class="c31-date-list">';
    foreach ($events as $e) {
        $date=stp_event_time($e['start']); if (!$date) continue;
        $date=$date->setTimezone(stp_berlin());
        $out.='<li><div class="c31-date" aria-hidden="true"><strong>'.esc_html($date->format('d')).'</strong><span>'.esc_html(['Jan','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'][(int)$date->format('n')-1]).'</span></div><div><strong>'.esc_html($e['title']).'</strong><small>'.esc_html(stp_event_label($e).(!empty($e['location'])?' · '.$e['location']:'')).'</small></div></li>';
    }
    return $out.'</ul>';
}
function stp_200_home_activity() {
    $items=stp_public_content_items();
    $reports=array_values(array_filter($items,function($i){return $i['type']==='bericht';}));
    $shown=array_slice($reports?:array_values(array_filter($items,function($i){return $i['type']==='antrag';})),0,3);
    $out='<section class="c31-wrap c31-section c31-home-news">'.stp_200_head($reports?'Aktuelles':'Neue Anträge',$reports?'berichte':'work',$reports?'Alle Beiträge':'Alle Anträge');
    if ($shown) {
        $out.='<div class="c31-news-layout">'.stp_200_story($shown[0],true).'<div class="c31-news-list">';
        foreach (array_slice($shown,1) as $item) $out.=stp_200_story($item);
        $out.='</div></div>';
    } else $out.='<p>Noch keine Beiträge veröffentlicht.</p>';
    $out.='</section>';
    $featured=array_values(array_filter(stp_200_dossiers(),function($p){return get_post_meta($p->ID,'_stp_dossier_featured',true)==='1';}));
    if ($featured) {
        $out.='<section class="c31-dossier-band"><div class="c31-wrap c31-section">'.stp_200_head('Meine Vorhaben','topics','Alle Dossiers').'<div class="c31-dossier-grid">';
        foreach (array_slice($featured,0,3) as $p) $out.=stp_200_dossier_card($p);
        $out.='</div></div></section>';
    }
    return $out.'<section class="c31-wrap c31-section c31-home-dates">'.stp_200_head('Nächste Termine','termine','Zum Kalender').stp_200_event_list(array_slice(stp_events(),0,3)).'</section>';
}
function stp_200_home($blocks) {
    $out=''; $activity=false;
    foreach ($blocks as $block) {
        $anchor=$block['attrs']['anchor']??'';
        if ($anchor==='start') {
            $intro=null; $profile=null; $extras=[];
            foreach ($block['innerBlocks']??[] as $child) {
                $classes=explode(' ',$child['attrs']['className']??'');
                if (in_array('stp-intro',$classes,true)) $intro=$child;
                elseif (in_array('stp-profile',$classes,true)) $profile=$child;
                else $extras[]=$child;
            }
            if ($intro && $profile) {
                $copy=''; $image='';
                foreach ($intro['innerBlocks']??[] as $child) {
                    $plain=trim(wp_strip_all_tags($child['innerHTML']??''));
                    if (in_array($plain,['Meine Arbeit im Nürnberger Stadtrat','Transparenz schaffen. Vertrauen stärken.'],true)) $copy.='<h1>Meine Arbeit<br>für <span>Nürnberg.</span></h1>';
                    elseif ($plain==='Hier informiere ich über meine Anträge, Ausschussarbeit, öffentliche Termine und die Verwendung meines Mandatsbudgets.') $copy.='<p>Seit Mai 2026 bin ich Stadtratsmitglied für PIRATEN &amp; Humanisten e.V. in Nürnberg. Ich setze mich für eine transparente, digitale und lebenswerte Stadt ein.</p>';
                    elseif ($plain==='Nächste Termine · Kontakt &amp; Sprechstunde' || html_entity_decode($plain,ENT_QUOTES,'UTF-8')==='Nächste Termine · Kontakt & Sprechstunde') $copy.=stp_200_link('profil','Über mich','c31-button');
                    else $copy.=render_block($child);
                }
                // Editor-selected image; original source instead of historical thumbnail.
                foreach ($profile['innerBlocks']??[] as $child) if (($child['blockName']??'')==='core/image') {
                    $attachment=(int)($child['attrs']['id']??0);
                    $attributes=['loading'=>'eager','decoding'=>'async'];
                    if ($attachment && $attachment===(int)get_option('stp_portrait_attachment') && ($full=wp_get_attachment_image_src($attachment,'full'))) $attributes['srcset']=$full[0].' 1x';
                    $image=$attachment?wp_get_attachment_image($attachment,'full',false,$attributes):render_block($child);
                    if ($image) break;
                }
                $out.='<section id="start" class="c31-wrap c31-hero'.($image?'':' stp-hero-no-image').'"><div class="c31-hero-copy">'.$copy.'</div>'.($image?'<figure class="c31-portrait">'.$image.'</figure>':'').'</section>';
                foreach ($extras as $extra) $out.='<div class="c31-wrap">'.render_block($extra).'</div>';
                continue;
            }
        }
        if ($anchor==='aktuelles-uebersicht' && trim(wp_strip_all_tags($block['innerHTML']??''))==='') {
            $children=array_values(array_filter($block['innerBlocks']??[],function($b){return !empty($b['blockName']);}));
            if (count($children)===1 && trim($children[0]['innerHTML']??'')==='[stadtrat_start]') {
                $out.=stp_200_home_activity(); $activity=true; continue;
            }
        }
        // Only suppress the exact original statistics block; customised blocks stay visible.
        $children=$block['innerBlocks']??[];
        if (count($children)===2 && trim(wp_strip_all_tags($children[0]['innerHTML']??''))==='Auf einen Blick' && trim($children[1]['innerHTML']??'')==='[stadtrat_ueberblick]') continue;
        if (!empty($block['blockName']) || trim($block['innerHTML']??'')!=='') $out.='<div class="c31-wrap">'.render_block($block).'</div>';
    }
    return stp_portal_page_links(do_shortcode($out.(!$activity?stp_200_home_activity():'').'<div class="c31-wrap">'.stp_launch_job_link().'</div>'));
}
function stp_200_tabs($key,$parameter,$choices,$selected,$extra=[]) {
    $out='<nav class="c31-filter-tabs" aria-label="'.esc_attr($parameter==='stp_view'?'Stadtratsarbeit':'Auswahl').'">';
    foreach ($choices as $value=>$label) {
        $url=stp_200_url($key,$extra+($value!==''?[$parameter=>(string)$value]:[]));
        $out.='<a href="'.esc_url($url).'"'.((string)$value===(string)$selected?' aria-current="page"':'').'>'.esc_html($label).'</a>';
    }
    return $out.'</nav>';
}
function stp_200_archive($key='work') {
    $items=array_values(array_filter(stp_public_content_items(),function($i){return $i['type']==='antrag';}));
    $years=[]; foreach ($items as $i) $years[substr($i['date'],0,4)]=substr($i['date'],0,4);
    $query=wp_html_excerpt(stp_request_string('stp_suche'),240,'');
    $year=stp_request_string('stp_jahr'); $status=stp_request_string('stp_status'); $topic=stp_request_string('stp_thema'); $dossier=stp_request_string('stp_dossier_filter');
    $topics=get_terms(['taxonomy'=>'stp_thema','hide_empty'=>true]); $choices=[];
    if (!is_wp_error($topics)) foreach ($topics as $term) $choices[$term->slug]=$term->name;
    $dossiers=[]; foreach (stp_200_dossiers() as $p) $dossiers[$p->ID]=$p->post_title;
    $items=array_values(array_filter($items,function($i) use($year,$status,$topic,$dossier,$dossiers){
        return (!$year || substr($i['date'],0,4)===$year) && (!$status || stp_status(stp_meta($i['id'],'status'))===$status) &&
            (!$topic || stp_item_has_term($i['id'],'stp_thema',$topic)) && (!$dossier || (isset($dossiers[$dossier]) && in_array((int)$dossier,stp_200_related_ids($i['id']),true)));
    }));
    if ($query!=='') $items=stp_search_public_items($items,$query);
    [$action,$hidden]=stp_get_form_target(stp_200_url($key));
    $select=function($name,$label,$values,$current){
        $h='<label>'.esc_html($label).'<select name="'.esc_attr($name).'"><option value="">Alle</option>';
        foreach ($values as $v=>$l) $h.='<option value="'.esc_attr($v).'" '.selected((string)$v,$current,false).'>'.esc_html($l).'</option>';
        return $h.'</select></label>';
    };
    $out='<h2 id="inhaltssuche">Anträge &amp; Anfragen</h2><form class="c31-archive-filter" method="get" action="'.esc_url($action).'">'.$hidden.'<div class="c31-filters"><label>Suche<input type="search" name="stp_suche" value="'.esc_attr($query).'" placeholder="Thema, Aktenzeichen …"></label>'.$select('stp_jahr','Jahr',$years,$year).$select('stp_status','Status',stp_statuses(),$status).'<button class="c31-button" type="submit">Filtern</button></div><details class="c31-extra-filter"'.($topic||$dossier?' open':'').'><summary>Weitere Filter</summary><div class="c31-filters">'.$select('stp_thema','Thema',$choices,$topic).$select('stp_dossier_filter','Dossier',$dossiers,$dossier).'</div></details>'.stp_200_link($key,'Filter zurücksetzen').'</form>';
    $count=count($items); $pages=max(1,(int)ceil($count/12)); $page=min($pages,max(1,(int)stp_request_string('stp_seite','1')));
    $out.='<p class="c31-note">'.esc_html($count).' Einträge</p><div class="c31-motion-list">';
    foreach (array_slice($items,($page-1)*12,12) as $item) {
        $id=$item['id'];
        $out.='<article><div class="c31-motion-date">'.esc_html(stp_date_label($item['date'])).'<small>'.esc_html(stp_meta($id,'nummer')).'</small></div><div><h2><a href="'.esc_url($item['url']).'">'.esc_html($item['title']).'</a></h2><p>'.esc_html(stp_meta($id,'gremium')).'</p></div><p class="c31-motion-state">'.esc_html($item['status']).'</p></article>';
    }
    if (!$count) $out.='<p>Keine passenden Anträge gefunden.</p>';
    $out.='</div>';
    if ($pages>1) {
        $args=array_filter(['stp_suche'=>$query,'stp_jahr'=>$year,'stp_status'=>$status,'stp_thema'=>$topic,'stp_dossier_filter'=>$dossier]);
        $out.='<nav class="c31-filter-tabs" aria-label="Ergebnisseiten">';
        if ($page>1) $out.=stp_200_link($key,'Zurück','c31-link',$args+['stp_seite'=>$page-1]);
        $out.='<span>Seite '.esc_html($page).' von '.esc_html($pages).'</span>';
        if ($page<$pages) $out.=stp_200_link($key,'Weiter','c31-link',$args+['stp_seite'=>$page+1]);
        $out.='</nav>';
    }
    return $out;
}
// Recognise only unformatted stock paragraphs. Preserve linked, styled or
// individually edited blocks instead of guessing at their editorial intent.
function stp_200_stock_paragraph($block,$text) {
    return ($block['blockName']??'')==='core/paragraph' &&
        preg_match('~^\s*<p>[^<]*</p>\s*$~u',$block['innerHTML']??'') &&
        html_entity_decode(trim(wp_strip_all_tags($block['innerHTML'])),ENT_QUOTES,'UTF-8')===$text;
}
function stp_200_ag_intro($blocks) {
    $seat='Meine Sitze in den Ausschüssen erhalte ich über die politbande.';
    $group='Als Einzelstadtrat arbeite ich mit Mitgliedern von politbande, Tierschutzpartei und Linke Liste in der internen Ausschussgemeinschaft zusammen. Fünf Stadtratsmitglieder nutzen gemeinsam ein Büro und erhalten zweckgebundene Mittel für ihre Stadtratsarbeit.';
    $role='Die Stadt führt die Bunte AG nicht als reguläre, sondern als interne Ausschussgemeinschaft innerhalb der Verwaltung. Die Ausschusssitze selbst laufen über die politbande.';
    $has_role=false;
    foreach ($blocks as $child) if (stp_200_stock_paragraph($child,$role)) $has_role=true;
    $out=''; $done=[];
    foreach ($blocks as $child) {
        $plain=trim(wp_strip_all_tags($child['innerHTML']??''));
        if (in_array($plain,['Ausschüsse: Wo ich direkt mitarbeite','Bunte AG: interne Ausschussgemeinschaft','[stadtrat_ausschuesse]'],true)) continue;
        if (stp_200_stock_paragraph($child,$seat)) {
            if (!$has_role && empty($done['seat'])) $out.='<p>Meine Ausschusssitze laufen über die politbande.</p>';
            $done['seat']=true;
        } elseif (stp_200_stock_paragraph($child,$group)) {
            if (empty($done['group'])) $out.='<p>Als Einzelstadtrat arbeite ich in der Bunten AG mit anderen Stadtratsmitgliedern zusammen. Gemeinsam nutzen wir ein Stadtratsbüro.</p>';
            $done['group']=true;
        } elseif (stp_200_stock_paragraph($child,$role)) {
            if (empty($done['role'])) $out.='<p>Die Stadt führt die Bunte AG als interne Ausschussgemeinschaft. Meine Ausschusssitze laufen über die politbande.</p>';
            $done['role']=true;
        } else $out.=do_shortcode(render_block($child));
    }
    return $out;
}
function stp_200_committees() {
    // The existing editable text is the single source. Condense only stock
    // paragraphs at rendering; the membership overview supplies names/counts.
    $source=stp_page_map()['transparenz']??0; $extra='';
    if (stp_public_page_url($source)) foreach (parse_blocks(get_post_field('post_content',$source)) as $block) {
        if (($block['attrs']['anchor']??'')!=='ausschuesse') continue;
        $extra.=stp_200_ag_intro($block['innerBlocks']??[]);
    }
    $members=get_option('stp_200_ag_members',stp_200_default_members());
    $total=array_sum(array_map(function($m){return (int)($m['count']??0);},(array)$members));
    $out='<section class="c31-ag"><div><h2>Die Bunte AG</h2>'.$extra.'<p>'.stp_200_link('transparenz','Finanzierung meiner Mandatsarbeit').'</p></div><div class="c31-ag-members"><h3>'.esc_html($total).' Stadtratsmitglieder</h3><ul>';
    // Editable through a single WordPress option (see AG panel on the dashboard).
    foreach ((array)$members as $i=>$member) {
        if (!is_array($member)) continue;
        $out.='<li><span class="c31-ag-key key-'.(int)$i.'" aria-hidden="true"></span><span>'.esc_html($member['name']??'').'</span><strong>'.esc_html($member['count']??'').'</strong></li>';
    }
    $out.='</ul></div></section><section class="c31-committee-section"><h2>Meine Ausschüsse &amp; Kommissionen</h2><div class="c31-committee-grid">';
    $events=stp_events();
    foreach (array_reverse(stp_posts('stp_gremium')) as $p) {
        $url=stp_https(stp_meta($p->ID,'ris')); $next=stp_next_session(stp_meta($p->ID,'muster'),$events);
        $out.='<article><span class="c31-note">'.esc_html(stp_meta($p->ID,'art')).'</span><h3>'.esc_html($p->post_title).'</h3><p>'.esc_html(stp_text($p)).'</p>'.($next?'<p class="c31-next"><strong>Nächste Sitzung</strong><br>'.esc_html(stp_event_label($next)).'</p>':'').($url?'<a class="c31-link" href="'.esc_url($url).'">Gremium im Ratsinformationssystem</a>':'').'</article>';
    }
    return $out.'</div></section>';
}
function stp_200_default_members() { return [['name'=>'politbande','count'=>2],['name'=>'Linke Liste','count'=>1],['name'=>'Tierschutzpartei','count'=>1],['name'=>'Lukas Küffner · PIRATEN & Humanisten e.V.','count'=>1]]; }
function stp_200_ag_menu() {
    add_submenu_page('stp-dashboard','Bunte AG','Bunte AG','edit_others_posts','stp-200-ag','stp_200_ag_screen');
}
function stp_200_ag_screen() {
    if (!current_user_can('edit_others_posts')) return;
    if (isset($_POST['stp_200_ag_nonce']) && is_string($_POST['stp_200_ag_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['stp_200_ag_nonce'])),'stp_200_ag')) {
        $members=[];
        $names=is_array($_POST['stp_200_names']??null)?$_POST['stp_200_names']:[];
        $counts=is_array($_POST['stp_200_counts']??null)?$_POST['stp_200_counts']:[];
        foreach (array_slice($names,0,20,true) as $i=>$name) {
            if (!is_string($name)||!is_scalar($counts[$i]??null)) continue;
            $name=sanitize_text_field(wp_unslash($name)); $count=min(100,max(0,(int)$counts[$i]));
            if ($name && $count) $members[]=['name'=>$name,'count'=>$count];
        }
        update_option('stp_200_ag_members',$members,false); echo '<div class="notice notice-success"><p>Gespeichert.</p></div>';
    }
    $members=get_option('stp_200_ag_members',stp_200_default_members());
    echo '<div class="wrap"><h1>Bunte AG</h1><p>Zusammensetzung der internen Ausschussgemeinschaft. Beschreibung im bestehenden Abschnitt Ausschüsse auf der Seite Transparenz bearbeiten, Gremien unter Stadtrat.</p><form method="post">';
    wp_nonce_field('stp_200_ag','stp_200_ag_nonce');
    echo '<table class="widefat"><thead><tr><th>Mitglied / Zugehörigkeit</th><th>Sitze</th></tr></thead><tbody>';
    foreach (array_merge((array)$members,array_fill(0,2,['name'=>'','count'=>0])) as $m) echo '<tr><td><input class="regular-text" aria-label="Mitglied oder Zugehörigkeit" name="stp_200_names[]" value="'.esc_attr($m['name']).'"></td><td><input type="number" min="0" max="100" aria-label="Sitze" name="stp_200_counts[]" value="'.esc_attr($m['count']).'"></td></tr>';
    echo '</tbody></table>'; submit_button(); echo '</form></div>';
}
function stp_200_work() {
    $view=stp_request_string('stp_view');
    if (!in_array($view,['','ausschuesse','bilanz'],true)) $view='';
    $out=stp_200_tabs('work','stp_view',[''=>'Anträge & Anfragen','ausschuesse'=>'Ausschüsse & Bunte AG','bilanz'=>'Arbeitsbilanz'],$view);
    if ($view==='ausschuesse') return $out.stp_200_committees();
    if ($view==='bilanz') {
        $items=stp_public_content_items(); $years=[]; foreach ($items as $i) $years[substr($i['date'],0,4)]=substr($i['date'],0,4);
        $year=stp_request_string('jahr',wp_date('Y')); if ($year!=='alle'&&!isset($years[$year])) $year='alle';
        $selected=array_values(array_filter($items,function($i) use($year){return $i['type']==='antrag' && ($year==='alle'||substr($i['date'],0,4)===$year);}));
        $out.='<div class="c31-section-head" id="bilanz"><h2>Arbeitsbilanz</h2>'.stp_200_tabs('work','jahr',['alle'=>'Gesamt']+$years,$year,['stp_view'=>'bilanz']).'</div><div class="c31-balance"><div class="c31-balance-total"><strong>'.count($selected).'</strong><span>Erfasste Anträge und Anfragen</span></div><dl>';
        $groups=[]; foreach ($selected as $i) $groups[stp_status(stp_meta($i['id'],'status'))][]=$i;
        foreach ($groups as $status=>$entries) $out.='<div><dt>'.esc_html(stp_statuses()[$status]).'</dt><dd>'.count($entries).'</dd></div>';
        $out.='</dl></div><p class="c31-note">Erfasste Inhalte und aktueller dokumentierter Status, keine vollständige Erfolgsquote.</p><section class="c31-balance-list"><h2>Dokumentierte Ergebnisse und offene Vorhaben</h2>';
        foreach ($groups as $status=>$entries) $out.='<details><summary>'.esc_html(stp_statuses()[$status]).' ('.count($entries).')</summary>'.stp_item_list($entries,'').'</details>';
        return $out.'</section><p>'.stp_200_link('berichte','Monatsberichte','c31-link',['stp_format'=>'monatsbericht']).'</p>';
    }
    return $out.stp_200_archive();
}
function stp_200_topics() {
    if (stp_request_string('thema')!==''||stp_request_string('stp_topics')==='1') return stp_200_link('topics','Alle Dossiers').stp_render_themen();
    $out='<div class="c31-dossier-overview">';
    foreach (stp_200_dossiers() as $p) $out.=stp_200_dossier_card($p,'h2');
    return $out.'</div><p>'.stp_200_link('topics','Anträge und Berichte nach Themen','c31-link',['stp_topics'=>'1']).'</p>';
}
function stp_200_dossier_detail($id) {
    $stand=get_post_meta($id,'_stp_dossier_stand',true); $date=get_post_meta($id,'_stp_dossier_date',true);
    $out=$stand?'<section class="c31-dossier-stand"><h2>Aktueller Stand</h2>'.wpautop(esc_html($stand)).($date?'<small>Stand: '.esc_html(stp_date_label($date)).'</small>':'').'</section>':'';
    $rows=[]; $reports=[];
    foreach (stp_public_content_items() as $item) {
        if (!in_array($id,stp_200_related_ids($item['id']),true)) continue;
        if ($item['type']==='bericht') {$reports[]=$item; continue;}
        $rows[]=['date'=>$item['date'],'title'=>$item['title'],'url'=>$item['url'],'kind'=>stp_meta($item['id'],'art')?:'Antrag','result'=>'Eingereicht'];
        foreach ((array)stp_meta($item['id'],'beratungen',[]) as $meeting) {
            if (!is_array($meeting)||!stp_date($meeting['datum']??'')) continue;
            $rows[]=['date'=>$meeting['datum'],'title'=>$item['title'],'url'=>$item['url'],'kind'=>!empty($meeting['beschluss'])?'Beratung / Beschluss':'Angesetzte Beratung','result'=>$meeting['beschluss']??'Kein Ergebnis erfasst'];
        }
        if (!$stand && $item['result']) $out.='<p class="c31-note">'.esc_html($item['title'].': '.$item['result']).'</p>';
    }
    usort($rows,function($a,$b){return strcmp($b['date'],$a['date']);});
    $out.='<section class="c31-history"><h2>Chronik</h2><ol class="c31-chronik">';
    foreach ($rows as $r) $out.='<li><div class="c31-chronik-date">'.esc_html(stp_date_label($r['date'])).'</div><div class="c31-chronik-event"><span>'.esc_html($r['kind']).'</span><h3><a href="'.esc_url($r['url']).'">'.esc_html($r['title']).'</a></h3></div><p class="c31-chronik-result">'.esc_html($r['result']).'</p></li>';
    $out.='</ol>'.(!$rows?'<p>Noch keine öffentlichen Anträge zugeordnet.</p>':'').'</section>';
    return $out.($reports?'<section class="c31-related-links"><h2>Beiträge zum Thema</h2>'.stp_item_list($reports,'').'</section>':'');
}
function stp_200_backlinks($id) {
    $links=''; foreach (stp_200_dossiers() as $p) if (in_array($p->ID,stp_200_related_ids($id),true)) $links.='<a class="c31-link" href="'.esc_url(get_permalink($p)).'">'.esc_html($p->post_title).'</a>';
    return $links?'<section class="c31-related-links"><h2>Zugehörige Dossiers</h2>'.$links.'</section>':'';
}
function stp_200_calendar() {
    $groups=[]; $years=[]; $year=stp_request_string('stp_jahr');
    foreach (stp_events() as $e) {
        $date=stp_event_time($e['start']); if (!$date) continue;
        $date=$date->setTimezone(stp_berlin()); $y=$date->format('Y'); $years[$y]=$y;
        if ($year && $year!==$y) continue;
        $key=$date->format('Y-m'); $groups[$key]['label']=['Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'][(int)$date->format('n')-1].' '.$y; $groups[$key]['events'][]=$e;
    }
    $out=stp_200_tabs('termine','stp_jahr',[''=>'Alle kommenden Termine']+$years,$year);
    foreach ($groups as $group) $out.='<section class="c31-calendar-month"><h2>'.esc_html($group['label']).'</h2>'.stp_200_event_list($group['events']).'</section>';
    return $out.(!$groups?'<p>Keine kommenden Termine eingetragen.</p>':'');
}
function stp_200_news() {
    $formats=[''=>'Alle','bericht'=>'Berichte','monatsbericht'=>'Monatsberichte','rede'=>'Reden','video'=>'Videos','pressemitteilung'=>'Pressemitteilungen','pressespiegel'=>'Pressespiegel'];
    $format=stp_request_string('stp_format'); if (!isset($formats[$format])) $format='';
    $items=array_values(array_filter(stp_public_content_items(),function($i) use($format){return $i['type']==='bericht' && (!$format||stp_item_has_term($i['id'],'stp_format',$format));}));
    $out=stp_200_tabs('berichte','stp_format',$formats,$format).'<div class="c31-dossier-overview">';
    foreach ($items as $i) $out.=stp_200_story($i);
    return $out.'</div>'.(!$items?'<p>Noch keine Beiträge in dieser Auswahl veröffentlicht.</p>':'').'<p>'.stp_200_link('press','Presse & Medien').'</p>';
}
function stp_200_budget() {
    // Preserve the actual installed provider (including its year navigation, categories,
    // status and financial figures). Never infer a zero or sum unrelated local entries.
    $reimbursement=trim((string)get_option('stp_200_reimbursement',''));
    $reimbursement='<section class="c31-reimburse"><h2>Nachteilsausgleich</h2><p>'.esc_html($reimbursement?:'Neben der monatlichen Aufwandsentschädigung gibt es einen Nachteilsausgleich für Sitzungen. Angaben zur Höhe und zu den Voraussetzungen werden noch ergänzt.').'</p></section>';
    if (!stp_ag_budget_provider()) return '<div class="stp-widget">'.stp_render_budget().'</div>'.$reimbursement;
    $html=do_shortcode('[ag_budget]');
    $b=stp_budget(); $text=wp_strip_all_tags($html); $out='';
    if (stripos($text,'Aufwandsentschädigung')===false || stripos($text,'Arbeitsbudget')===false) {
        $out.='<div class="c31-finance-grid">';
        if (stripos($text,'Aufwandsentschädigung')===false) $out.='<article><h2>Meine Aufwandsentschädigung</h2><div class="c31-money">'.esc_html(stp_euro($b['entschaedigung'])).' <small>pro Monat</small></div></article>';
        if (stripos($text,'Arbeitsbudget')===false) $out.='<article><h2>Mein Anteil am Arbeitsbudget der Bunten AG</h2><div class="c31-money">'.esc_html(stp_euro($b['anspruch'])).' <small>pro Monat</small></div>'.($b['anspruch_stand']?'<p class="c31-note">Stand: '.esc_html($b['anspruch_stand']).'</p>':'').'</article>';
        $out.='</div>';
    }
    if (stripos($text,'Nachteilsausgleich')!==false) $reimbursement='';
    $manual=stp_posts('stp_ausgabe');
    $details=$manual?'<details class="c31-local-expenses"><summary>Separat veröffentlichte Einzelbuchungen</summary><p>Diese Einträge werden nicht zur Buchhaltungssumme hinzugerechnet.</p>'.stp_render_expenses(true).'</details>':'';
    return $out.'<section class="c31-expenses">'.$html.'</section>'.$reimbursement.$details;
}
// Apply new views only inside the new portal template, not on unrelated pages,
// public APIs, feeds or other shortcodes consuming the same data.
function stp_200_shortcode($pre,$tag,$attr,$match) {
    if ($pre!==false || empty($GLOBALS['stp_200_rendering'])) return $pre;
    $map=['stadtrat_arbeit'=>'stp_200_work','stadtrat_themen'=>'stp_200_topics','stadtrat_antraege'=>'stp_200_archive','stadtrat_berichte'=>'stp_200_news','stadtrat_termine'=>'stp_200_calendar','stadtrat_budget'=>'stp_200_budget','stadtrat_start'=>'stp_200_home_activity'];
    if (!isset($map[$tag])) return $pre;
    return $tag==='stadtrat_antraege'?stp_200_archive('antraege'):call_user_func($map[$tag]);
}
function stp_200_prune_stock_paragraphs($blocks,$text) {
    $out=[];
    foreach ($blocks as $block) {
        if (stp_200_stock_paragraph($block,$text)) continue;
        if (!empty($block['innerBlocks']) && isset($block['innerContent']) &&
            count(array_filter($block['innerContent'],function($part){return $part===null;}))===count($block['innerBlocks'])) {
            $children=[]; $parts=[]; $i=0;
            foreach ($block['innerContent'] as $part) {
                if ($part!==null) {$parts[]=$part; continue;}
                $remaining=stp_200_prune_stock_paragraphs([$block['innerBlocks'][$i++]],$text);
                if ($remaining) {$parts[]=null; $children[]=$remaining[0];}
            }
            $block['innerBlocks']=$children;
            $block['innerContent']=$parts;
        }
        $out[]=$block;
    }
    return $out;
}
function stp_200_page_content($id,$key) {
    if (post_password_required($id)) return get_the_password_form($id);
    $content=get_post_field('post_content',$id);
    if ($key==='home') return stp_200_home(parse_blocks($content));
    if ($key==='transparenz') {
        $blocks=array_values(array_filter(parse_blocks($content),function($b){return ($b['attrs']['anchor']??'')!=='ausschuesse';}));
        foreach ($blocks as &$block) {
            if (($block['attrs']['anchor']??'')!=='transparenz') continue;
            $inner=$block['innerBlocks']??[];
            if ($inner && ($inner[0]['blockName']??'')==='core/heading' && html_entity_decode(trim(wp_strip_all_tags($inner[0]['innerHTML']??'')),ENT_QUOTES,'UTF-8')==='Geld & Budget') {
                // Use serialized inner blocks when removing the redundant stock heading,
                // leave edited content and its original block markup in the database.
                array_shift($block['innerBlocks']);
                foreach ($block['innerContent'] as $index=>$part) if ($part===null) { unset($block['innerContent'][$index]); break; }
            }
        }
        unset($block);
        $content=serialize_blocks($blocks);
        $content.='<p id="ausschuesse">'.stp_200_link('work','Mehr zur Bunten AG und meinen Ausschüssen','c31-link',['stp_view'=>'ausschuesse']).'</p>';
    }
    $redundant=[
        'work'=>'Anträge und Anfragen, Reden, Ausschüsse und Berichte aus meiner Arbeit im Nürnberger Stadtrat.',
        'topics'=>'Anträge und Berichte nach Themen. Die Zuordnung wird redaktionell gepflegt.',
        'press'=>'Veröffentlichte Pressemitteilungen und Beiträge im Pressespiegel.',
        'termine'=>'Hier stehen die öffentlichen Termine meiner Stadtratsarbeit, einschließlich Sitzungen, Gesprächen und weiteren mandatsbezogenen Veranstaltungen.',
        'profil'=>'Schwerpunkte meiner Arbeit im Nürnberger Stadtrat: Transparenz, Bildung, Beteiligung, Mobilität, soziale Stadt, Bürgerrechte und Open Source.',
    ];
    if (isset($redundant[$key])) $content=serialize_blocks(stp_200_prune_stock_paragraphs(parse_blocks($content),$redundant[$key]));
    return apply_filters('the_content',$content);
}
add_action('init','stp_200_register');
add_action('admin_menu','stp_200_ag_menu');
add_action('add_meta_boxes','stp_200_meta_boxes');
add_action('save_post','stp_200_save',20,2);
add_filter('pre_do_shortcode_tag','stp_200_shortcode',10,4);

function stp_200_footer_social() {
    $id=stp_page_map()['home']??0;
    if (!stp_public_page_url($id)) return '';
    foreach (parse_blocks(get_post_field('post_content',$id)) as $b) {
        if (($b['attrs']['anchor']??'')!=='start') continue;
        foreach ($b['innerBlocks']??[] as $child) {
            if (!in_array('stp-profile',explode(' ',$child['attrs']['className']??''),true)) continue;
            $out='';
            foreach ($child['innerBlocks']??[] as $p) {
                if (($p['blockName']??'')!=='core/paragraph') continue;
                $html=$p['innerHTML']??'';
                if (strpos($html,'href=')!==false) $out.=wp_kses($html,['p'=>[],'a'=>['href'=>true,'rel'=>true,'title'=>true,'class'=>true]]);
            }
            return $out?'<div class="c31-social" aria-label="Kontakt und Social Media">'.$out.'</div>':'';
        }
    }
    return '';
}
