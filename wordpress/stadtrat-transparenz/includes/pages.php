<?php
defined('ABSPATH') || exit;

// WordPress pages, not virtual routes: redaction can use the native block editor.
function stp_base_page_specs() {
    return [
        'home'=>['Startseite','stadtrat-start',[]],
        'antraege'=>['Anträge','antraege',['antraege']],
        'berichte'=>['Aktuelles','aktuelles',['berichte']],
        'termine'=>['Termine','termine',['termine']],
        'transparenz'=>['Transparenz','transparenz',['transparenz','ausschuesse']],
        'profil'=>['Über mich','ueber-mich',['arbeit','mitmachen']],
    ];
}
function stp_editorial_page_specs() {
    return [
        'work'=>['Stadtratsarbeit','stadtratsarbeit',['stadtratsarbeit']],
        'topics'=>['Themen','themen',['themen']],
        'press'=>['Presse','presse',['presse']],
        'contact'=>['Kontakt','kontakt',['kontakt']],
    ];
}
function stp_page_specs() { return stp_base_page_specs()+stp_editorial_page_specs(); }
function stp_page_map() {
    $map = get_option('stp_multipage_pages', []);
    return is_array($map) ? array_intersect_key(array_map('intval',$map), stp_page_specs()) : [];
}
function stp_page_key($id) {
    $key = array_search((int)$id,stp_page_map(),true);
    return $key === false ? '' : $key;
}
function stp_section_page($section) {
    foreach (stp_page_specs() as $key=>$spec) if (in_array($section,$spec[2],true)) return $key;
    return $section === 'start' ? 'home' : '';
}
function stp_public_page_url($id) {
    return $id && get_post_type($id)==='page' && get_post_status($id)==='publish' && !get_post_field('post_password',$id) ? get_permalink($id) : '';
}
function stp_section_url($section, $with_anchor = true) {
    $map = stp_page_map();
    if ($section==='mitmachen' && ($contact=stp_public_page_url($map['contact']??0))) return $contact;
    $key = stp_section_page($section);
    $url = stp_public_page_url($map[$key] ?? 0);
    if ($url) return $url.($with_anchor && $section!=='start' && in_array($key,['transparenz','profil'],true)?'#'.$section:'');
    // Legacy standalone page and shortcodes still work before migration.
    $home = stp_public_page_url((int)get_option('stp_portal_page'));
    if (!$home) return '#'.$section;
    return $home.($section==='start'?'':'#'.$section);
}
function stp_portal_multipage() {
    $map=stp_page_map();
    return !empty($map['home']) && stp_portal_id()===$map['home'];
}
function stp_promote_section_heading(&$blocks) {
    // Retain the editorial heading verbatim, but make it the page's primary heading.
    foreach ($blocks as &$block) {
        if (($block['blockName'] ?? '')==='core/heading' && (int)($block['attrs']['level'] ?? 2)===2) {
            $block['attrs']['level']=1;
            $block['innerHTML']=preg_replace('/(<\/?h)2(?=[\s>])/', '${1}1',$block['innerHTML']);
            foreach ($block['innerContent'] as &$html) if (is_string($html)) $html=preg_replace('/(<\/?h)2(?=[\s>])/', '${1}1',$html);
            return true;
        }
        if (!empty($block['innerBlocks']) && stp_promote_section_heading($block['innerBlocks'])) return true;
    }
    return false;
}
function stp_has_primary_heading($blocks) {
    foreach ($blocks as $block) {
        if (($block['blockName'] ?? '')==='core/heading' && (int)($block['attrs']['level'] ?? 2)===1) return true;
        if (!empty($block['innerBlocks']) && stp_has_primary_heading($block['innerBlocks'])) return true;
    }
    return false;
}
function stp_create_portal_page($key,$title,$slug,$content) {
    $id=stp_find('page','portal-v2:'.$key);
    if ($id) {
        if (get_post_status($id)==='trash') return new WP_Error('stp_page_trash','Eine bereits erstellte Portalseite liegt im Papierkorb. Bitte prüfen.');
        return $id; // Never replace an already edited page.
    }
    return wp_insert_post(wp_slash([
        'post_type'=>'page','post_title'=>$title,'post_name'=>$slug,'post_status'=>'draft',
        'post_content'=>$content,'comment_status'=>'closed','ping_status'=>'closed',
        'meta_input'=>['_stp_source_key'=>'portal-v2:'.$key,'_wp_page_template'=>'stp-portal.php'],
    ]),true);
}
/** Copies original blocks into new pages, retaining the ENTIRE original page as backup.
 * Nothing is republished or overwritten by subsequent plugin upgrades. */
