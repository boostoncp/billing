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

  const defaultTheme = document.documentElement.dataset.defaultTheme === 'dark' ? 'dark' : 'light';
  const savedTheme = localStorage.getItem(THEME_KEY) || defaultTheme;
  applyTheme(savedTheme);

  document.addEventListener('DOMContentLoaded', function () {
    applyTheme(localStorage.getItem(THEME_KEY) || defaultTheme);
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

    // WHMCS-style Rich Markdown Ticket Editor
    document.querySelectorAll('.bb-editor').forEach(function (editor) {
      const textarea = editor.querySelector('textarea');
      const preview = editor.querySelector('.bb-editor-preview');
      const statsEl = editor.querySelector('.bb-editor-stats');
      if (!textarea) return;

      function updateStats() {
        if (!statsEl) return;
        const val = textarea.value;
        const lines = val === '' ? 0 : val.split('\n').length;
        const words = val.trim() === '' ? 0 : val.trim().split(/\s+/).length;
        statsEl.textContent = 'lines: ' + lines + '  words: ' + words + '  ready';
      }

      function wrapSelection(before, after, placeholder) {
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selected = textarea.value.substring(start, end) || placeholder || '';
        const replacement = before + selected + after;
        textarea.setRangeText(replacement, start, end, 'select');
        textarea.focus();
        updateStats();
      }

      function renderMarkdown(md) {
        let html = md
          .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
          .replace(/^### (.+)$/gm, '<h5>$1</h5>')
          .replace(/^## (.+)$/gm, '<h4>$1</h4>')
          .replace(/^# (.+)$/gm, '<h3>$1</h3>')
          .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
          .replace(/\*(.+?)\*/g, '<em>$1</em>')
          .replace(/`([^`]+)`/g, '<code>$1</code>')
          .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>')
          .replace(/^&gt; (.+)$/gm, '<blockquote class="border-start border-3 ps-2 text-secondary">$1</blockquote>')
          .replace(/^- (.+)$/gm, '<li>$1</li>')
          .replace(/\n/g, '<br>');
        return html || '<span class="text-secondary">Nothing to preview.</span>';
      }

      editor.querySelectorAll('[data-md-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const act = btn.getAttribute('data-md-action');
          if (act === 'bold') wrapSelection('**', '**', 'bold text');
          else if (act === 'italic') wrapSelection('*', '*', 'italic text');
          else if (act === 'heading') wrapSelection('## ', '', 'Heading');
          else if (act === 'link') wrapSelection('[', '](https://)', 'link text');
          else if (act === 'ul') wrapSelection('\n- ', '', 'List item');
          else if (act === 'ol') wrapSelection('\n1. ', '', 'List item');
          else if (act === 'code') wrapSelection('`', '`', 'code');
          else if (act === 'quote') wrapSelection('\n> ', '', 'Quote');
          else if (act === 'preview' && preview) {
            const isPreview = !preview.classList.contains('d-none');
            if (isPreview) {
              preview.classList.add('d-none');
              textarea.classList.remove('d-none');
              btn.classList.remove('active');
            } else {
              preview.innerHTML = renderMarkdown(textarea.value);
              textarea.classList.add('d-none');
              preview.classList.remove('d-none');
              btn.classList.add('active');
            }
          } else if (act === 'fullscreen') {
            editor.classList.toggle('fullscreen');
            btn.classList.toggle('active');
          } else if (act === 'help') {
            alert('Markdown Shortcuts:\n**Bold**  *Italic*  ## Heading\n[Link](https://...)  `Code`  > Quote  - List');
          }
        });
      });

      textarea.addEventListener('input', updateStats);
      updateStats();
    });
  });
})();
