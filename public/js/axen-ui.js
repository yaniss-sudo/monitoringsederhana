(() => {
  const body = document.body;
  const toggle = document.getElementById('axSidebarToggle');
  const backdrop = document.querySelector('.ax-mobile-backdrop');
  const closeSidebar = () => body.classList.remove('ax-sidebar-open');
  toggle?.addEventListener('click', () => body.classList.toggle('ax-sidebar-open'));
  backdrop?.addEventListener('click', closeSidebar);
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeSidebar();
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      const search = document.getElementById('axQuickSearch');
      if (search) { e.preventDefault(); search.focus(); }
    }
  });
  document.querySelectorAll('.surface-sidebar a').forEach(link => link.addEventListener('click', closeSidebar));
  const search = document.getElementById('axQuickSearch');
  search?.addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    const term = search.value.trim().toLocaleLowerCase('id');
    if (!term) return;
    const links = [...document.querySelectorAll('.surface-sidebar a[href]')];
    const found = links.find(a => a.textContent.trim().toLocaleLowerCase('id').includes(term));
    if (found) window.location.assign(found.href);
    else search.setCustomValidity('Menu tidak ditemukan. Coba kata lain.');
    search.reportValidity();
  });
  search?.addEventListener('input', () => search.setCustomValidity(''));
  const clock = document.getElementById('axLiveClock');
  const updateClock = () => {
    if (!clock) return;
    clock.textContent = new Intl.DateTimeFormat('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date());
  };
  updateClock(); window.setInterval(updateClock,1000);
})();