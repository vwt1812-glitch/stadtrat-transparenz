<?php
/**
 * Plugin Name: Lokaler Stadtrat-Test – Mailversand gesperrt
 * Description: Verhindert ausgehende WordPress-Mails in der Testinstallation.
 */
defined('ABSPATH') || exit;
add_filter('pre_wp_mail', '__return_true');
// Preview only in the isolated local stack; does not publish the page.
if (!defined('STP_LAN_JOB_PREVIEW')) define('STP_LAN_JOB_PREVIEW', true);

if (!defined('STP_LAN_LEGAL_PREVIEW')) define('STP_LAN_LEGAL_PREVIEW', true);
