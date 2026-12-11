(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', (event) => {
    if (window.innerWidth < 900 && sidebar && toggle && !sidebar.contains(event.target) && !toggle.contains(event.target)) sidebar.classList.remove('open');
  });
  document.querySelectorAll('[data-confirm]').forEach((el) => el.addEventListener('click', (e) => {
    if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) e.preventDefault();
  }));
})();
