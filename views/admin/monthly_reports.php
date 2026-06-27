<?php
// Simple server-rendered Monthly Reports management page
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Admin — Monthly Reports</title>
    <link rel="stylesheet" href="/assets/css/app.css" />
    <style>
        .admin-container{max-width:1100px;margin:32px auto;padding:20px;background:#fff;border-radius:8px;box-shadow:0 6px 20px rgba(12,15,20,0.06)}
        .muted{color:#6b7280}
        .btn{display:inline-block;padding:8px 12px;border-radius:6px;border:1px solid #d1d5db;background:#fff;color:#111;cursor:pointer}
        .btn.primary{background:#0ea5a4;color:#fff;border-color:transparent}
        .card{padding:12px;border:1px solid #eef2f7;border-radius:8px;margin-bottom:12px}
    </style>
</head>
<body>
<div class="admin-container">
    <h1>Monthly Reports</h1>
    <p class="muted">Generate, review and finalize month-end monthly reports. This UI interacts with the Monthly Reports API.</p>

    <div class="card">
        <label for="period">Period (YYYY-MM)</label>
        <input id="period" placeholder="2026-06" />
        <button class="btn primary" id="generateBtn">Generate Draft</button>
    </div>

    <div id="reportsList"></div>
</div>

<script>
(function(){
    const API = '<?= $appUrl ?>/api/v1';

    const periodEl = document.getElementById('period');
    const btn = document.getElementById('generateBtn');
    const list = document.getElementById('reportsList');

    function authHeaders(){
        const headers = {'Content-Type':'application/json'};
        try{ const t = localStorage.getItem('token') || localStorage.getItem('accessToken'); if(t) headers['Authorization']='Bearer '+t; }catch(e){}
        return headers;
    }

    btn.addEventListener('click', async ()=>{
        const period = periodEl.value.trim() || new Date().toISOString().slice(0,7);
        btn.disabled = true; btn.textContent = 'Generating…';
        try{
            const res = await fetch(API + '/reports/monthly/generate-draft', {method:'POST', headers:authHeaders(), body: JSON.stringify({period})});
            const j = await res.json();
            btn.disabled = false; btn.textContent = 'Generate Draft';
            if(res.ok) { fetchList(); alert('Draft generated'); } else alert(j.message||'Failed');
        }catch(e){ btn.disabled=false; btn.textContent='Generate Draft'; alert('Network error'); }
    });

    async function fetchList(){
        list.innerHTML = '<div class="muted">Loading…</div>';
        const res = await fetch(API + '/reports/monthly', {headers: authHeaders()});
        if(!res.ok){ list.innerHTML = '<div class="muted">Failed to load</div>'; return; }
        const j = await res.json();
        render(j.data || j);
    }

    function render(items){
        if(!items || items.length===0){ list.innerHTML = '<div class="muted">No reports found</div>'; return; }
        list.innerHTML = '';
        items.forEach(r=>{
            const d = document.createElement('div'); d.className='card';
            d.innerHTML = `<strong>${r.id}</strong> — <span class="muted">${r.period}</span> — <em>${r.status}</em>
                <div style="margin-top:8px">
                    <button class="btn" data-id="${r.id}" data-action="view">View</button>
                    <button class="btn primary" data-id="${r.id}" data-action="finalize">Finalize</button>
                </div>`;
            list.appendChild(d);
        });
    }

    list.addEventListener('click', (e)=>{
        const btn = e.target.closest('button'); if(!btn) return; const id = btn.dataset.id; const action = btn.dataset.action;
        if(action==='view') window.open(API + '/reports/monthly/'+id, '_blank');
        if(action==='finalize') {
            if(!confirm('Finalize report? This will create PDF/Word artifacts.')) return;
            fetch(API + '/reports/monthly/'+id+'/finalize', {method:'POST', headers: authHeaders()}).then(r=>r.json()).then(j=>{ if(j.success) fetchList(); alert(j.message||'Done'); });
        }
    });

    fetchList();
})();
</script>
</body>
</html>
