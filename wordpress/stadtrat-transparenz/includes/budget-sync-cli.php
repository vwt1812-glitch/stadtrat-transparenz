<?php
// Internal WP-CLI entry point. No HTTP endpoint, no remote access to the ledger.
if (!defined('ABSPATH') || !defined('WP_CLI') || !WP_CLI) exit;
if (!function_exists('stp_import_actual_snapshot')) WP_CLI::error('Mandatsplugin zuerst aktualisieren.');
if (count($args)!==1 || !is_string($args[0])) WP_CLI::error('Genau ein aggregierter JSON-Stand erforderlich.');
$result=stp_import_actual_snapshot(json_decode($args[0],true));
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
WP_CLI::success(stp_budget_expense_summary());
