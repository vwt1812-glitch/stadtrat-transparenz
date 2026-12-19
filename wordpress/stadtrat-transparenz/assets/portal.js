// Search, status and year filters work together, with an unfiltered no-JS fallback.
document.querySelectorAll('.stp-widget.stp-antraege').forEach(widget => {
  const filter = widget.querySelector('.stp-filter');
  const controls = widget.querySelector('.stp-archive-controls');
  if (!filter || !controls) return;
  const search = widget.querySelector('.stp-motion-search');
  const year = widget.querySelector('.stp-motion-year');
  const topic = widget.querySelector('.stp-motion-topic');
  const count = widget.querySelector('.stp-filter-count');
  const empty = widget.querySelector('.stp-filter-empty');
  const more = widget.querySelector('.stp-load-more');
  const normalize = value => value.toLocaleLowerCase('de-DE').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ß/g,'ss');
  const rows = [...widget.querySelectorAll('[data-stp-status]')].map(row => ({row, text:normalize(row.textContent)}));
  let status = 'alle', limit = 12;
  const apply = () => {
    const words = normalize(search.value.trim()).split(/\s+/).filter(Boolean);
    let matches=0;
    rows.forEach(({row,text}) => {
      const match = (status === 'alle' || row.dataset.stpStatus === status) && (year.value === 'alle' || row.dataset.stpYear === year.value) && (!topic || topic.value === 'alle' || (row.dataset.stpTopics || '').split(' ').includes(topic.value)) && words.every(word => text.includes(word));
      if (match) matches++;
      row.hidden = !match || matches > limit;
    });
    count.textContent = `${Math.min(matches,limit)} von ${matches} passenden Anträgen`;
    empty.hidden = matches !== 0;
    more.hidden = matches <= limit;
  };
  controls.hidden = false; filter.hidden = false;
  filter.addEventListener('click', event => {
    const button = event.target.closest('button[data-stp-filter]');
    if (!button) return;
    status = button.dataset.stpFilter; limit = 12;
    filter.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
    apply();
  });
  search.addEventListener('input', () => {limit=12;apply();});
  year.addEventListener('change', () => {limit=12;apply();});
  topic?.addEventListener('change', () => {limit=12;apply();});
  widget.querySelector('.stp-filter-reset')?.addEventListener('click', () => {
    search.value=''; year.value='alle'; if (topic) topic.value='alle'; status='alle'; limit=12;
    filter.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.stpFilter==='alle')));
    apply(); search.focus();
  });
  more.addEventListener('click', () => {limit+=12;apply();});
  apply();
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
  if (document.body.classList.contains('stp-multipage')) {
    // Existing bookmarks to moved sections keep working.
    const forwardLegacyAnchor = () => {
      const anchor=location.hash.slice(1);
      const link=[...document.querySelectorAll('#stp-legacy-links [data-stp-old-anchor]')].find(a => a.dataset.stpOldAnchor===anchor);
      if (link && !document.getElementById(anchor)) location.replace(link.href);
    };
    forwardLegacyAnchor(); window.addEventListener('hashchange',forwardLegacyAnchor);
  } else {
    const links = [...document.querySelectorAll('#stp-primary-nav a')];
    const setCurrent = () => {
      const hash = location.hash || '#start';
      links.forEach(link => {
        if (link.hash === hash) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      });
    };
    setCurrent(); window.addEventListener('hashchange',setCurrent);
  }
}
