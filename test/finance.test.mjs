import assert from 'node:assert/strict';
import { test } from 'node:test';
import { toTransparencyBudget, fetchTransparencyBudget } from '../assets/stadtrat-budget.mjs';
import { renderBudget } from '../assets/render.mjs';
const summary = { schemaVersion: 1, name: 'PIRATEN & Humanisten e.V.', year: 2026, monthlyCents: 100000, creditedCents: 800000, spentCents: 12345, reservedCents: 1000, availableCents: 786655, balanceCents: 787655, categories: [{ label: 'Bürobedarf', amountCents: 12345 }], asOf: '2026-12-03T00:00:00Z' };
test('public budget renders only aggregates and positive-list category sums', () => {
  const data = toTransparencyBudget({ ...summary, transactions: [{ payee: 'SECRET-VENDOR', iban: 'SECRET-IBAN' }], users: ['SECRET-PERSON'] });
  assert.equal(data.anspruch_monat, 1000);
  assert.equal(data.verfuegbar, 7866.55);
  assert.equal(data.ausgaben[0].betrag, 123.45);
  assert.equal(data.ausgaben[0].datum, 'Kategoriesumme 2026');
  assert(!JSON.stringify(data).includes('SECRET'));
  const rendered = renderBudget(data);
  assert(rendered.includes('Verfügbares Jahresbudget'));
  assert(rendered.includes('Für offene Belege reserviert'));
  assert(!rendered.includes('SECRET'));
});
test('rejects another fund, malformed cents and insecure remote API addresses', async () => {
  assert.throws(() => toTransparencyBudget({ ...summary, name: 'Politbande' }), /gehört nicht/);
  assert.throws(() => toTransparencyBudget({ ...summary, spentCents: 123.45 }), /Centbetrag/);
  await assert.rejects(fetchTransparencyBudget('http://insecure.example/api/public/budget'), /HTTPS/);
});
test('no account state is fabricated when finance API fails or is not configured', async () => {
  assert(renderBudget({ status: 'unavailable' }).includes('keine Nullstände'));
  const budget = await fetchTransparencyBudget('https://finance.example/api/public/budget', async (_url, options) => {
    assert.equal(options.credentials, 'omit');
    return new Response(JSON.stringify(summary), { status: 200 });
  });
  assert.equal(budget.ausgezahlt, 8000);
  await assert.rejects(fetchTransparencyBudget('https://finance.example/api/public/budget', async () => new Response('', { status: 503 })), /503/);
});
test('category labels are escaped rather than interpreted as HTML', () => {
  const data = toTransparencyBudget({ ...summary, categories: [{ label: '<img src=x onerror=alert(1)>', amountCents: 100 }] });
  assert(!renderBudget(data).includes('<img src=x'));
});
