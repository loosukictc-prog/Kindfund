/**
 * Kindfund ERP — Real-Time Sync Engine
 * =====================================
 * Long-polling against the audit log to detect changes made by
 * other users and refresh the active page automatically.
 *
 * Strategy: Server-Sent Events preferred (SSE); falls back to
 * long-polling every POLL_INTERVAL ms.
 *
 * What gets refreshed:
 *  - Dashboard stats (employees, children, payroll, leave)
 *  - Leave requests list (when on /leave)
 *  - Attendance (when on /attendance)
 *  - Notifications badge
 */
(function () {
  'use strict';

  const POLL_INTERVAL   = 20000;   // 20 seconds
  const IDLE_PAUSE      = 120000;  // pause after 2 min of no user activity
  const NOTIF_INTERVAL  = 30000;   // check notifications every 30s

  let _pollTimer    = null;
  let _notifTimer   = null;
  let _lastActivity = Date.now();
  let _lastLogId    = 0;           // track last seen audit log id

  // Track user activity to pause polling when idle
  ['click','keydown','mousemove','scroll','touchstart'].forEach(ev =>
    document.addEventListener(ev, () => { _lastActivity = Date.now(); }, { passive: true })
  );

  function isIdle() {
    return Date.now() - _lastActivity > IDLE_PAUSE;
  }

  // ── Indicator helpers ────────────────────────────────────────
  function setIndicator(state) {
    const el = document.getElementById('rt-indicator');
    if (!el) return;
    if (state === 'live') {
      el.innerHTML = '<span class="rt-dot"></span>Live';
      el.style.color = 'var(--success)';
    } else if (state === 'polling') {
      el.innerHTML = '<span class="rt-dot" style="background:var(--accent)"></span>Syncing…';
      el.style.color = 'var(--accent)';
    } else {
      el.innerHTML = '<span class="rt-dot" style="background:var(--text-muted)"></span>Paused';
      el.style.color = 'var(--text-muted)';
    }
  }

  // ── Check for changes via audit log ─────────────────────────
  async function checkForChanges() {
    if (isIdle()) { setIndicator('paused'); return; }
    if (!window.Auth?.token()) return;

    setIndicator('polling');
    try {
      const res = await fetch(
        `${window.API}/admin/audit-log?per_page=1`,
        { headers: { 'Authorization': 'Bearer ' + window.Auth.token(), 'Content-Type': 'application/json' } }
      );
      if (!res.ok) { setIndicator('paused'); return; }
      const j = await res.json();
      const rows = j.data || [];
      if (!rows.length) { setIndicator('live'); return; }

      const latestId = parseInt(rows[0].id || 0);
      if (_lastLogId === 0) {
        // First poll — just record baseline
        _lastLogId = latestId;
        setIndicator('live');
        return;
      }

      if (latestId > _lastLogId) {
        _lastLogId = latestId;
        const action = rows[0].action || '';
        const module = rows[0].module || '';
        // Refresh current page data if relevant change detected
        refreshIfRelevant(module, action, rows[0].user_name || 'Another user');
      }
      setIndicator('live');
    } catch {
      setIndicator('paused');
    }
  }

  // ── Refresh current page if the change is relevant ──────────
  function refreshIfRelevant(module, action, userName) {
    const page = window.currentPage || '';

    const pageModuleMap = {
      '/employees':    ['employees'],
      '/leave':        ['leave'],
      '/attendance':   ['attendance'],
      '/payroll':      ['payroll'],
      '/children':     ['children'],
      '/dashboard':    ['employees','children','leave','payroll'],
      '/dashboard/director': ['homes','children','employees','payroll'],
      '/homes':        ['homes'],
      '/reports':      ['payroll','leave','employees'],
    };

    const relevantModules = pageModuleMap[page] || [];
    if (!relevantModules.includes(module)) return;

    // Show a non-intrusive notification
    showUpdateToast(module, action, userName);

    // Reload the page data after a short delay
    setTimeout(() => {
      if (typeof window.renderPage === 'function') {
        window.renderPage(page);
      }
    }, 1500);
  }

  // ── Subtle update toast (different from error toasts) ────────
  function showUpdateToast(module, action, userName) {
    const c = document.getElementById('toast-container');
    if (!c) return;
    const d = document.createElement('div');
    d.className = 'toast';
    d.style.borderLeftColor = 'var(--info)';
    d.innerHTML = `
      <div style="font-size:16px">🔄</div>
      <div class="toast-content">
        <div class="toast-title" style="font-size:12px">Data Updated</div>
        <div class="toast-msg">${escRT(userName)} updated ${escRT(module)} — refreshing…</div>
      </div>
      <button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
    c.appendChild(d);
    setTimeout(() => d.remove(), 4000);
  }

  function escRT(v) {
    return String(v || '')
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }

  // ── Notifications badge ───────────────────────────────────────
  async function checkNotifications() {
    if (!window.Auth?.token()) return;
    try {
      const res = await fetch(`${window.API}/alerts`, {
        headers: { 'Authorization': 'Bearer ' + window.Auth.token(), 'Content-Type': 'application/json' }
      });
      if (!res.ok) return;
      const j = await res.json();
      const unread = (j.data || []).filter(a => !a.is_read).length;
      const dot = document.getElementById('notif-dot');
      if (dot) dot.style.display = unread > 0 ? '' : 'none';
      const btn = document.getElementById('notif-btn');
      if (btn) btn.setAttribute('aria-label', `Notifications${unread > 0 ? ` (${unread} unread)` : ''}`);
    } catch { /* silent */ }
  }

  // ── SSE support (future — falls back to polling for now) ──────
  function trySSE() {
    // SSE requires a persistent server-side endpoint (/api/v1/stream)
    // Until that's built, we use polling.
    return false;
  }

  // ── Start / Stop ──────────────────────────────────────────────
  function start() {
    if (trySSE()) return; // would use SSE instead
    _pollTimer  = setInterval(checkForChanges, POLL_INTERVAL);
    _notifTimer = setInterval(checkNotifications, NOTIF_INTERVAL);
    // First check after 5s (give page time to load)
    setTimeout(checkForChanges, 5000);
    setTimeout(checkNotifications, 3000);
  }

  function stop() {
    clearInterval(_pollTimer);
    clearInterval(_notifTimer);
    setIndicator('paused');
  }

  // Pause when tab hidden, resume when visible
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop();
    else { start(); }
  });

  // Expose for external control
  window.LiveSync = { start, stop, checkNow: checkForChanges };

  // Auto-start when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
