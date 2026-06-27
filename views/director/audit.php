<?php $pageTitle = 'Audit Log'; $activeNav = 'audit'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">📋 Audit Log</div>
  <div class="page-subtitle">Full audit trail of all actions performed across the system.</div>
</div>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">System Audit Log</div></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <select id="auditModule" style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);font-family:inherit">
        <option value="">All modules</option>
        <option value="auth">Auth</option>
        <option value="employees">Employees</option>
        <option value="users">Users</option>
        <option value="homes">Homes</option>
        <option value="children">Children</option>
        <option value="payroll">Payroll</option>
        <option value="monthly_reports">Monthly Reports</option>
        <option value="expenses">Expenses</option>
      </select>
      <button class="btn btn-secondary btn-sm" id="refreshAudit">Refresh</button>
    </div>
  </div>
  <div class="table-wrap"><table id="auditTable">
    <thead><tr><th>Action</th><th>Module</th><th>Record</th><th>Description</th><th>User</th><th>Time</th></tr></thead>
    <tbody><tr><td colspan="6"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
  <div class="card-footer" style="display:flex;align-items:center;justify-content:space-between">
    <span id="auditMeta" style="font-size:13px;color:var(--muted)"></span>
    <div style="display:flex;gap:6px">
      <button class="btn btn-secondary btn-sm" id="auditPrev" disabled>← Prev</button>
      <button class="btn btn-secondary btn-sm" id="auditNext">Next →</button>
    </div>
  </div>
</div>

<script>
(function(){
  var API=window.KF_API;
  var page=1,lastPage=1;

  var actionColors={login:'#1E50D5',logout:'#64748B',create:'#059669',update:'#D97706',delete:'#DC2626',approve:'#059669',reject:'#DC2626',terminate:'#DC2626',generate_draft:'#7C3AED',finalize_report:'#059669',manager_review:'#0284C7',manager_submit:'#D97706',director_action:'#1E50D5'};

  async function load(){
    var tbody=document.querySelector('#auditTable tbody');
    tbody.innerHTML='<tr><td colspan="6"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    var mod=document.getElementById('auditModule').value;
    var url=API+'/reports/audit-log?page='+page+'&per_page=25'+(mod?'&module='+mod:'');
    try{
      var res=await fetch(url,{headers:window.kfH()});
      if(!res.ok)throw new Error();
      var j=await res.json();var rows=j.data||[];var meta=j.meta||{};
      lastPage=meta.last_page||1;
      document.getElementById('auditMeta').textContent='Page '+page+' of '+lastPage+' · '+Number(meta.total||0).toLocaleString()+' records';
      document.getElementById('auditPrev').disabled=page<=1;
      document.getElementById('auditNext').disabled=page>=lastPage;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="6" style="padding:32px;text-align:center;color:var(--muted)">No audit records found.</td></tr>';return;}
      tbody.innerHTML=rows.map(function(r){
        var col=actionColors[r.action]||'#64748B';
        return '<tr>'
          +'<td><span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:'+col+'20;color:'+col+'">'+r.action+'</span></td>'
          +'<td style="font-size:12px;color:var(--muted)">'+r.module+'</td>'
          +'<td style="font-size:12px;font-family:monospace">'+(r.record_type?r.record_type+' #'+(r.record_id||''):'—')+'</td>'
          +'<td style="font-size:12px;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">'+(r.description||'—')+'</td>'
          +'<td style="font-size:12px">'+(r.user_name||'System')+'</td>'
          +'<td style="font-size:11px;color:var(--muted);white-space:nowrap">'+(r.created_at?new Date(r.created_at).toLocaleString('en-KE'):'—')+'</td>'
          +'</tr>';
      }).join('');
    }catch(e){tbody.innerHTML='<tr><td colspan="6" style="padding:20px;color:var(--muted)">Failed to load audit log. You may need the auditor role.</td></tr>';}
  }

  document.getElementById('refreshAudit').addEventListener('click',function(){page=1;load();});
  document.getElementById('auditModule').addEventListener('change',function(){page=1;load();});
  document.getElementById('auditPrev').addEventListener('click',function(){if(page>1){page--;load();}});
  document.getElementById('auditNext').addEventListener('click',function(){if(page<lastPage){page++;load();}});

  load();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
