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

const stpHeader = document.querySelector('.stp-header');
const stpMenu = stpHeader?.querySelector('.stp-nav-toggle');
if (stpMenu) {
  const setOpen = open => {
    stpMenu.setAttribute('aria-expanded', String(open));
    stpHeader.classList.toggle('stp-nav-open', open);
  };
  stpHeader.classList.add('stp-nav-enhanced');
  stpMenu.hidden = false;
  stpMenu.addEventListener('click', () => setOpen(stpMenu.getAttribute('aria-expanded') !== 'true'));
  stpHeader.querySelectorAll('#stp-primary-nav a').forEach(link => link.addEventListener('click', () => {
    if (stpMenu.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      // When jumping within the page, move focus to the destination if possible.
      if (link.hash && link.pathname === location.pathname) {
        const target = document.getElementById(link.hash.slice(1));
        if (target) { target.setAttribute('tabindex', '-1'); target.focus({preventScroll:true}); }
      }
    }
  }));
  stpHeader.addEventListener('keydown', event => {
    if (event.key === 'Escape' && stpMenu.getAttribute('aria-expanded') === 'true') {
      setOpen(false); stpMenu.focus();
    }
  });
}

if (document.body.classList.contains('stp-portal-landing')) {
  const links = [...document.querySelectorAll('#stp-primary-nav a')];
  const setCurrent = () => {
    const hash = location.hash || '#start';
    links.forEach(link => {
      if (link.hash === hash) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  };
  setCurrent();
  window.addEventListener('hashchange', setCurrent);
}
