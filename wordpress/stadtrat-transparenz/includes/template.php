<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('stp-portal-page'); ?>>
<?php wp_body_open(); ?>
<a class="stp-skip" href="#stp-main">Zum Inhalt springen</a>
<header class="stp-header">
    <a class="stp-brand" href="<?php echo esc_url(get_permalink(get_queried_object_id())); ?>"><img src="<?php echo esc_url(STP_URL.'assets/logo.png'); ?>" alt="PIRATEN &amp; Humanisten" width="1323" height="341"></a>
    <nav aria-label="Hauptnavigation">
      <?php foreach (['#start'=>'Übersicht','#arbeit'=>'Meine Arbeit','#ausschuesse'=>'Ausschüsse','#antraege'=>'Anträge','#berichte'=>'Berichte','#termine'=>'Termine','#transparenz'=>'Geld & Budget','#mitmachen'=>'Kontakt'] as $url=>$label): ?>
      <a href="<?php echo esc_attr($url); ?>"><?php echo esc_html($label); ?></a>
      <?php endforeach; ?>
    </nav>
</header>
<main id="stp-main" class="stp-portal-content">
    <?php while (have_posts()): the_post(); the_content(); endwhile; ?>
</main>
<footer class="stp-footer">
    <span>Transparenzplattform Lukas Küffner</span>
    <nav aria-label="Rechtliches">
        <?php $legal = (int)get_option('stp_legal_page'); if ($legal && get_post_status($legal) === 'publish' && !get_post_field('post_password',$legal)): ?>
        <a href="<?php echo esc_url(get_permalink($legal)); ?>">Impressum</a>
        <?php endif; ?>
        <?php if (get_privacy_policy_url()): ?><a href="<?php echo esc_url(get_privacy_policy_url()); ?>">Datenschutz</a><?php endif; ?>
        <a href="<?php echo esc_url(get_feed_link('stadtratsarbeit')); ?>">RSS</a>
        <a href="https://github.com/vwt1812-glitch/stadtrat-transparenz">Quellcode</a>
    </nav>
</footer>
<?php wp_footer(); ?>
</body>
</html>
