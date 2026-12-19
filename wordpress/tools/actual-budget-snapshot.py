#!/usr/bin/env python3
"""Read an existing private Actual reporter JSON and emit ONLY one public total."""
import argparse
import datetime as dt
import json
from pathlib import Path
from zoneinfo import ZoneInfo


def summarize(report, fund, today=None):
    today = today or dt.datetime.now(ZoneInfo('Europe/Berlin')).date()
    year = report['year']
    if type(year) is not int or not 2026 <= year <= today.year:
        raise ValueError('Berichtsjahr ungültig')
    cutoff = dt.date.fromisoformat(report['periodEnd'])
    if cutoff.year != year or cutoff > today:
        raise ValueError('Stichtag ungültig oder in der Zukunft')
    funds = report['expenseByFund']
    if fund not in funds or fund not in report['incomeByFund']:
        raise ValueError('Budgettopf nicht im Bericht vorhanden; keine Daten übernommen')
    if type(funds[fund]) is not int or funds[fund] < 0:
        raise ValueError('Ausgabensumme ungültig')
    total = 0
    full_total = 0
    for expense in report['expenses']:
        allocations = expense['allocations']
        share = allocations.get(fund, 0)
        if type(share) is not int or share < 0 or type(expense['pending']) is not bool:
            raise ValueError('Fehler in der Zuordnung oder im Buchungsstatus')
        if expense['pending'] or not share:
            continue
        date = dt.date.fromisoformat(expense['date'])
        if date.year != year:
            raise ValueError('Buchung außerhalb des Berichtsjahrs')
        full_total += share
        if date <= cutoff:
            total += share
    if full_total != funds[fund] or total > 1_000_000_000:
        raise ValueError('Zuordnung stimmt nicht mit der Reportersumme überein')
    # Deliberately omit the fund name/key, other funds, transaction IDs, notes,
    # accounts, payees, receipt files and the entire raw report.
    return {'schema_version': 1, 'year': year, 'period_end': cutoff.isoformat(), 'spent_cents': total}


def main():
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument('report', type=Path)
    p.add_argument('fund', help='Exakter Schlüssel deines Budgettopfs in der lokalen Reporter-Konfiguration')
    args = p.parse_args()
    try:
        with args.report.open(encoding='utf-8') as f:
            snapshot = summarize(json.load(f), args.fund)
    except (OSError, KeyError, TypeError, ValueError) as err:
        p.exit(1, 'Kein Import: Bericht fehlt oder ist nicht konsistent. '+str(err)+'\n')
    print(json.dumps(snapshot, separators=(',', ':')))


if __name__ == '__main__':
    main()
