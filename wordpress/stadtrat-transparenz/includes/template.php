<?php
defined('ABSPATH') || exit;
$portal_id = stp_portal_id();
$is_landing = is_page() && get_page_template_slug(get_queried_object_id()) === 'stp-portal.php';
$home_url = $portal_id ? get_permalink($portal_id) : home_url('/');
if ($is_landing) $home_url = get_permalink(get_queried_object_id());
$nav_links = ['start'=>'Übersicht','arbeit'=>'Schwerpunkte','antraege'=>'Anträge','berichte'=>'Berichte','ausschuesse'=>'Ausschüsse','termine'=>'Termine','transparenz'=>'Finanzen','mitmachen'=>'Kontakt'];
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(['stp-portal-page', $is_landing ? 'stp-portal-landing' : 'stp-portal-detail']); ?>>
<?php wp_body_open(); ?>
<a class="stp-skip" href="#stp-main">Zum Inhalt springen</a>
<header class="stp-header">
    <div class="stp-header-top stp-shell">
        <a class="stp-brand" href="<?php echo esc_url($home_url); ?>">
            <span class="stp-brand-name">Lukas Küffner<span class="stp-brand-dot" aria-hidden="true">.</span></span>
            <span class="stp-brand-role">Mitglied des Nürnberger Stadtrats</span>
        </a>
        <img class="stp-party-logo" src="<?php echo esc_url(STP_URL.'assets/logo.png'); ?>" alt="PIRATEN &amp; Humanisten" width="1323" height="341">
        <button class="stp-nav-toggle" type="button" aria-expanded="false" aria-controls="stp-primary-nav" hidden>Menü <span aria-hidden="true">☰</span></button>
    </div>
    <div class="stp-nav-strip">
        <nav class="stp-shell" id="stp-primary-nav" aria-label="Hauptnavigation">
            <?php foreach ($nav_links as $anchor=>$label): ?>
                <a href="<?php echo esc_url(($is_landing?'':$home_url).'#'.$anchor); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main id="stp-main" class="stp-portal-content stp-shell">
    <?php while (have_posts()): the_post(); ?>
        <?php if ($is_landing): the_content(); else: ?>
            <article <?php post_class('stp-detail-article'); ?>>
                <a class="stp-back-link" href="<?php echo esc_url($home_url.(is_singular('stp_antrag')?'#antraege':(is_singular('stp_bericht')?'#berichte':''))); ?>">← <?php echo is_singular('stp_antrag')?'Alle Anträge':(is_singular('stp_bericht')?'Alle Berichte':'Zur Übersicht'); ?></a>
                <header class="stp-detail-header">
                    <?php if (is_singular('stp_bericht') && !post_password_required()): ?>
                        <p class="stp-detail-date"><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('d.m.Y')); ?></time></p>
                    <?php endif; ?>
                    <h1><?php the_title(); ?></h1>
                </header>
                <?php if (is_singular('stp_bericht') && !post_password_required() && has_post_thumbnail()): ?>
                    <figure class="stp-detail-image"><?php the_post_thumbnail('large'); ?></figure>
                <?php endif; ?>
                <div class="stp-detail-content"><?php the_content(); ?></div>
            </article>
        <?php endif; ?>
    <?php endwhile; ?>
</main>
<footer class="stp-footer">
    <div class="stp-shell stp-footer-inner">
        <div><strong>Lukas Küffner</strong><span>Transparenzplattform · Stadtrat Nürnberg</span></div>
        <nav aria-label="Rechtliches">
            <?php $legal = (int)get_option('stp_legal_page'); if ($legal && get_post_status($legal) === 'publish' && !get_post_field('post_password',$legal)): ?>
                <a href="<?php echo esc_url(get_permalink($legal)); ?>">Impressum</a>
            <?php endif; ?>
            <?php if (get_privacy_policy_url()): ?><a href="<?php echo esc_url(get_privacy_policy_url()); ?>">Datenschutz</a><?php endif; ?>
            <a href="<?php echo esc_url(get_feed_link('stadtratsarbeit')); ?>">RSS</a>
            <a href="https://github.com/vwt1812-glitch/stadtrat-transparenz">Quellcode</a>
        </nav>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
