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
      document.addEventListener('click', function (e) {
        if (window.innerWidth < 992 && sidebar.classList.contains('mobile-open')) {
          if (!sidebar.contains(e.target) && !mobileBtn.contains(e.target)) {
            sidebar.classList.remove('mobile-open');
          }
        }
      });
    }

    // WHMCS-style Priority-Plus Tabs (overflow tabs move into dropdown, zero scrollbar)
    function layoutPriorityTabs() {
      document.querySelectorAll('.bb-tabs-wrap').forEach(function (wrap) {
        const nav = wrap.querySelector('.nav-tabs');
        const moreWrap = wrap.querySelector('.bb-tabs-more');
        const moreMenu = wrap.querySelector('.bb-tabs-more-menu');
        if (!nav || !moreWrap || !moreMenu) return;

        // Restore all items back to nav first
        Array.from(moreMenu.querySelectorAll('li')).forEach(function (li) {
          const a = li.querySelector('a');
          if (a) {
            a.className = a.dataset.origClass || 'nav-link';
          }
          nav.appendChild(li);
        });
        moreWrap.classList.add('d-none');

        const items = Array.from(nav.children);
        const maxWidth = wrap.clientWidth - 48;
        let used = 0;
        let overflowed = false;

        items.forEach(function (li) {
          const w = li.offsetWidth;
          if (!overflowed && used + w <= maxWidth) {
            used += w;
          } else {
            overflowed = true;
            const a = li.querySelector('a');
            if (a) {
              if (!a.dataset.origClass) a.dataset.origClass = a.className;
              a.className = 'dropdown-item' + (a.classList.contains('active') ? ' active' : '');
            }
            moreMenu.appendChild(li);
          }
        });

        if (moreMenu.children.length > 0) {
          moreWrap.classList.remove('d-none');
        }
      });
    }

    layoutPriorityTabs();
    window.addEventListener('resize', layoutPriorityTabs);
    if (openerBtn) openerBtn.addEventListener('click', function () { setTimeout(layoutPriorityTabs, 220); });
    if (collapseBtn) collapseBtn.addEventListener('click', function () { setTimeout(layoutPriorityTabs, 220); });
  });
})();
