<?php
defined('ABSPATH') || exit;

// Only a deliberately exported, public accounting aggregate reaches WordPress.
// Never accept raw Actual reports, account IDs, attachments or credentials here.
function stp_import_actual_snapshot($data) {
    $keys=['schema_version','year','period_end','spent_cents'];
    if (!is_array($data) || count($data)!==count($keys) || array_diff($keys,array_keys($data)) ||
        $data['schema_version']!==1 || !is_int($data['year']) || $data['year']<2026 || $data['year']>(int)wp_date('Y') ||
        !is_string($data['period_end']) || stp_date($data['period_end'])!==$data['period_end'] ||
        substr($data['period_end'],0,4)!==(string)$data['year'] || $data['period_end']>wp_date('Y-m-d') ||
        !is_int($data['spent_cents']) || $data['spent_cents']<0 || $data['spent_cents']>1000000000) {
        return new WP_Error('stp_actual_snapshot','Ungültiger Buchhaltungsstand. Bisherige Daten bleiben erhalten.');
    }
    $all=get_option('stp_actual_snapshots',[]);
    if (!is_array($all)) $all=[];
    $year=$data['year'];
    if (isset($all[$year]['period_end']) && $all[$year]['period_end']>$data['period_end'])
        return new WP_Error('stp_actual_stale','Älterer Buchhaltungsstand; bestehender Stand bleibt erhalten.');
    $all[$year]=array_intersect_key($data,array_flip($keys));
    update_option('stp_actual_snapshots',$all,false);
    return true;
}
function stp_actual_latest_snapshot() {
    $all=get_option('stp_actual_snapshots',[]);
    if (!is_array($all) || !$all) return null;
    krsort($all,SORT_NUMERIC);
    return reset($all) ?: null;
}
function stp_budget_expense_summary() {
    $snap=stp_actual_latest_snapshot();
    if ($snap) return 'Ausgaben '.(string)$snap['year'].': '.stp_euro($snap['spent_cents']).' · Stand '.stp_date_label($snap['period_end']);
    if (stp_posts('stp_ausgabe')) return 'Veröffentlichte Einzelbuchungen: '.stp_euro(stp_spent());
    return 'Ausgabenstand noch nicht übernommen';
}
