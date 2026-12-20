<?php
defined('ABSPATH') || exit;
$lan_preview=stp_lan_preview_request();
$lan_job=$lan_preview && stp_launch_page_key($lan_preview->ID)==='stellen';
if ($lan_preview) {
    nocache_headers();
    if (!headers_sent()) header('X-Robots-Tag: noindex, nofollow');
    add_filter('pre_get_document_title',function() use($lan_preview){return get_the_title($lan_preview).' – Lokale Vorschau';});
}
$id=$lan_preview?$lan_preview->ID:get_queried_object_id();
$key=$lan_preview?stp_launch_page_key($id):stp_page_key($id);
if (!$key && is_page()) $key=stp_launch_page_key($id);
$home=$key==='home'&&!$lan_preview;
$current=$key;
if (is_singular('stp_antrag')||in_array($key,['antraege'],true)) $current='work';
if (is_singular('stp_bericht')||$key==='press') $current='berichte';
if (is_singular('stp_dossier')) $current='topics';
$nav=['berichte'=>'Aktuelles','topics'=>'Vorhaben','work'=>'Stadtratsarbeit','termine'=>'Termine','transparenz'=>'Transparenz','profil'=>'Über mich','contact'=>'Kontakt'];
$home_url=stp_200_url('home')?:home_url('/');
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(['stp-portal-page','stp-v200','design-c31']); ?>>
<?php wp_body_open(); ?>
<a class="c31-skip" href="#stp-main">Zum Inhalt springen</a>
<header class="c31-header stp-header">
    <div class="c31-wrap c31-header-inner">
        <a class="c31-brand" href="<?php echo esc_url($home_url); ?>" <?php if ($home) echo 'aria-current="page"'; ?>><strong>Lukas Küffner</strong><small>Stadtrat Nürnberg</small></a>
        <button class="stp-nav-toggle c31-menu" type="button" aria-expanded="false" aria-controls="stp-primary-nav" hidden>Menü <span aria-hidden="true">☰</span></button>
        <nav class="c31-nav" id="stp-primary-nav" aria-label="Hauptnavigation">
            <?php foreach ($nav as $k=>$label): if (!$url=stp_200_url($k)) continue; ?>
            <a class="<?php echo $k==='contact'?'c31-contact-nav':''; ?>" href="<?php echo esc_url($url); ?>" <?php if ($current===$k) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main id="stp-main" class="<?php echo $home?'c31-home':'c31-wrap c31-page'.(in_array($key,['kontakt','contact','termine','impressum','datenschutz','stellen','press'],true)||is_singular(['stp_antrag','stp_bericht'])?' c31-reading':''); ?>">
<?php $GLOBALS['stp_200_rendering']=true; ?>
<?php if ($lan_preview): ?>
    <header><h1 class="c31-page-title"><?php echo esc_html(get_the_title($lan_preview)); ?></h1></header>
    <p class="stp-job-facts"><?php echo $lan_job?'Nur lokale Vorschau – die Stelle ist noch nicht veröffentlicht. Bitte noch keine Bewerbungen senden.':'Nur lokale Vorschau – Rechtstext für den vorgesehenen öffentlichen Betrieb. Noch nicht freigegeben.'; ?></p>
    <div class="<?php echo $lan_job?'stp-preview-job':'stp-legal-content'; ?>"><?php echo apply_filters('the_content',stp_legal_preview_content($lan_preview->post_content)); ?></div>
