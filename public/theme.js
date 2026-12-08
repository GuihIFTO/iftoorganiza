// Modo claro e escuro. Fica fora da página para a política de segurança bloquear scripts embutidos.
(() => {
  const key = 'organizaestudos-theme';
  const button = document.getElementById('theme-toggle');
  const apply = (theme) => {
    const dark = theme === 'dark';
    document.body.classList.toggle('theme-dark', dark);
    button.setAttribute('aria-pressed', String(dark));
    button.setAttribute('aria-label', dark ? 'Ativar modo claro' : 'Ativar modo escuro');
    document.getElementById('theme-color-meta').content = dark ? '#0c110e' : '#f1f5ef';
  };
  apply(localStorage.getItem(key) || 'light');
  button.addEventListener('click', () => {
    const next = document.body.classList.contains('theme-dark') ? 'light' : 'dark';
    localStorage.setItem(key, next);
    apply(next);
  });
  window.organizaThemeReady = true;
})();
