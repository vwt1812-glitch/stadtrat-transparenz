document.querySelectorAll('.stp-widget.stp-antraege').forEach(widget => {
  const filter = widget.querySelector('.stp-filter');
  if (!filter) return;
  filter.hidden = false;
  filter.addEventListener('click', event => {
    const button = event.target.closest('button[data-stp-filter]');
    if (!button) return;
    filter.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
    widget.querySelectorAll('[data-stp-status]').forEach(row => {
      row.hidden = button.dataset.stpFilter !== 'alle' && row.dataset.stpStatus !== button.dataset.stpFilter;
    });
  });
});
