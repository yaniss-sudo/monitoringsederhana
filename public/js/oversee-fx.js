(() => {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  document.querySelectorAll('[data-tilt-scene]').forEach(el => {
    const set = (x, y) => { el.style.setProperty('--mx', x); el.style.setProperty('--my', y); };
    el.addEventListener('pointermove', e => {
      const r = el.getBoundingClientRect();
      set((e.clientX - r.left) / r.width - .5, (e.clientY - r.top) / r.height - .5);
    });
    el.addEventListener('pointerleave', () => set(0, 0));
  });
})();
