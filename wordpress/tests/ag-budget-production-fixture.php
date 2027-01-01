<?php
/**
 * Plugin Name: AG budget integration test double
 * Description: Synthetic data only – used in disposable CI stack.
 */
namespace StpAgBudgetProductionFixture;
function current_year() { return max(2026,(int)\wp_date('Y')); }
function fetch_budget($year) {
    return ['data'=>['schemaVersion'=>1,'year'=>$year,'spentCents'=>(int)\get_option('stp_fixture_spent',543210),'asOf'=>\wp_date('Y-m-d')], 'stale'=>false];
}
function render($attributes=[]) {
    return '<p>'.\esc_html(\stp_euro(fetch_budget(current_year())['data']['spentCents'])).'</p>';
}
\add_action('init',function() {
    \add_shortcode('ag_budget',__NAMESPACE__.'\\render');
    \add_shortcode('stadtrat_budget',__NAMESPACE__.'\\render');
},30);
