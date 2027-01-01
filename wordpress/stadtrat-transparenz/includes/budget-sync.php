<?php
defined('ABSPATH') || exit;

// Reuse the AG-Finanzportal plugin already installed on the Pi. Its own
// fetch_budget() performs the public API request, validation and caching.
// Do not read its configuration, set up another API or import transactions.
function stp_ag_budget_provider() {
    global $shortcode_tags;
    $render=$shortcode_tags['ag_budget']??null;
    if (!is_string($render) || !function_exists($render)) return null;
    try {
        $reflection=new ReflectionFunction($render);
        $namespace=$reflection->getNamespaceName();
        if (!$namespace || $reflection->getShortName()!=='render') return null;
        $fetch=$namespace.'\\fetch_budget'; $year=$namespace.'\\current_year';
        if (!function_exists($fetch) || !function_exists($year)) return null;
        // Discover the existing provider through its registered shortcode, not
        // through a hard-coded namespace or a guessed settings/option key.
        if ((new ReflectionFunction($fetch))->getFileName()!==$reflection->getFileName() ||
            (new ReflectionFunction($year))->getFileName()!==$reflection->getFileName()) return null;
        return ['render'=>$render,'fetch'=>$fetch,'year'=>$year];
    } catch (Throwable $e) { return null; }
}

// The public API returns year, spentCents and asOf. The plugin may wrap
// validated data with cache/staleness metadata. Accept only the explicit
// single-year aggregate, never infer totals from categories or other funds.
function stp_ag_budget_amount($result, $year, $depth=0, $stale=false) {
    if (!is_array($result) || $depth>3) return null;
    $stale=$stale || ($result['stale']??false)===true || ($result['status']??'')==='stale';
    if (isset($result['year']) && ((string)$result['year']===(string)$year) &&
        (!isset($result['schemaVersion']) || $result['schemaVersion']===1) &&
        (!isset($result['schema_version']) || $result['schema_version']===1)) {
        $spent=$result['spentCents']??$result['spent_cents']??null;
        if (is_int($spent) && $spent>=0 && $spent<=1000000000) {
            $as_of=$result['asOf']??$result['as_of']??null;
            $date=is_string($as_of)?substr($as_of,0,10):'';
            $date=stp_date($date)===$date?$date:'';
            return ['year'=>$year,'spent_cents'=>$spent,'date'=>$date,'stale'=>$stale];
        }
    }
    foreach (['data','budget','summary','value','result',0] as $key) {
        if (isset($result[$key]) && is_array($result[$key])) {
            $amount=stp_ag_budget_amount($result[$key],$year,$depth+1,$stale);
            if ($amount!==null) return $amount;
        }
    }
    return null;
}
function stp_ag_budget_summary() {
    $provider=stp_ag_budget_provider();
    if (!$provider) return null;
    try {
        $year=call_user_func($provider['year']);
        if (!(is_int($year) || (is_string($year) && preg_match('/^20[0-9]{2}$/D',$year)))) return null;
        $year=(int)$year;
        if ($year<2026 || $year>2099) return null;
        return stp_ag_budget_amount(call_user_func($provider['fetch'],$year),$year);
    } catch (Throwable $e) { return null; }
}
function stp_budget_expense_summary() {
    $summary=stp_ag_budget_summary();
    if ($summary!==null) return 'Ausgaben '.$summary['year'].': '.stp_euro($summary['spent_cents']).
        ($summary['date']?' · Stand '.stp_date_label($summary['date']):'').
        ($summary['stale']?' (letzter verfügbarer Stand)':'');
    // If the external source is installed but currently unavailable, don't
    // substitute unrelated local entries or a misleading zero.
    if (stp_ag_budget_provider()) return 'Ausgabenstand derzeit nicht verfügbar';
    if (stp_posts('stp_ausgabe')) return 'Veröffentlichte Einzelbuchungen: '.stp_euro(stp_spent());
    return 'Ausgabenstand noch nicht übernommen';
}

// The external provider overrides [stadtrat_budget] with its own renderer.
// Correct the known mandate wording in that output too, without replacing
// the provider, its settings, data, HTML layout or shortcode registration.
function stp_ag_budget_copy($html,$tag) {
    if (!in_array($tag,['ag_budget','stadtrat_budget'],true)) return $html;
    $provider=stp_ag_budget_provider();
    if (!$provider) return $html;
    global $shortcode_tags;
    if (($shortcode_tags[$tag]??null)!==$provider['render']) return $html;
    return stp_budget_legacy_copy($html);
}