<?php else: while (have_posts()): the_post(); ?>
    <?php if ($home): echo stp_200_page_content(get_the_ID(),'home'); ?>
    <?php elseif (is_page()): ?>
        <?php $title=$key==='topics'?'Vorhaben & Dossiers':($key==='work'?'Stadtratsarbeit':($key==='transparenz'?'Transparenz':get_the_title())); ?>
        <?php $has_heading=stp_has_primary_heading(parse_blocks(get_post_field('post_content',get_the_ID()))); ?>
        <?php if (!$has_heading || post_password_required()): ?><h1 class="c31-page-title"><?php echo esc_html($title); ?></h1><?php endif; ?>
        <?php if ($key==='profil' && !post_password_required()): echo stp_public_profile(); ?><p><?php echo stp_200_link('work','Meine Ausschüsse & die Bunte AG','c31-link',['stp_view'=>'ausschuesse']); ?></p><?php endif; ?>
        <div class="<?php echo in_array($key,['impressum','datenschutz'],true)?'stp-legal-content':'c31-page-content'; ?>">
            <?php echo stp_200_page_content(get_the_ID(),$key); ?>
        </div>
    <?php else: ?>
        <article <?php post_class('c31-detail'); ?>>
            <nav class="c31-back" aria-label="Zurück"><?php echo stp_200_link(is_singular('stp_dossier')?'topics':(is_singular('stp_antrag')?'work':'berichte'),is_singular('stp_dossier')?'Alle Dossiers':(is_singular('stp_antrag')?'Alle Anträge & Anfragen':'Alle Beiträge')); ?></nav>
            <?php if (is_singular('stp_bericht')&&!post_password_required()): ?><p class="c31-story-meta"><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('d.m.Y')); ?></time></p><?php endif; ?>
            <h1 class="c31-page-title"><?php the_title(); ?></h1>
            <?php if (!post_password_required()): ?>
                <?php if (is_singular('stp_dossier')&&has_excerpt()): ?><p class="c31-goal"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
                <?php if (has_post_thumbnail()): ?><figure class="c31-photo"><?php the_post_thumbnail('large'); ?></figure><?php endif; ?>
                <?php if (is_singular('stp_bericht')) echo stp_content_topics(get_the_ID()); ?>
            <?php endif; ?>
            <div class="stp-detail-content"><?php the_content(); ?></div>
            <?php if (!post_password_required() && is_singular('stp_dossier')) echo stp_200_dossier_detail(get_the_ID()); ?>
            <?php if (!post_password_required() && is_singular(['stp_antrag','stp_bericht'])) echo stp_200_backlinks(get_the_ID()); ?>
        </article>
    <?php endif; ?>
<?php endwhile; endif; ?>
<?php unset($GLOBALS['stp_200_rendering']); ?>
</main>
<footer class="c31-footer">
    <div class="c31-wrap c31-footer-inner">
        <div class="c31-footer-contact"><strong>Lukas Küffner</strong><p>Persönliche Mandatswebsite · Stadtrat Nürnberg</p><?php echo stp_200_link('contact','Kontakt & Sprechstunde',''); ?></div>
        <?php echo stp_200_footer_social(); ?>
        <div class="c31-footer-links" aria-label="Weitere Seiten und Rechtliches">
            <?php echo stp_200_link('press','Presse',''); ?>
            <?php if ($legal=stp_launch_footer_url('impressum')): ?><a href="<?php echo esc_url($legal); ?>">Impressum</a><?php endif; ?>
            <?php if ($privacy=stp_launch_footer_url('datenschutz')): ?><a href="<?php echo esc_url($privacy); ?>">Datenschutz</a><?php endif; ?>
            <?php if ($jobs=stp_launch_job_url()): ?><a href="<?php echo esc_url($jobs); ?>">Stellen</a><?php endif; ?>
            <a href="<?php echo esc_url(get_feed_link('stadtratsarbeit')); ?>">RSS</a><a href="https://github.com/vwt1812-glitch/stadtrat-transparenz">Quellcode</a>
        </div>
    </div>
</footer>
<?php if ($home): ?><div id="stp-legacy-links" hidden><?php foreach (['arbeit','antraege','berichte','ausschuesse','termine','transparenz','mitmachen'] as $anchor): ?><a data-stp-old-anchor="<?php echo esc_attr($anchor); ?>" href="<?php echo esc_url($anchor==='ausschuesse'?stp_200_url('work',['stp_view'=>'ausschuesse']):stp_section_url($anchor)); ?>"><?php echo esc_html($anchor); ?></a><?php endforeach; ?></div><?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
