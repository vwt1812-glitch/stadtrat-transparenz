<?php
// Synthetic analogue of the installed plugin's namespaced shortcode contract.
// The fixture uses no credentials, network or real ledger.
namespace StpAgBudgetFixture;
function current_year() { return (int)\wp_date('Y'); }
function fetch_budget($year) {
    $GLOBALS['stp_ag_fixture_calls'][]=$year;
    return $GLOBALS['stp_ag_fixture_response'];
}
function render($attributes=[]) {
    $result=fetch_budget(current_year());
    return '<p>Geregelter Anteil von PIRATEN &amp; Humanisten e.V. innerhalb der Bunten AG</p><h3>Unser Anteil am Budget der Bunten AG</h3><span>'.
        \esc_html(\stp_euro($result['data']['spentCents']??0)).'</span>';
}
