<?php
defined('ABSPATH') || exit;
$lan_preview=stp_lan_preview_request();
$lan_job=$lan_preview && stp_launch_page_key($lan_preview->ID)==='stellen';
if ($lan_preview) {
    nocache_headers();
    if (!headers_sent()) header('X-Robots-Tag: noindex, nofollow');
    add_filter('pre_get_document_title',function () use ($lan_preview) { return get_the_title($lan_preview).' – Lokale Vorschau'; });
}
$id=$lan_preview?$lan_preview->ID:get_queried_object_id();
$key=is_page()?(stp_page_key($id) ?: stp_launch_page_key($id)):'';
$is_template=is_page() && get_page_template_slug($id)==='stp-portal.php';
$is_landing=$is_template && (!$key || $key==='home');
$is_section=$is_template && $key && $key!=='home';
$is_multi=stp_portal_multipage();
$home_url=stp_portal_id()?get_permalink(stp_portal_id()):home_url('/');
if ($is_landing && !$is_multi) $home_url=get_permalink($id);
$nav_links=$is_multi ? ['start'=>'Startseite','antraege'=>'Anträge','berichte'=>'Aktuelles','termine'=>'Termine','transparenz'=>'Transparenz','arbeit'=>'Über mich'] : ['start'=>'Übersicht','arbeit'=>'Schwerpunkte','antraege'=>'Anträge','berichte'=>'Berichte','ausschuesse'=>'Ausschüsse','termine'=>'Termine','transparenz'=>'Finanzen'];
if ($is_multi && stp_public_page_url(stp_page_map()['work']??0)) {
    $nav_links=['stadtratsarbeit'=>'Meine Arbeit','berichte'=>'Aktuelles','themen'=>'Themen','transparenz'=>'Transparenz','arbeit'=>'Über mich'];
}
$current=$key ?: (is_singular('stp_antrag')?'antraege':(is_singular('stp_bericht')?'berichte':''));
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(['stp-portal-page', $is_landing?'stp-portal-landing':($is_section?'stp-portal-section-page':'stp-portal-detail'),$is_multi?'stp-multipage':'stp-legacy']); ?>>
<?php wp_body_open(); ?>
<a class="stp-skip" href="#stp-main">Zum Inhalt springen</a>
<header class="stp-header">
    <div class="stp-header-top stp-shell">
        <a class="stp-brand" href="<?php echo esc_url($home_url); ?>" <?php if ($is_landing) echo 'aria-current="page"'; ?>>
            <span class="stp-brand-name">Lukas Küffner<span class="stp-brand-dot" aria-hidden="true">.</span></span>
            <span class="stp-brand-role">Stadtrat Nürnberg</span>
        </a>
        <button class="stp-nav-toggle" type="button" aria-expanded="false" aria-controls="stp-primary-nav" hidden>Menü <span aria-hidden="true">☰</span></button>
        <nav id="stp-primary-nav" aria-label="Hauptnavigation">
            <?php foreach ($nav_links as $anchor=>$label):
                $href=$is_multi?stp_section_url($anchor,false):($is_landing?'':$home_url).'#'.$anchor;
                $active=$is_multi && (stp_section_page($anchor)===$current || ($anchor==='stadtratsarbeit' && in_array($current,['antraege','termine'],true)));
                // Do not link a disabled/draft section from the public nav after a migration.
                if ($is_multi && !stp_public_page_url(stp_page_map()[stp_section_page($anchor)]??0)) continue;
                ?>
                <a href="<?php echo esc_url($href); ?>" <?php if ($active) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
            <?php if ($is_multi && stp_work_url()): ?>
            <a class="stp-nav-search" href="<?php echo esc_url(stp_work_url()); ?>#inhaltssuche">Suche</a>
            <?php endif; ?>
            <?php if (!$is_multi || stp_public_page_url(stp_page_map()['profil']??0)): ?>
            <a class="stp-nav-contact" href="<?php echo esc_url($is_multi?stp_section_url('mitmachen'):($is_landing?'':$home_url).'#mitmachen'); ?>" <?php if ($current==='contact') echo 'aria-current="page"'; ?>>Kontakt</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="stp-main" class="stp-portal-content <?php echo $is_landing?'stp-full-home':'stp-shell'; ?>">
    <?php if ($lan_preview): ?>
        <div class="stp-subpage">
            <nav class="stp-breadcrumb" aria-label="Brotkrumennavigation">
                <a href="<?php echo esc_url($home_url); ?>">Startseite</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?php echo esc_html(get_the_title($lan_preview)); ?></span>
            </nav>
            <header class="stp-subpage-title"><h1><?php echo esc_html(get_the_title($lan_preview)); ?></h1></header>
            <?php if ($lan_job): ?>
            <p class="stp-job-facts">Nur lokale Vorschau – die Stelle ist noch nicht veröffentlicht. Bitte noch keine Bewerbungen senden.</p>
            <?php else: ?>
            <p class="stp-job-facts">Nur lokale Vorschau – Rechtstext für den vorgesehenen öffentlichen Betrieb. Noch nicht freigegeben.</p>
            <?php endif; ?>
            <div class="<?php echo $lan_job?'stp-preview-job':'stp-legal-content'; ?>">
                <?php echo apply_filters('the_content',stp_legal_preview_content($lan_preview->post_content)); ?>
            </div>
        </div>
    <?php else: while (have_posts()): the_post(); ?>
        <?php if ($is_landing): the_content(); else: ?>
            <?php if ($is_section): ?>
                <div class="stp-subpage">
                    <nav class="stp-breadcrumb" aria-label="Brotkrumennavigation">
                        <a href="<?php echo esc_url($home_url); ?>">Startseite</a>
                        <span aria-hidden="true">/</span>
                        <?php if (in_array($key,['antraege','termine'],true) && stp_work_url()): ?>
                        <a href="<?php echo esc_url(stp_work_url()); ?>">Stadtratsarbeit</a><span aria-hidden="true">/</span>
                        <?php endif; ?>
                        <span aria-current="page"><?php the_title(); ?></span>
                    </nav>
                    <?php if (!stp_has_primary_heading(parse_blocks(get_post_field('post_content',get_the_ID()))) || post_password_required()): ?>
                    <header class="stp-subpage-title"><h1><?php the_title(); ?></h1></header>
                    <?php endif; ?>
                    <?php if ($key==='profil' && !post_password_required()) echo stp_public_profile(); ?>
                    <?php if (in_array($key,['impressum','datenschutz'],true)): ?><div class="stp-legal-content"><?php the_content(); ?></div><?php else: the_content(); endif; ?>
                </div>
            <?php else: ?>
                <article <?php post_class('stp-detail-article'); ?>>
                    <a class="stp-back-link" href="<?php echo esc_url(is_singular('stp_antrag')?stp_section_url('antraege',false):(is_singular('stp_bericht')?stp_section_url('berichte',false):$home_url)); ?>">← <?php echo is_singular('stp_antrag')?'Alle Anträge':(is_singular('stp_bericht')?'Alle Berichte':'Zur Übersicht'); ?></a>
                    <header class="stp-detail-header">
                        <?php if (is_singular('stp_bericht') && !post_password_required()): ?>
                            <p class="stp-detail-date"><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('d.m.Y')); ?></time></p>
                        <?php endif; ?>
                        <h1><?php the_title(); ?></h1>
                    </header>
                    <?php if (is_singular('stp_bericht') && !post_password_required()) echo stp_content_topics(get_the_ID()); ?>
                    <?php if (is_singular('stp_bericht') && !post_password_required() && has_post_thumbnail()): ?>
                        <figure class="stp-detail-image"><?php the_post_thumbnail('large'); ?></figure>
                    <?php endif; ?>
                    <div class="stp-detail-content"><?php the_content(); ?></div>
                </article>
            <?php endif; ?>
        <?php endif; ?>
    <?php endwhile; endif; ?>
