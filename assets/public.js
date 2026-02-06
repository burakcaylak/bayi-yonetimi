document.addEventListener('DOMContentLoaded', function () {
  const root = document.querySelector('[data-bayiler]');
  if (!root) return;

  const map = root.querySelector('[data-bayiler-map]');
  const list = root.querySelector('[data-bayiler-list]');
  const selected = root.querySelector('[data-bayiler-selected]');
  const count = root.querySelector('[data-bayiler-count]');
  const label = root.querySelector('[data-bayiler-label]');
  const search = root.querySelector('[data-bayiler-search]');
  let tooltip = root.querySelector('.map-tooltip');

  if (!map || !list) return;

  const items = Array.from(list.querySelectorAll('li[data-il]'));
  const paths = Array.from(map.querySelectorAll('#features path'));

  paths.forEach(p => p.classList.add('il'));

  if (!tooltip) {
    tooltip = document.createElement('div');
    tooltip.className = 'map-tooltip';
    root.querySelector('.turkiye-map-wrap')?.appendChild(tooltip);
  }

  if (selected && window.bayilerPublic?.strings?.select_city) {
    selected.textContent = window.bayilerPublic.strings.select_city;
  }
  if (label && window.bayilerPublic?.strings?.select_city) {
    label.textContent = window.bayilerPublic.strings.select_city;
  }
  if (search && window.bayilerPublic?.strings?.search_placeholder) {
    search.setAttribute('placeholder', window.bayilerPublic.strings.search_placeholder);
  }

  const slugify = (str) => str
    .toLowerCase()
    .replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ş/g, 's')
    .replace(/ı/g, 'i').replace(/ö/g, 'o').replace(/ç/g, 'c')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

  const dealerCities = new Set(items.map(i => i.dataset.il));
  const cityNameMap = {
    adiyaman: 'Adıyaman',
    agri: 'Ağrı',
    canakkale: 'Çanakkale',
    cankiri: 'Çankırı',
    corum: 'Çorum',
    elazig: 'Elazığ',
    eskisehir: 'Eskişehir',
    gaziantep: 'Gaziantep',
    gumushane: 'Gümüşhane',
    igdir: 'Iğdır',
    istanbul: 'İstanbul',
    izmir: 'İzmir',
    kahramanmaras: 'Kahramanmaraş',
    kirikkale: 'Kırıkkale',
    kirklareli: 'Kırklareli',
    kutahya: 'Kütahya',
    mugla: 'Muğla',
    mus: 'Muş',
    nevsehir: 'Nevşehir',
    nigde: 'Niğde',
    sanliurfa: 'Şanlıurfa',
    sirnak: 'Şırnak',
    tekirdag: 'Tekirdağ',
    usak: 'Uşak',
    yozgat: 'Yozgat'
  };
  paths.forEach(p => {
    const city = slugify(p.getAttribute('name') || '');
    if (dealerCities.has(city)) {
      p.classList.add('has-dealer');
    } else {
      p.classList.add('no-dealer');
    }
  });

  function animateCount(total) {
    if (!count) return;
    const duration = 400;
    const start = performance.now();
    const from = 0;
    const to = total;
    function step(now) {
      const progress = Math.min((now - start) / duration, 1);
      const value = Math.floor(from + (to - from) * progress);
      const foundLabel = (window.bayilerPublic?.strings?.dealers_found) || 'dealers found';
      const noDealer = (window.bayilerPublic?.strings?.no_dealer) || 'No dealers found in this province';
      count.textContent = to
        ? value + ' ' + foundLabel
        : noDealer;
      if (progress < 1) {
        requestAnimationFrame(step);
      }
    }
    requestAnimationFrame(step);
  }

  function showDealers(ilSlug, ilName) {
    paths.forEach(p => p.classList.remove('active'));
    const current = paths.find(p => slugify(p.getAttribute('name') || '') === ilSlug);
    if (current) current.classList.add('active');

    items.forEach(i => i.classList.remove('is-visible'));
    const query = (search && search.value ? search.value.trim().toLowerCase() : '');
    const matched = items.filter(i => i.dataset.il === ilSlug);
    const visible = query
      ? matched.filter(i => i.textContent.toLowerCase().includes(query))
      : matched;
    visible.forEach(i => i.classList.add('is-visible'));

    const title = cityNameMap[ilSlug] || ilName || ilSlug;
    if (selected) selected.textContent = title;
    if (label) label.textContent = title;
    if (count) animateCount(visible.length);

    if (list && typeof list.scrollIntoView === 'function') {
      list.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  paths.forEach(p => {
    p.addEventListener('mouseenter', (e) => {
      const name = p.getAttribute('name') || '';
      const slug = slugify(name);
      tooltip.textContent = cityNameMap[slug] || name;
      tooltip.classList.add('is-visible');
    });

    p.addEventListener('mousemove', (e) => {
      const rect = root.querySelector('.turkiye-map-wrap')?.getBoundingClientRect();
      if (!rect) return;
      tooltip.style.left = (e.clientX - rect.left) + 'px';
      tooltip.style.top = (e.clientY - rect.top - 8) + 'px';
    });

    p.addEventListener('mouseleave', () => {
      tooltip.classList.remove('is-visible');
    });

    p.addEventListener('click', () => {
      const name = p.getAttribute('name') || '';
      const slug = slugify(name);
      if (!dealerCities.has(slug)) return;
      showDealers(slug, cityNameMap[slug] || name);
    });
  });

  if (search) {
    search.addEventListener('input', () => {
      const active = paths.find(p => p.classList.contains('active'));
      if (!active) return;
      const name = active.getAttribute('name') || '';
      const slug = slugify(name);
      showDealers(slug, cityNameMap[slug] || name);
    });
  }
});
