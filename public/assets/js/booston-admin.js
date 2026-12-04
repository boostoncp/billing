/* Booston Billing — Admin UI Interactions */
(function () {
  const THEME_KEY = 'booston_admin_theme';
  const SIDEBAR_KEY = 'booston_admin_sidebar_collapsed';

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
    const icon = document.getElementById('bb-theme-icon');
    if (icon) {
      icon.textContent = theme === 'dark' ? '☀️' : '🌙';
    }
  }

  const savedTheme = localStorage.getItem(THEME_KEY) || 'light';
  applyTheme(savedTheme);

  document.addEventListener('DOMContentLoaded', function () {
    const themeBtn = document.getElementById('bb-theme-toggle');
    if (themeBtn) {
      themeBtn.addEventListener('click', function () {
        const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
      });
    }

    const sidebar = document.getElementById('bb-sidebar');
    const collapseBtn = document.getElementById('bb-sidebar-collapse');
    const openerBtn = document.getElementById('bb-sidebar-opener');
    const mobileBtn = document.getElementById('bb-mobile-sidebar-toggle');

    function setSidebarCollapsed(collapsed) {
      if (!sidebar) return;
      sidebar.classList.toggle('collapsed', collapsed);
      localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
    }

    if (sidebar && localStorage.getItem(SIDEBAR_KEY) === '1' && window.innerWidth >= 992) {
      sidebar.classList.add('collapsed');
    }

    if (collapseBtn && sidebar) {
      collapseBtn.addEventListener('click', function (e) {
        e.preventDefault();
        setSidebarCollapsed(true);
      });
    }

    if (openerBtn && sidebar) {
      openerBtn.addEventListener('click', function (e) {
        e.preventDefault();
        setSidebarCollapsed(false);
      });
    }

    if (mobileBtn && sidebar) {
      mobileBtn.addEventListener('click', function () {
        sidebar.classList.toggle('mobile-open');
      });
    }
  });
})();
