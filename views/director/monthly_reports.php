<?php
// Director-facing Monthly Reports approval page
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Director — Monthly Reports</title>
    <link rel="stylesheet" href="/assets/css/app.css" />
    <style>
        .container{max-width:1100px;margin:32px auto;padding:20px;background:#fff;border-radius:8px;box-shadow:0 6px 20px rgba(12,15,20,0.06)}
        .muted{color:#6b7280}
        .btn{display:inline-block;padding:8px 12px;border-radius:6px;border:1px solid #d1d5db;background:#fff;color:#111;cursor:pointer}
        .btn.primary{background:#0ea5a4;color:#fff;border-color:transparent}
        .btn.warn{background:#f97316;color:#fff;border-color:transparent}
        .card{padding:12px;border:1px solid #eef2f7;border-radius:8px;margin-bottom:12px}
        .modal{position:fixed;inset:0;background:rgba(2,6,23,0.6);display:none;align-items:center;justify-content:center;padding:20px}
        .modal .panel{background:#fff;padding:18px;border-radius:8px;max-width:900px;width:100%;max-height:80vh;overflow:auto}
        textarea{width:100%;min-height:110px;padding:10px;border-radius:6px;border:1px solid #e6edf3}
    </style>
</head>
<body>
<div class="container">
    <h1>Submitted Monthly Reports — Director Review</h1>
    <p class="muted">Approve or request changes for reports submitted by Managers.</p>

    <div id="reportsList"></div>
</div>

<!-- Approval modal -->
<div id="actionModal" class="modal" role="dialog" aria-hidden="true">
    <div class="panel">
        <h3 id="modalTitle">Action on Report</h3>
        <div id="reportPreview" class="muted" style="white-space:pre-wrap;margin-bottom:12px"></div>
        <label for="directorNotes">Notes (optional)</label>
        <textarea id="directorNotes" placeholder="Add strategic comments or request changes..."></textarea>
        <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end">
            <button id="closeAction" class="btn">Cancel</button>
            <button id="requestChanges" class="btn warn">Request Changes</button>
            <button id="approveBtn" class="btn primary">Approve</button>
        </div>
    </div>
</div>

<script>
(function(){
    const API = '<?= $appUrl ?>/api/v1';

    const list = document.getElementById('reportsList');
    const modal = document.getElementById('actionModal');
    const preview = document.getElementById('reportPreview');
    const notes = document.getElementById('directorNotes');
    const closeAction = document.getElementById('closeAction');
    const approveBtn = document.getElementById('approveBtn');
    const requestChanges = document.getElementById('requestChanges');

    function authHeaders(){
        const headers = {'Content-Type':'application/json'};
        try{ const t = localStorage.getItem('kf_access_token') || localStorage.getItem('accessToken') || localStorage.getItem('token'); if(t) headers['Authorization']='Bearer '+t; }catch(e){}
        return headers;
    }

    async function fetchList(){
        list.innerHTML = '<div class="muted">Loading…</div>';
        const res = await fetch(API + '/reports/monthly', {headers: authHeaders()});
        if(!res.ok){ list.innerHTML = '<div class="muted">Failed to load reports</div>'; return; }
        const j = await res.json();
        const items = (j.data || j).filter(r=>r.status==='submitted_to_director');
        render(items);
    }

    function render(items){
        if(!items || items.length===0){ list.innerHTML = '<div class="muted">No submitted reports</div>'; return; }
        list.innerHTML = '';
        items.forEach(r=>{
            const d = document.createElement('div'); d.className='card';
            d.innerHTML = `<strong>${r.id}</strong> — <span class="muted">${r.period}</span> — <em>${r.status}</em>
                <div style="margin-top:8px">
                    <button class="btn" data-id="${r.id}" data-action="view">View</button>
                    <button class="btn primary" data-id="${r.id}" data-action="action">Take Action</button>
                </div>`;
            list.appendChild(d);
        });
    }

    list.addEventListener('click', async (e)=>{
        const btn = e.target.closest('button'); if(!btn) return; const id = btn.dataset.id; const action = btn.dataset.action;
        if(action==='view') window.open(API + '/reports/monthly/'+id, '_blank');
        if(action==='action') openAction(id);
    });

    async function openAction(id){
        modal.style.display='flex'; modal.setAttribute('aria-hidden','false'); notes.value='';
        try{
            const res = await fetch(API + '/reports/monthly/'+id, {headers: authHeaders()}); if(!res.ok){ preview.textContent='Failed to load'; return; }
            const j = await res.json(); const r = j.data || j;
            preview.textContent = (r.executive_summary||'') + '\n\n' + JSON.stringify(r.data||{}, null, 2);
            modal.dataset.reportId = r.id;
        }catch(e){ preview.textContent='Network error'; }
    }

    closeAction.addEventListener('click', ()=>{ modal.style.display='none'; modal.setAttribute('aria-hidden','true'); });

    approveBtn.addEventListener('click', async ()=>{
        const id = modal.dataset.reportId; if(!id) return; approveBtn.disabled=true; try{
            const res = await fetch(API + '/reports/monthly/'+id+'/director-action', {method:'POST', headers: authHeaders(), body: JSON.stringify({action:'approve', notes: notes.value||''})});
            const j = await res.json(); approveBtn.disabled=false;
            if(!res.ok) return alert(j.message||'Failed');
            alert('Report approved'); modal.style.display='none'; fetchList();
        }catch(e){ approveBtn.disabled=false; alert('Network error'); }
    });

    requestChanges.addEventListener('click', async ()=>{
        const id = modal.dataset.reportId; if(!id) return; requestChanges.disabled=true; try{
            const res = await fetch(API + '/reports/monthly/'+id+'/director-action', {method:'POST', headers: authHeaders(), body: JSON.stringify({action:'request_changes', notes: notes.value||''})});
            const j = await res.json(); requestChanges.disabled=false;
            if(!res.ok) return alert(j.message||'Failed');
            alert('Requested changes'); modal.style.display='none'; fetchList();
        }catch(e){ requestChanges.disabled=false; alert('Network error'); }
    });

    fetchList();
})();
</script>
</body>
</html>
