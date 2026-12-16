/**
 * Admin Dashboard Interactions — 100% Vanilla ES6 JavaScript
 * Features: Custom Markdown-lite toolbar + live preview, auto-slug,
 * upload previews, custom delete modal, sidebar drawer, live range/color sync.
 */
(function () {
  'use strict';

  /* ---- 1. Mobile & Tablet Admin Sidebar Drawer ---- */
  const sidebarToggle = document.getElementById('adminSidebarToggle');
  const sidebarClose = document.getElementById('adminSidebarClose');
  const sidebarBackdrop = document.getElementById('adminSidebarBackdrop');
  const sidebar = document.getElementById('adminSidebar');
  if (sidebarToggle && sidebar) {
    const setSidebar = (open) => {
      sidebar.classList.toggle('open', open);
      if (sidebarBackdrop) {
        sidebarBackdrop.classList.toggle('open', open);
        sidebarBackdrop.setAttribute('aria-hidden', String(!open));
      }
      sidebarToggle.setAttribute('aria-expanded', String(open));
      document.body.style.overflow = open ? 'hidden' : '';
    };
    sidebarToggle.addEventListener('click', () => {
      setSidebar(!sidebar.classList.contains('open'));
    });
    if (sidebarClose) {
      sidebarClose.addEventListener('click', () => setSidebar(false));
    }
    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', () => setSidebar(false));
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        setSidebar(false);
      }
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 1024 && sidebar.classList.contains('open')) {
        setSidebar(false);
      }
    });
  }

  /* ---- 2. Auto-Slug Generator ---- */
  const titleInput = document.querySelector('[data-slug-source]');
  const slugInput = document.querySelector('[data-slug-target]');
  if (titleInput && slugInput) {
    let userEditedSlug = slugInput.value.trim() !== '';
    slugInput.addEventListener('input', () => {
      userEditedSlug = slugInput.value.trim() !== '';
    });
    titleInput.addEventListener('input', () => {
      if (userEditedSlug) return;
      slugInput.value = titleInput.value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 140);
    });
  }

  /* ---- 3. Client-Side Markdown-lite Renderer (mirrors includes/markdown.php) ---- */
  function escapeHtml(str) {
    return str
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderInline(escaped) {
    const codeTokens = [];
    let out = escaped.replace(/`([^`\n]+)`/g, (_, code) => {
      const key = '%%IC_' + codeTokens.length + '%%';
      codeTokens.push({ key, html: '<code>' + code + '</code>' });
      return key;
    });

    out = out.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, rawUrl) => {
      const decoded = rawUrl.replace(/&amp;/g, '&');
      if (!/^(https?:\/\/|mailto:|\/|#)/i.test(decoded)) {
        return label;
      }
      const safeHref = escapeHtml(decoded);
      const attrs = /^https?:\/\//i.test(decoded) ? ' target="_blank" rel="noopener noreferrer"' : '';
      return '<a href="' + safeHref + '"' + attrs + '>' + label + '</a>';
    });

    out = out.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    out = out.replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>');

    codeTokens.forEach((tok) => {
      out = out.replace(tok.key, tok.html);
    });
    return out;
  }

  function renderMarkdownPreview(md) {
    const normalized = (md || '').replace(/\r\n?/g, '\n').trim();
    if (!normalized) {
      return '<p class="help-text">Live preview will appear here as you type...</p>';
    }

    let escaped = escapeHtml(normalized);
    const codeBlocks = {};
    let cbIdx = 0;

    escaped = escaped.replace(/```([a-zA-Z0-9_+-]*)\n([\s\S]*?)```/g, (_, lang, code) => {
      const key = '%%CB_' + cbIdx++ + '%%';
      const badge = lang ? '<span class="code-lang">' + lang + '</span>' : '';
      codeBlocks[key] =
        '<div class="code-wrap">' + badge + '<pre><code>' + code.replace(/\n$/, '') + '</code></pre></div>';
      return '\n' + key + '\n';
    });

    const lines = escaped.split('\n');
    const html = [];
    let inUl = false;
    let inOl = false;
    let inQuote = false;
    let para = [];

    const flushPara = () => {
      if (para.length) {
        html.push('<p>' + para.map(renderInline).join('<br>') + '</p>');
        para = [];
      }
    };

    const closeBlocks = () => {
      if (inUl) { html.push('</ul>'); inUl = false; }
      if (inOl) { html.push('</ol>'); inOl = false; }
      if (inQuote) { html.push('</blockquote>'); inQuote = false; }
    };

    lines.forEach((line) => {
      const t = line.trim();
      if (!t) {
        flushPara();
        closeBlocks();
        return;
      }
      if (codeBlocks[t]) {
        flushPara();
        closeBlocks();
        html.push(codeBlocks[t]);
        return;
      }
      if (/^([-*_]){3,}$/.test(t)) {
        flushPara();
        closeBlocks();
        html.push('<hr>');
        return;
      }
      const hMatch = t.match(/^(#{1,3})\s+(.+)$/);
      if (hMatch) {
        flushPara();
        closeBlocks();
        const tag = hMatch[1].length === 3 ? 'h3' : 'h2';
        html.push('<' + tag + '>' + renderInline(hMatch[2]) + '</' + tag + '>');
        return;
      }
      const qMatch = t.match(/^&gt;\s?(.*)$/);
      if (qMatch) {
        flushPara();
        if (inUl) { html.push('</ul>'); inUl = false; }
        if (inOl) { html.push('</ol>'); inOl = false; }
        if (!inQuote) { html.push('<blockquote>'); inQuote = true; }
        html.push('<p>' + renderInline(qMatch[1]) + '</p>');
        return;
      }
      const ulMatch = t.match(/^[-*]\s+(.+)$/);
      if (ulMatch) {
        flushPara();
        if (inOl) { html.push('</ol>'); inOl = false; }
        if (inQuote) { html.push('</blockquote>'); inQuote = false; }
        if (!inUl) { html.push('<ul>'); inUl = true; }
        html.push('<li>' + renderInline(ulMatch[1]) + '</li>');
        return;
      }
      const olMatch = t.match(/^\d+\.\s+(.+)$/);
      if (olMatch) {
        flushPara();
        if (inUl) { html.push('</ul>'); inUl = false; }
        if (inQuote) { html.push('</blockquote>'); inQuote = false; }
        if (!inOl) { html.push('<ol>'); inOl = true; }
        html.push('<li>' + renderInline(olMatch[1]) + '</li>');
        return;
      }
      closeBlocks();
      para.push(t);
    });

    flushPara();
    closeBlocks();
    return html.join('\n');
  }

  /* ---- 4. Wire Up Markdown Editors & Formatting Toolbar ---- */
  document.querySelectorAll('[data-md-editor]').forEach((editor) => {
    const textarea = editor.querySelector('textarea');
    const preview = editor.querySelector('[data-md-preview]');
    if (!textarea || !preview) return;

    const update = () => {
      preview.innerHTML = renderMarkdownPreview(textarea.value);
    };

    textarea.addEventListener('input', update);
    update();

    editor.querySelectorAll('[data-md-action]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const action = btn.getAttribute('data-md-action');
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selected = textarea.value.slice(start, end);
        let insert = '';

        switch (action) {
          case 'h2':
            insert = '\n## ' + (selected || 'Section Heading') + '\n';
            break;
          case 'h3':
            insert = '\n### ' + (selected || 'Subheading') + '\n';
            break;
          case 'bold':
            insert = '**' + (selected || 'bold text') + '**';
            break;
          case 'italic':
            insert = '*' + (selected || 'italic text') + '*';
            break;
          case 'code':
            insert = '`' + (selected || 'code') + '`';
            break;
          case 'codeblock':
            insert = '\n```php\n' + (selected || '// your code here') + '\n```\n';
            break;
          case 'list':
            insert = '\n- ' + (selected || 'List item') + '\n';
            break;
          case 'quote':
            insert = '\n> ' + (selected || 'Highlight or takeaway') + '\n';
            break;
          case 'link':
            insert = '[' + (selected || 'Link text') + '](https://example.com)';
            break;
          default:
            return;
        }

        textarea.setRangeText(insert, start, end, 'end');
        textarea.focus();
        update();
      });
    });
  });

  /* ---- 5. Local Image Upload Live Preview ---- */
  document.querySelectorAll('input[type="file"][data-preview-target]').forEach((input) => {
    input.addEventListener('change', () => {
      const targetId = input.getAttribute('data-preview-target');
      const img = targetId ? document.getElementById(targetId) : null;
      const file = input.files && input.files[0];
      if (!img || !file) return;

      const reader = new FileReader();
      reader.onload = (ev) => {
        img.src = ev.target.result;
        img.style.display = 'block';
      };
      reader.readAsDataURL(file);
    });
  });

  /* ---- 6. Range Slider Live Value Display ---- */
  document.querySelectorAll('input[type="range"][data-range-output]').forEach((range) => {
    const out = document.getElementById(range.getAttribute('data-range-output'));
    if (!out) return;
    const sync = () => { out.textContent = range.value + '%'; };
    range.addEventListener('input', sync);
    sync();
  });

  /* ---- 7. Accent Color Live Preview ---- */
  const accentPicker = document.getElementById('accentColorPicker');
  const accentHex = document.getElementById('accentColorHex');
  if (accentPicker && accentHex) {
    accentPicker.addEventListener('input', () => {
      accentHex.value = accentPicker.value;
      document.documentElement.style.setProperty('--accent', accentPicker.value);
    });
    accentHex.addEventListener('input', () => {
      if (/^#[0-9a-fA-F]{6}$/.test(accentHex.value)) {
        accentPicker.value = accentHex.value;
        document.documentElement.style.setProperty('--accent', accentHex.value);
      }
    });
  }

  /* ---- 8. CMS -> REST API Fetch Bridge & Delete Confirmation Modal ---- */
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';
  const toastEl = document.getElementById('apiToast');
  let toastTimer = null;

  function showToast(msg, isOk) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.className = 'api-toast show ' + (isOk ? 'ok' : 'err');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toastEl.classList.remove('show');
    }, 3600);
  }

  async function submitFormToApi(form) {
    const endpoint = form.getAttribute('data-api-endpoint');
    const method = (form.getAttribute('data-api-method') || 'POST').toUpperCase();
    const redirectUrl = form.getAttribute('data-api-redirect');
    const submitBtn = form.querySelector('button[type="submit"]');
    const origHtml = submitBtn ? submitBtn.innerHTML : '';

    if (submitBtn) {
      submitBtn.disabled = true;
    }

    try {
      const hasFile = form.enctype === 'multipart/form-data' || form.querySelector('input[type="file"]');
      let res;

      if (hasFile) {
        const fd = new FormData(form);
        // Handle unchecked checkboxes explicitly for boolean fields
        form.querySelectorAll('input[type="checkbox"][data-api-bool]').forEach((cb) => {
          fd.set(cb.name, cb.checked ? '1' : '0');
        });
        if (method !== 'POST') {
          fd.set('_method', method);
        }
        res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: fd,
        });
      } else {
        const payload = {};
        const fd = new FormData(form);
        for (const [key, val] of fd.entries()) {
          if (key === 'csrf_token' || key === 'action') continue;
          payload[key] = val;
        }
        // Include unchecked boolean checkboxes as 0
        form.querySelectorAll('input[type="checkbox"][data-api-bool]').forEach((cb) => {
          payload[cb.name] = cb.checked ? 1 : 0;
        });

        res = await fetch(endpoint, {
          method: method,
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: method === 'DELETE' ? undefined : JSON.stringify(payload),
        });
      }

      const data = await res.json();
      if (!res.ok || !data.ok) {
        showToast('API ' + res.status + ': ' + (data.message || 'Request failed.'), false);
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origHtml;
        }
        return;
      }

      showToast('API ' + res.status + ': ' + (data.message || 'Saved.'), true);
      setTimeout(() => {
        if (redirectUrl) {
          window.location.href = redirectUrl;
        } else {
          window.location.reload();
        }
      }, 350);
    } catch (err) {
      showToast('Network error calling API endpoint.', false);
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = origHtml;
      }
    }
  }

  const modal = document.getElementById('confirmDeleteModal');
  const modalText = document.getElementById('confirmDeleteText');
  const modalConfirm = document.getElementById('confirmDeleteBtn');
  const modalCancel = document.getElementById('cancelDeleteBtn');
  let pendingForm = null;

  document.querySelectorAll('form[data-api-endpoint]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== 'true') {
        e.preventDefault();
        pendingForm = form;
        if (modalText) {
          modalText.textContent = form.getAttribute('data-confirm') || 'Are you sure you want to delete this item?';
        }
        if (modal) modal.classList.add('open');
        return;
      }
      e.preventDefault();
      submitFormToApi(form);
    });
  });

  if (modal && modalConfirm && modalCancel) {
    document.querySelectorAll('form[data-confirm]:not([data-api-endpoint])').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (form.dataset.confirmed === 'true') return;
        e.preventDefault();
        pendingForm = form;
        if (modalText) {
          modalText.textContent = form.getAttribute('data-confirm') || 'Are you sure you want to delete this item?';
        }
        modal.classList.add('open');
      });
    });

    modalConfirm.addEventListener('click', () => {
      const target = pendingForm;
      pendingForm = null;
      modal.classList.remove('open');
      if (!target) return;

      if (target.hasAttribute('data-api-endpoint')) {
        target.dataset.confirmed = 'true';
        submitFormToApi(target);
      } else {
        target.dataset.confirmed = 'true';
        target.submit();
      }
    });

    modalCancel.addEventListener('click', () => {
      pendingForm = null;
      modal.classList.remove('open');
    });

    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        pendingForm = null;
        modal.classList.remove('open');
      }
    });
  }

  /* ---- 9. One-Click Copy Buttons (API URLs & Postman Token) ---- */
  document.querySelectorAll('[data-copy-target]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.getAttribute('data-copy-target');
      const input = id ? document.getElementById(id) : null;
      if (!input) return;
      try {
        await navigator.clipboard.writeText(input.value);
        showToast('Copied to clipboard!', true);
      } catch (_) {
        input.select();
        document.execCommand('copy');
        showToast('Copied to clipboard!', true);
      }
    });
  });
})();
