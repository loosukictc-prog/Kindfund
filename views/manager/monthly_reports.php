<?php
$pageTitle = 'Monthly Reports';
$activeNav = 'reports';
require __DIR__ . '/_layout.php';
?>
<style>
        /* ── Workflow stepper ───────────────────────────────── */
        .workflow-stepper {
            display: flex;
            align-items: flex-start;
            gap: 0;
            margin-bottom: 32px;
            overflow-x: auto;
            padding-bottom: 4px;
        }
        .wf-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            min-width: 90px;
            position: relative;
        }
        .wf-step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 18px;
            left: calc(50% + 18px);
            right: calc(-50% + 18px);
            height: 2px;
            background: var(--border);
            z-index: 0;
        }
        .wf-step.done:not(:last-child)::after { background: var(--success); }
        .wf-step.active:not(:last-child)::after { background: var(--border); }
        .wf-dot {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 700;
            background: var(--border); color: var(--text-muted);
            border: 2px solid var(--border);
            position: relative; z-index: 1;
            transition: all .2s;
        }
        .wf-step.done .wf-dot  { background: var(--success); border-color: var(--success); color: #fff; }
        .wf-step.active .wf-dot{ background: var(--primary); border-color: var(--primary); color: #fff; box-shadow: 0 0 0 4px var(--primary-light); }
        .wf-label { font-size: 11px; font-weight: 600; color: var(--text-muted); margin-top: 8px; text-align: center; line-height: 1.3; }
        .wf-step.done   .wf-label  { color: var(--success); }
        .wf-step.active .wf-label  { color: var(--primary); }

        /* ── Status badge map ───────────────────────────────── */
        .status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .s-draft                   { background: var(--border); color: var(--text-muted); }
        .s-manager_reviewed        { background: var(--info-light); color: var(--info); }
        .s-submitted_to_director   { background: var(--accent-light); color: var(--warning); }
        .s-director_approved       { background: var(--success-light); color: var(--success); }
        .s-director_requested_changes { background: var(--danger-light); color: var(--danger); }
        .s-finance_validated       { background: var(--purple-light); color: var(--purple); }
        .s-finalized               { background: var(--success-light); color: var(--success); }

        /* ── Report cards ───────────────────────────────────── */
        .report-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 18px 22px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 18px;
            transition: box-shadow .2s;
        }
        .report-card:hover { box-shadow: var(--shadow); }
        .report-card-icon {
            width: 48px; height: 48px; border-radius: 12px;
            background: var(--primary-light);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
        }
        .report-card-body { flex: 1; min-width: 0; }
        .report-card-id   { font-weight: 700; font-size: 14px; color: var(--text); }
        .report-card-period { font-size: 13px; color: var(--text-muted); margin-top: 2px; }
        .report-card-actions { display: flex; gap: 8px; flex-shrink: 0; flex-wrap: wrap; }

        /* ── Section header ─────────────────────────────────── */
        .section-divider {
            display: flex; align-items: center; gap: 12px;
            margin: 28px 0 18px;
        }
        .section-divider h2 { font-size: 15px; font-weight: 700; white-space: nowrap; }
        .section-divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

        /* ── Modal panels ───────────────────────────────────── */
        .report-preview-box {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 16px;
            font-size: 13px;
            color: var(--text-secondary);
            white-space: pre-wrap;
            max-height: 260px;
            overflow-y: auto;
            font-family: 'Inter', monospace;
            line-height: 1.7;
        }
        .comment-item {
            background: var(--bg);
            border-left: 3px solid var(--primary);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            padding: 10px 14px;
            margin-bottom: 8px;
        }
        .comment-item .comment-by   { font-weight: 700; font-size: 12px; color: var(--text); }
        .comment-item .comment-at   { font-size: 11px; color: var(--text-muted); margin-left: 6px; }
        .comment-item .comment-text { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

        .attachment-row {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 12px; border: 1px solid var(--border);
            border-radius: var(--radius-sm); margin-bottom: 6px;
            font-size: 13px;
        }
        .attachment-row a { color: var(--primary); font-weight: 600; flex: 1; }

        /* ── History timeline ───────────────────────────────── */
        .history-timeline { list-style: none; padding: 0; margin: 0; }
        .history-timeline li {
            display: flex; gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid var(--border-light);
            font-size: 12px;
            color: var(--text-muted);
        }
        .history-timeline li:last-child { border-bottom: none; }
        .ht-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--primary); margin-top: 4px; flex-shrink: 0;
        }

        /* ── Generate card ──────────────────────────────────── */
        .generate-card {
            background: linear-gradient(135deg, #1E50D5 0%, #7C3AED 100%);
            border-radius: var(--radius-md);
            padding: 28px 32px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 28px;
        }
        .generate-card .gc-icon { font-size: 40px; flex-shrink: 0; }
        .generate-card h2 { font-size: 18px; font-weight: 800; margin-bottom: 4px; }
        .generate-card p  { font-size: 13px; opacity: .8; }
        .generate-card .gc-right { margin-left: auto; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .gc-period-input {
            padding: 9px 14px; border: 1.5px solid rgba(255,255,255,.4);
            border-radius: var(--radius); background: rgba(255,255,255,.15);
            color: #fff; font-size: 14px; font-weight: 600; width: 140px;
        }
        .gc-period-input::placeholder { color: rgba(255,255,255,.6); }
        .gc-period-input:focus { outline: none; border-color: #fff; background: rgba(255,255,255,.25); }

        /* ── Empty state ────────────────────────────────────── */
        .empty-card {
            text-align: center; padding: 56px 20px;
            border: 2px dashed var(--border);
            border-radius: var(--radius-md);
        }
        .empty-card .ei { font-size: 44px; margin-bottom: 12px; opacity: .45; }
        .empty-card h3  { font-size: 16px; font-weight: 700; margin-bottom: 6px; }
        .empty-card p   { font-size: 13px; color: var(--text-muted); }
    </style>
    <!-- Page header -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <div>
            <div class="page-title">📋 Monthly Reports</div>
            <div class="page-subtitle">Generate AI drafts, review, annotate and submit to Director for approval.</div>
        </div>
        <div>
            <button class="btn btn-secondary btn-sm" id="refreshBtn">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>
                Refresh
            </button>
        </div>
    </div>

    <!-- Workflow stepper (visual only, updated by JS) -->
    <div class="workflow-stepper" id="workflowStepper" aria-label="Workflow stages">
        <div class="wf-step active" id="ws-collect">
            <div class="wf-dot">1</div>
            <div class="wf-label">Collect<br>Data</div>
        </div>
        <div class="wf-step" id="ws-draft">
            <div class="wf-dot">2</div>
            <div class="wf-label">AI<br>Draft</div>
        </div>
        <div class="wf-step" id="ws-review">
            <div class="wf-dot">3</div>
            <div class="wf-label">Manager<br>Review</div>
        </div>
        <div class="wf-step" id="ws-submit">
            <div class="wf-dot">4</div>
            <div class="wf-label">Submit to<br>Director</div>
        </div>
        <div class="wf-step" id="ws-director">
            <div class="wf-dot">5</div>
            <div class="wf-label">Director<br>Approval</div>
        </div>
        <div class="wf-step" id="ws-finance">
            <div class="wf-dot">6</div>
            <div class="wf-label">Finance<br>Validation</div>
        </div>
        <div class="wf-step" id="ws-finalize">
            <div class="wf-dot">7</div>
            <div class="wf-label">Final<br>Report</div>
        </div>
    </div>

    <!-- Generate new draft -->
    <div class="generate-card">
        <div class="gc-icon">🤖</div>
        <div>
            <h2>Generate AI Draft</h2>
            <p>Collects data from Budget, Payment, Maintenance &amp; Proposal modules and builds a draft.</p>
        </div>
        <div class="gc-right">
            <input type="month" id="periodInput" class="gc-period-input" placeholder="YYYY-MM" />
            <button class="btn btn-secondary" id="generateBtn" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                Generate Draft
            </button>
        </div>
    </div>

    <!-- Reports list -->
    <div class="section-divider"><h2>Your Reports</h2></div>
    <div id="reportsList">
        <div class="loading-center"><div class="spinner spinner-lg"></div></div>
    </div>

<!-- ════════════════════════════════════════════════════════════════
     REVIEW MODAL
════════════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="reviewOverlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="reviewModalTitle">
    <div class="modal modal-lg">
        <div class="modal-header">
            <div style="display:flex;align-items:center;gap:12px;">
                <span style="font-size:22px;">📝</span>
                <div>
                    <div class="modal-title" id="reviewModalTitle">Review Report</div>
                    <div id="reviewModalMeta" style="font-size:12px;color:var(--text-muted);margin-top:2px;"></div>
                </div>
            </div>
            <button class="modal-close" id="closeReview" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body" style="max-height:70vh;overflow-y:auto;">

            <!-- Tabs -->
            <div class="tabs" role="tablist">
                <div class="tab active" role="tab" data-tab="summary" aria-selected="true">Summary</div>
                <div class="tab" role="tab" data-tab="data">Raw Data</div>
                <div class="tab" role="tab" data-tab="comments">Comments</div>
                <div class="tab" role="tab" data-tab="attachments">Attachments</div>
                <div class="tab" role="tab" data-tab="history">History</div>
            </div>

            <!-- Tab: Summary -->
            <div id="tab-summary" class="tab-panel">
                <div class="report-preview-box" id="summaryBox">Loading…</div>
            </div>

            <!-- Tab: Raw Data -->
            <div id="tab-data" class="tab-panel" style="display:none;">
                <div class="report-preview-box" id="dataBox" style="font-size:12px;"></div>
            </div>

            <!-- Tab: Comments -->
            <div id="tab-comments" class="tab-panel" style="display:none;">
                <div id="existingComments" style="margin-bottom:16px;"></div>
                <div class="form-group">
                    <label for="managerComments">Add Your Comment / Correction</label>
                    <textarea id="managerComments" rows="4" placeholder="Describe operational notes, corrections, or action items…"></textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                    <button class="btn btn-primary btn-sm" id="saveCommentBtn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save Comment
                    </button>
                </div>
            </div>

            <!-- Tab: Attachments -->
            <div id="tab-attachments" class="tab-panel" style="display:none;">
                <div id="attachmentList" style="margin-bottom:16px;"></div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <input type="file" id="attachmentFile" style="flex:1;min-width:200px;" />
                    <button class="btn btn-secondary btn-sm" id="uploadAttachmentBtn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0018 9h-1.26A8 8 0 103 16.3"/></svg>
                        Upload File
                    </button>
                </div>
            </div>

            <!-- Tab: History -->
            <div id="tab-history" class="tab-panel" style="display:none;">
                <ul class="history-timeline" id="historyList"></ul>
            </div>

        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="closeReview2">Close</button>
            <button class="btn btn-primary" id="submitToDirectorBtn" style="display:none;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                Submit to Director
            </button>
        </div>
    </div>
</div>

<!-- Toast container handled by layout -->

<script>
(function () {
    'use strict';

    const API = '<?= $appUrl ?>/api/v1';

    // ── Helpers ──────────────────────────────────────────────
    function authHeaders(includeContentType = true) {
        const h = {};
        if (includeContentType) h['Content-Type'] = 'application/json';
        try {
            const t = localStorage.getItem('kf_access_token') ||
                      localStorage.getItem('accessToken') ||
                      localStorage.getItem('token');
            if (t) h['Authorization'] = 'Bearer ' + t;
        } catch (e) {}
        return h;
    }

    function toast(msg, type = 'info') {
        window.mgToast(msg, type);
    }

    function fmtStatus(s) {
        const map = {
            draft: 'Draft',
            manager_reviewed: 'Manager Reviewed',
            submitted_to_director: 'Submitted to Director',
            director_approved: 'Director Approved',
            director_requested_changes: 'Changes Requested',
            finance_validated: 'Finance Validated',
            finalized: 'Finalized',
        };
        return map[s] || s;
    }

    function statusBadge(s) {
        return `<span class="status-badge s-${s}">${fmtStatus(s)}</span>`;
    }

    function fmtDate(d) {
        if (!d) return '—';
        try { return new Date(d).toLocaleString(); } catch (e) { return d; }
    }

    // ── Workflow stepper ─────────────────────────────────────
    const STATUS_STEP = {
        draft:                       2,
        manager_reviewed:            3,
        submitted_to_director:       4,
        director_approved:           5,
        director_requested_changes:  4,
        finance_validated:           6,
        finalized:                   7,
    };
    const STEP_IDS = ['ws-collect','ws-draft','ws-review','ws-submit','ws-director','ws-finance','ws-finalize'];

    function updateStepper(status) {
        const active = STATUS_STEP[status] || 1;
        STEP_IDS.forEach((id, idx) => {
            const el = document.getElementById(id);
            el.className = 'wf-step';
            if (idx + 1 < active) el.classList.add('done');
            else if (idx + 1 === active) el.classList.add('active');
        });
    }

    // ── State ────────────────────────────────────────────────
    let currentReportId = null;
    let allReports = [];

    // ── List ─────────────────────────────────────────────────
    async function fetchList() {
        const container = document.getElementById('reportsList');
        container.innerHTML = '<div class="loading-center"><div class="spinner spinner-lg"></div></div>';
        try {
            const res = await fetch(API + '/reports/monthly', { headers: authHeaders() });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const j = await res.json();
            allReports = j.data || j || [];
            renderList(allReports);
        } catch (e) {
            container.innerHTML = `<div class="empty-card"><div class="ei">⚠️</div><h3>Failed to load reports</h3><p>${e.message}</p></div>`;
        }
    }

    function renderList(items) {
        const container = document.getElementById('reportsList');
        if (!items || items.length === 0) {
            container.innerHTML = `<div class="empty-card">
                <div class="ei">📄</div>
                <h3>No reports yet</h3>
                <p>Generate your first AI draft above to get started.</p>
            </div>`;
            return;
        }

        // Update stepper to latest report's status
        const latest = items[0];
        if (latest && latest.status) updateStepper(latest.status);

        container.innerHTML = '';
        items.forEach(r => {
            const canReview  = ['draft', 'manager_reviewed', 'director_requested_changes'].includes(r.status);
            const canSubmit  = ['draft', 'manager_reviewed'].includes(r.status);

            const card = document.createElement('div');
            card.className = 'report-card';
            card.innerHTML = `
                <div class="report-card-icon">📋</div>
                <div class="report-card-body">
                    <div class="report-card-id">${r.id}</div>
                    <div class="report-card-period">
                        Period: <strong>${r.period || '—'}</strong>
                        &nbsp;·&nbsp; Generated: ${fmtDate(r.generated_at)}
                    </div>
                    <div style="margin-top:6px;">${statusBadge(r.status)}</div>
                </div>
                <div class="report-card-actions">
                    <button class="btn btn-secondary btn-sm" data-action="view" data-id="${r.id}" aria-label="View report">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        View
                    </button>
                    ${canReview ? `<button class="btn btn-primary btn-sm" data-action="review" data-id="${r.id}">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Review
                    </button>` : ''}
                    ${canSubmit ? `<button class="btn btn-success btn-sm" data-action="submit" data-id="${r.id}">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        Submit
                    </button>` : ''}
                </div>`;
            container.appendChild(card);
        });
    }

    document.getElementById('reportsList').addEventListener('click', e => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const id = btn.dataset.id;
        const action = btn.dataset.action;
        if (action === 'view')   openReview(id, true);
        if (action === 'review') openReview(id, false);
        if (action === 'submit') confirmSubmit(id);
    });

    // ── Generate draft ────────────────────────────────────────
    document.getElementById('generateBtn').addEventListener('click', async () => {
        const periodEl = document.getElementById('periodInput');
        const period = periodEl.value || new Date().toISOString().slice(0, 7);
        const btn = document.getElementById('generateBtn');
        btn.disabled = true;
        btn.innerHTML = '<div class="spinner" style="width:14px;height:14px;border-width:2px;border-color:rgba(255,255,255,.3);border-top-color:#fff;"></div> Generating…';
        try {
            const res = await fetch(API + '/reports/monthly/generate-draft', {
                method: 'POST', headers: authHeaders(),
                body: JSON.stringify({ period }),
            });
            const j = await res.json();
            if (!res.ok) throw new Error(j.message || 'Generation failed');
            toast('AI draft generated for period ' + period, 'success', 'Draft Created');
            await fetchList();
            // Open the new draft automatically
            if (j.data && j.data.id) openReview(j.data.id, false);
        } catch (e) {
            toast(e.message, 'error', 'Generation Failed');
        } finally {
            btn.disabled = false;
            btn.innerHTML = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg> Generate Draft`;
        }
    });

    document.getElementById('refreshBtn').addEventListener('click', fetchList);

    // ── Review modal ──────────────────────────────────────────
    async function openReview(id, readOnly = false) {
        currentReportId = id;
        document.getElementById('reviewOverlay').style.display = 'flex';
        document.getElementById('reviewModalTitle').textContent = 'Loading report…';
        document.getElementById('reviewModalMeta').textContent = '';
        document.getElementById('summaryBox').textContent = 'Loading…';
        document.getElementById('dataBox').textContent = '';
        document.getElementById('existingComments').innerHTML = '';
        document.getElementById('managerComments').value = '';
        document.getElementById('attachmentList').innerHTML = '';
        document.getElementById('historyList').innerHTML = '';
        switchTab('summary');

        try {
            const res = await fetch(API + '/reports/monthly/' + id, { headers: authHeaders() });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const j = await res.json();
            const r = j.data || j;
            populateModal(r, readOnly);
        } catch (e) {
            document.getElementById('reviewModalTitle').textContent = 'Error';
            document.getElementById('summaryBox').textContent = 'Failed to load: ' + e.message;
            toast(e.message, 'error', 'Load Failed');
        }
    }

    function populateModal(r, readOnly) {
        document.getElementById('reviewModalTitle').textContent = `Report: ${r.id}`;
        document.getElementById('reviewModalMeta').innerHTML =
            `Period: <strong>${r.period}</strong> &nbsp;·&nbsp; ${statusBadge(r.status)}`;

        // Summary tab
        document.getElementById('summaryBox').textContent =
            (r.executive_summary || '(No summary generated)');

        // Data tab
        document.getElementById('dataBox').textContent =
            JSON.stringify(r.data || {}, null, 2);

        // Comments tab
        const ec = document.getElementById('existingComments');
        if (r.comments && r.comments.length > 0) {
            ec.innerHTML = `<div style="font-weight:700;font-size:13px;margin-bottom:8px;">Previous Comments (${r.comments.length})</div>`;
            r.comments.forEach(c => {
                const d = document.createElement('div');
                d.className = 'comment-item';
                d.innerHTML = `<div><span class="comment-by">${c.by}</span><span class="comment-at">${fmtDate(c.at)}</span></div>
                    <div class="comment-text">${c.text}</div>`;
                ec.appendChild(d);
            });
        } else {
            ec.innerHTML = '<div class="text-muted text-sm">No comments yet.</div>';
        }
        // Director notes
        if (r.director_notes) {
            ec.innerHTML += `<div class="comment-item" style="border-left-color:var(--warning);">
                <div><span class="comment-by" style="color:var(--warning);">Director</span><span class="comment-at">${fmtDate(r.history?.find(h=>h.action?.startsWith('director'))?.when)}</span></div>
                <div class="comment-text">${r.director_notes}</div>
            </div>`;
        }

        // Attachments tab
        renderAttachmentsInModal(r.attachments || []);

        // History tab
        const hl = document.getElementById('historyList');
        if (r.history && r.history.length > 0) {
            hl.innerHTML = '';
            [...r.history].reverse().forEach(h => {
                const li = document.createElement('li');
                li.innerHTML = `<div class="ht-dot"></div>
                    <div><strong>${h.action}</strong> by ${h.by || 'system'} <span style="margin-left:6px;">${fmtDate(h.when)}</span></div>`;
                hl.appendChild(li);
            });
        } else {
            hl.innerHTML = '<li><div class="ht-dot"></div><div class="text-muted">No history yet.</div></li>';
        }

        // Submit to director button visibility
        const submitBtn = document.getElementById('submitToDirectorBtn');
        const canSubmit = ['draft', 'manager_reviewed'].includes(r.status) && !readOnly;
        submitBtn.style.display = canSubmit ? 'inline-flex' : 'none';

        // Disable comment textarea if read-only or already submitted
        const cmtArea = document.getElementById('managerComments');
        const cmtBtn  = document.getElementById('saveCommentBtn');
        const editable = !readOnly && ['draft','manager_reviewed','director_requested_changes'].includes(r.status);
        cmtArea.disabled = !editable;
        cmtBtn.disabled  = !editable;
        if (!editable) cmtArea.placeholder = 'Comments cannot be added at this stage.';

        updateStepper(r.status);
    }

    function renderAttachmentsInModal(attachments) {
        const container = document.getElementById('attachmentList');
        if (!attachments || attachments.length === 0) {
            container.innerHTML = '<div class="text-muted text-sm">No attachments yet.</div>';
            return;
        }
        container.innerHTML = '';
        attachments.forEach(a => {
            const row = document.createElement('div');
            row.className = 'attachment-row';
            row.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <a href="${a.path || '#'}" target="_blank" rel="noopener">${a.filename || 'File'}</a>
                <span class="text-muted text-xs">by ${a.uploaded_by || '?'} on ${fmtDate(a.uploaded_at)}</span>`;
            container.appendChild(row);
        });
    }

    // Close modal
    ['closeReview', 'closeReview2'].forEach(id => {
        document.getElementById(id).addEventListener('click', () => {
            document.getElementById('reviewOverlay').style.display = 'none';
            currentReportId = null;
        });
    });
    document.getElementById('reviewOverlay').addEventListener('click', e => {
        if (e.target === document.getElementById('reviewOverlay')) {
            document.getElementById('reviewOverlay').style.display = 'none';
            currentReportId = null;
        }
    });

    // ── Tab switching ─────────────────────────────────────────
    function switchTab(name) {
        document.querySelectorAll('.tab').forEach(t => {
            const isActive = t.dataset.tab === name;
            t.classList.toggle('active', isActive);
            t.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        document.querySelectorAll('.tab-panel').forEach(p => {
            p.style.display = p.id === 'tab-' + name ? 'block' : 'none';
        });
    }
    document.querySelectorAll('.tab').forEach(t => {
        t.addEventListener('click', () => switchTab(t.dataset.tab));
    });

    // ── Save comment ──────────────────────────────────────────
    document.getElementById('saveCommentBtn').addEventListener('click', async () => {
        if (!currentReportId) return;
        const comments = document.getElementById('managerComments').value.trim();
        if (!comments) { toast('Please add a comment before saving.', 'warning'); return; }
        const btn = document.getElementById('saveCommentBtn');
        btn.disabled = true; btn.textContent = 'Saving…';
        try {
            const res = await fetch(API + '/reports/monthly/' + currentReportId + '/manager-review', {
                method: 'POST', headers: authHeaders(),
                body: JSON.stringify({ comments }),
            });
            const j = await res.json();
            if (!res.ok) throw new Error(j.message || 'Failed to save');
            toast('Comment saved', 'success');
            document.getElementById('managerComments').value = '';
            // Refresh modal content
            const r2 = await fetch(API + '/reports/monthly/' + currentReportId, { headers: authHeaders() });
            const j2 = await r2.json();
            populateModal(j2.data || j2, false);
            await fetchList();
        } catch (e) {
            toast(e.message, 'error', 'Save Failed');
        } finally {
            btn.disabled = false; btn.textContent = 'Save Comment';
        }
    });

    // ── Submit to Director ────────────────────────────────────
    document.getElementById('submitToDirectorBtn').addEventListener('click', () => {
        if (currentReportId) confirmSubmit(currentReportId, true);
    });

    async function confirmSubmit(id, fromModal = false) {
        if (!confirm('Submit this report to the Director for approval?\n\nThis action cannot be undone.')) return;
        try {
            const res = await fetch(API + '/reports/monthly/' + id + '/submit', {
                method: 'POST', headers: authHeaders(),
                body: JSON.stringify({ note: '' }),
            });
            const j = await res.json();
            if (!res.ok) throw new Error(j.message || 'Failed to submit');
            toast('Report submitted to the Director for approval.', 'success', 'Submitted');
            if (fromModal) {
                document.getElementById('reviewOverlay').style.display = 'none';
                currentReportId = null;
            }
            await fetchList();
        } catch (e) {
            toast(e.message, 'error', 'Submit Failed');
        }
    }

    // ── Upload attachment ─────────────────────────────────────
    document.getElementById('uploadAttachmentBtn').addEventListener('click', async () => {
        if (!currentReportId) { toast('Open a report first.', 'warning'); return; }
        const fileEl = document.getElementById('attachmentFile');
        if (!fileEl.files || fileEl.files.length === 0) { toast('Select a file to upload.', 'warning'); return; }
        const fd = new FormData();
        fd.append('file', fileEl.files[0]);
        const btn = document.getElementById('uploadAttachmentBtn');
        btn.disabled = true; btn.textContent = 'Uploading…';
        try {
            const res = await fetch(API + '/reports/monthly/' + currentReportId + '/attachments', {
                method: 'POST',
                headers: authHeaders(false), // no Content-Type — let browser set boundary
                body: fd,
            });
            const j = await res.json();
            if (!res.ok) throw new Error(j.message || 'Upload failed');
            toast('File uploaded successfully.', 'success');
            fileEl.value = '';
            // Refresh attachments
            const r2 = await fetch(API + '/reports/monthly/' + currentReportId, { headers: authHeaders() });
            const j2 = await r2.json();
            const rpt = j2.data || j2;
            renderAttachmentsInModal(rpt.attachments || []);
        } catch (e) {
            toast(e.message, 'error', 'Upload Failed');
        } finally {
            btn.disabled = false;
            btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0018 9h-1.26A8 8 0 103 16.3"/></svg> Upload File`;
        }
    });

    // ── Init ──────────────────────────────────────────────────
    // Set period input default to current month
    const now = new Date();
    document.getElementById('periodInput').value =
        now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');

    fetchList();
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