</main>
<footer class="stp-footer">
    <div class="stp-shell stp-footer-inner">
        <div><strong>Lukas Küffner</strong><span>Persönliche Mandatswebsite · Stadtrat Nürnberg</span></div>
        <nav aria-label="Weitere Seiten und Rechtliches">
            <?php if ($is_multi && stp_public_page_url(stp_page_map()['termine']??0)): ?><a href="<?php echo esc_url(stp_section_url('termine',false)); ?>">Termine</a><?php endif; ?>
            <?php if ($is_multi && stp_public_page_url(stp_page_map()['press']??0)): ?><a href="<?php echo esc_url(stp_section_url('presse',false)); ?>">Presse</a><?php endif; ?>
            <?php if ($legal=stp_launch_footer_url('impressum')): ?><a href="<?php echo esc_url($legal); ?>">Impressum</a><?php endif; ?>
            <?php if ($privacy=stp_launch_footer_url('datenschutz')): ?><a href="<?php echo esc_url($privacy); ?>">Datenschutz</a><?php endif; ?>
            <?php if ($jobs=stp_launch_job_url()): ?><a href="<?php echo esc_url($jobs); ?>">Stellen</a><?php endif; ?>
            <a href="<?php echo esc_url(get_feed_link('stadtratsarbeit')); ?>">RSS</a>
            <a href="https://github.com/vwt1812-glitch/stadtrat-transparenz">Quellcode</a>
        </nav>
    </div>
</footer>
<?php if ($is_landing && $is_multi): ?>
    <div id="stp-legacy-links" hidden>
        <?php foreach (['arbeit','antraege','berichte','ausschuesse','termine','transparenz','mitmachen'] as $anchor):
            if (!stp_public_page_url(stp_page_map()[stp_section_page($anchor)]??0)) continue; ?>
            <a data-stp-old-anchor="<?php echo esc_attr($anchor); ?>" href="<?php echo esc_url(stp_section_url($anchor)); ?>"><?php echo esc_html($anchor); ?></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
