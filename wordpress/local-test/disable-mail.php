<?php
/**
 * Plugin Name: Lokaler Stadtrat-Test – Mailversand gesperrt
 * Description: Verhindert ausgehende WordPress-Mails in der Testinstallation.
 */
defined('ABSPATH') || exit;
add_filter('pre_wp_mail', '__return_true');