function stp_migrate_portal_pages($publish = false) {
    if (stp_page_map()) return 'Mehrseitiges Portal ist bereits eingerichtet. Inhalte bleiben unverändert.';
    if (!stp_lock()) return new WP_Error('stp_busy','Ein Import läuft bereits.');
    try {
        $old_id=(int)get_option('stp_portal_page');
        $old=get_post($old_id);
        if (!$old || $old->post_type!=='page' || !in_array($old->post_status,['draft','publish'],true) || $old->post_password || get_page_template_slug($old_id)!=='stp-portal.php') {
            return new WP_Error('stp_no_portal','Bitte zuerst die importierte Startseite mit eigenem Portal-Layout einrichten. Passwortgeschützte oder private Seiten werden nicht umgestellt.');
        }
        $split=[]; $home=[]; $has_hero=false;
        foreach (parse_blocks($old->post_content) as $block) {
            $anchor=$block['attrs']['anchor'] ?? '';
            $key=stp_section_page($anchor);
            if ($anchor==='start') $has_hero=true;
            if ($key && $key!=='home' && isset(stp_base_page_specs()[$key])) {
                // Move complete blocks incl. modified prose/links to the correct page.
                $split[$anchor][]=$block;
            } else {
                $home[]=$block;
                if ($anchor==='start') $home[]=parse_blocks(stp_group(stp_shortcode_block('stadtrat_start'),'aktuelles-uebersicht','stp-section stp-home-activity'))[0];
            }
        }
        // Non-standard block structure? Preserve it and let the administrator decide.
        if (!$has_hero) return new WP_Error('stp_custom_home','Startseitenstruktur wurde stark verändert. Die bisherige Seite bleibt unverändert.');
        foreach (stp_base_page_specs() as $spec) foreach ($spec[2] as $anchor) if (empty($split[$anchor]))
            return new WP_Error('stp_missing_section','Abschnitt '.$anchor.' fehlt. Bitte Seitenaufteilung manuell prüfen; nichts wurde geändert.');
        $map=[];
        foreach (stp_base_page_specs() as $key=>[$title,$slug,$anchors]) {
            $blocks=$home;
            if ($key!=='home') {
                $blocks=[];
                foreach ($anchors as $anchor) $blocks=array_merge($blocks,$split[$anchor]);
                if (in_array($key,['antraege','berichte','termine'],true)) stp_promote_section_heading($blocks);
            }
            $id=stp_create_portal_page($key,$title,$slug,serialize_blocks($blocks));
            if (is_wp_error($id) || !$id) return is_wp_error($id)?$id:new WP_Error('stp_create','Eine Portalseite konnte nicht angelegt werden.');
            $map[$key]=$id;
        }
        // Record the old page, including its intact editor content, for recovery.
        update_option('stp_previous_portal_page',$old_id,false);
        update_option('stp_multipage_pages',$map,false);
        if ($publish) {
            $result=stp_publish_portal_pages();
            if (is_wp_error($result)) return $result;
        }
        return $publish?'Mehrseitiges Portal eingerichtet. Bisherige Startseite gesichert.':'Sechs Portalseiten als Entwürfe erstellt. Alte Seite unverändert. Bitte prüfen und veröffentlichen.';
    } finally { delete_option('stp_import_lock'); }
}
function stp_publish_portal_pages() {
    $map=array_intersect_key(stp_page_map(),stp_base_page_specs());
    if (count($map)!==count(stp_base_page_specs())) return new WP_Error('stp_missing_pages','Portalseiten fehlen.');
    // Preflight all pages before making anything public; private/trashed/protected pages stay private.
    foreach ($map as $id) if (get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id))
        return new WP_Error('stp_page_protected','Mindestens eine Portalseite wurde geschützt oder gelöscht. Bitte manuell prüfen.');
    foreach (array_merge(array_diff($map,[$map['home']]),[$map['home']]) as $id) {
        if (get_post_status($id)==='publish') continue;
        $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
        if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_publish','Veröffentlichung fehlgeschlagen.');
    }
    update_option('stp_portal_page',$map['home'],false);
    $old_id=(int)get_option('stp_previous_portal_page');
    // Only switch WordPress's front page if the imported portal was already the front page.
    // Do not touch another site's chosen home page.
    if (get_option('show_on_front')==='page' && (int)get_option('page_on_front')===$old_id) {
        update_option('page_on_front',$map['home']);
        if (get_post_status($old_id)==='publish') {
            $result=wp_update_post(['ID'=>$old_id,'post_status'=>'draft'],true);
            if (is_wp_error($result)) return $result;
        }
    }
    update_option('stp_multipage_published',true,false);
    return 'Portalseiten veröffentlicht. Andere WordPress-Seiten bleiben unverändert.';
}
function stp_portal_page_links($content) {
    if (!is_page() || !in_the_loop() || !is_main_query() || stp_page_key(get_the_ID())!=='home' || !stp_portal_multipage()) return $content;
    $p=new WP_HTML_Tag_Processor($content);
    while ($p->next_tag('A')) {
        $href=$p->get_attribute('href');
        if (is_string($href) && substr($href,0,1)==='#' && stp_section_page(substr($href,1)) && $href!=='#start') $p->set_attribute('href',stp_section_url(substr($href,1)));
    }
    return $p->get_updated_html();
}
