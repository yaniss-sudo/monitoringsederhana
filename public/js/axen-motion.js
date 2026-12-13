(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const ease = 'cubic-bezier(.22,1,.36,1)';
  const store = {
    get() { try { return JSON.parse(sessionStorage.getItem('axm_nav')); } catch (e) { return null; } },
    set(v) { try { sessionStorage.setItem('axm_nav', JSON.stringify(v)); } catch (e) {} }
  };

  function nav() {
    const link = document.querySelector('.ax-sidebar .ax-nav-link.active, .surface-sidebar .nav-link.active, .ax-sidebar .nav-link.active');
    const side = link?.closest('.ax-sidebar, .surface-sidebar');
    if (!side) return;
    let host = link.parentElement;
    while (host !== side && !/(auto|scroll)/.test(getComputedStyle(host).overflowY)) host = host.parentElement;
    if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
    const ind = document.createElement('span');
    ind.className = 'axm-ind';
    ind.setAttribute('aria-hidden', 'true');
    host.appendChild(ind);
    document.documentElement.classList.add('axm-on');
    let pos;
    const place = () => {
      const s = (link.querySelector('svg') || link).getBoundingClientRect(), h = host.getBoundingClientRect();
      pos = { x: s.left + s.width / 2 - 24 - h.left - host.clientLeft + host.scrollLeft, y: s.top + s.height / 2 - 24 - h.top - host.clientTop + host.scrollTop };
      Object.assign(ind.style, { width: '48px', height: '48px', transform: `translate(${pos.x}px,${pos.y}px)` });
    };
    place();
    const prev = store.get();
    if (prev && !reduce && (Math.abs(prev.y - pos.y) > 2 || Math.abs(prev.x - pos.x) > 2)) {
      const mx = (prev.x + pos.x) / 2, my = (prev.y + pos.y) / 2;
      ind.animate([
        { transform: `translate(${prev.x}px,${prev.y}px) scale(1,1)` },
        { transform: `translate(${mx}px,${my}px) scale(.96,1.22)`, offset: .3 },
        { transform: `translate(${pos.x}px,${pos.y}px) scale(1,1)` }
      ], { duration: 680, easing: ease });
      ind.classList.add('axm-shine');
    }
    store.set(pos);
    new ResizeObserver(() => { place(); store.set(pos); }).observe(link);
  }

  function countUp() {
    if (reduce) return;
    document.querySelectorAll('.ax-stat-value, .ax-donut-number').forEach(el => {
      const m = !el.children.length && el.textContent.trim().match(/^(\d{1,3}(?:,\d{3})+|\d+)(\.\d+)?(%?)$/);
      if (!m) return;
      const end = parseFloat(m[1].replace(/,/g, '') + (m[2] || '')), dec = m[2] ? m[2].length - 1 : 0;
      const final = el.textContent;
      let last = final, start;
      const step = t => {
        if (el.textContent !== last) return; // data live sudah memperbarui angka
        start ??= t;
        const p = Math.min(1, (t - start) / 900);
        el.textContent = last = p < 1 ? (end * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec, useGrouping: m[1].includes(',') }) + m[3] : final;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
  }

  const init = () => { nav(); countUp(); };
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init) : init();
})();
