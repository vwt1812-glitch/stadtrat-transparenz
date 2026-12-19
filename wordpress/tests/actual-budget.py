#!/usr/bin/env python3
import datetime as dt
import importlib.util
from pathlib import Path

spec = importlib.util.spec_from_file_location('snapshot', Path(__file__).resolve().parents[1] / 'tools' / 'actual-budget-snapshot.py')
mod = importlib.util.module_from_spec(spec)
spec.loader.exec_module(mod)
report = {
    'year': 2026, 'periodEnd': '2026-12-19',
    'incomeByFund': {'my-fund': 100000, 'other-fund': 200000},
    'expenseByFund': {'my-fund': 30000, 'other-fund': 95000},
    'expenses': [
        {'date': '2026-12-12', 'pending': False, 'allocations': {'my-fund': 20000, 'other-fund': 95000}, 'notes': 'Private', 'receipts': ['private.pdf']},
        {'date': '2026-12-25', 'pending': False, 'allocations': {'my-fund': 10000}},
        {'date': '2026-12-11', 'pending': True, 'allocations': {'my-fund': 99000}},
    ],
}
assert mod.summarize(report, 'my-fund', dt.date(2026, 12, 19)) == {
    'schema_version': 1, 'year': 2026, 'period_end': '2026-12-19', 'spent_cents': 20000,
}
for invalid in ['unknown-fund', '']:
    try:
        mod.summarize(report, invalid, dt.date(2026, 12, 19))
        raise AssertionError('Unknown fund accepted')
    except ValueError:
        pass
report['expenseByFund']['my-fund'] = 1
try:
    mod.summarize(report, 'my-fund', dt.date(2026, 12, 19))
    raise AssertionError('Inconsistent report accepted')
except ValueError:
    pass
print('Actual export: correct allocation, no pending/future expense, no raw data, strict validation.')
