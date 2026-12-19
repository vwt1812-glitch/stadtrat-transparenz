<?php
defined('ABSPATH') || exit;

// Metadata only for public mandate pages; no tracking, external assets or
// draft/password-protected content in snippets.
function stp_seo_post() {
    if (!stp_launch_portal_view() || is_preview() || stp_lan_job_preview_request()) return null;
    $post=get_post(get_queried_object_id());
    return $post && $post->post_status==='publish' && !$post->post_password ? $post : null;
}
function stp_seo_info($post) {
    $key=stp_page_key($post->ID) ?: stp_launch_page_key($post->ID);
    $name='Lukas Küffner – Stadtrat Nürnberg';
    $descriptions=[
        'home'=>'Meine Arbeit im Nürnberger Stadtrat: Anträge und Anfragen, aktuelle Berichte, öffentliche Termine und transparente Informationen zum Mandatsbudget.',
        'work'=>'Anträge, Anfragen, Ausschussarbeit und Berichte aus meiner Arbeit im Nürnberger Stadtrat.',
        'antraege'=>'Öffentliche Anträge und Anfragen, Beratungsstände und Ergebnisse aus dem Nürnberger Stadtrat.',
        'berichte'=>'Aktuelle Berichte und Einblicke in meine Arbeit im Nürnberger Stadtrat.',
        'termine'=>'Öffentliche Mandatstermine, Ausschusssitzungen und Bürgersprechstunden.',
        'transparenz'=>'Informationen über meine Aufwandsentschädigung, mein mandatsbezogenes Arbeitsbudget und dessen Verwendung.',
        'profil'=>'Lukas Küffner, Stadtratsmitglied in Nürnberg: Person, politische Schwerpunkte und Kontakt.',
        'topics'=>'Kommunalpolitische Themen, Anträge und Berichte aus meiner Stadtratsarbeit.',
        'press'=>'Presseinformationen und veröffentlichte Beiträge zu meiner Arbeit im Nürnberger Stadtrat.',
        'contact'=>'Kontakt zu Lukas Küffner, Stadtrat in Nürnberg, und Informationen zur Bürgersprechstunde.',
        'impressum'=>'Angaben zum Anbieter und redaktionell Verantwortlichen dieser persönlichen Mandatswebsite.',
        'datenschutz'=>'Datenschutzinformationen zur persönlichen Mandatswebsite von Lukas Küffner.',
        'stellen'=>'Stellenausschreibung für das Stadtratsbüro: Mitarbeit in Social Media, Kommunikation und Stadtratsarbeit.',
    ];
    $is_home=$key==='home' || (int)get_option('page_on_front')===(int)$post->ID;
    if ($is_home) $key='home';
    $title=$is_home?$name:wp_strip_all_tags(get_the_title($post)).' – '.$name;
    $desc=$descriptions[$key]??wp_trim_words(preg_replace('/\s+/u',' ',stp_summary($post)),26,'…');
    if (!$desc) $desc='Informationen aus meiner Arbeit im Nürnberger Stadtrat.';
    $url=$is_home?home_url('/'):get_permalink($post);
    return ['title'=>$title,'description'=>$desc,'url'=>$url,'type'=>in_array($post->post_type,['stp_antrag','stp_bericht'],true)?'article':'website'];
}
function stp_seo_document_title($old) {
    $post=stp_seo_post();
    return $post?stp_seo_info($post)['title']:$old;
}
function stp_seo_head() {
    if (!stp_launch_portal_view()) return;
    if (!has_site_icon()) echo '<link rel="icon" type="image/png" sizes="192x192" href="'.esc_url(STP_URL.'assets/favicon.png').'" />'.PHP_EOL;
    $post=stp_seo_post();
    if (!$post) return;
    $d=stp_seo_info($post);
    $meta=[
        'description'=>$d['description'],
        'twitter:card'=>'summary_large_image',
        'twitter:title'=>$d['title'],
        'twitter:description'=>$d['description'],
        'twitter:image'=>STP_URL.'assets/share.jpg',
        'twitter:image:alt'=>'Lukas Küffner – Stadtrat Nürnberg',
    ];
    $og=[
        'og:title'=>$d['title'],'og:description'=>$d['description'],'og:url'=>$d['url'],
        'og:type'=>$d['type'],'og:site_name'=>'Lukas Küffner – Stadtrat Nürnberg','og:locale'=>'de_DE',
        'og:image'=>STP_URL.'assets/share.jpg','og:image:type'=>'image/jpeg',
        'og:image:width'=>'1200','og:image:height'=>'630','og:image:alt'=>'Lukas Küffner – Meine Arbeit im Nürnberger Stadtrat',
    ];
    foreach ($meta as $name=>$value) echo '<meta name="'.esc_attr($name).'" content="'.esc_attr($value).'" />'.PHP_EOL;
    foreach ($og as $name=>$value) echo '<meta property="'.esc_attr($name).'" content="'.esc_attr($value).'" />'.PHP_EOL;
}
