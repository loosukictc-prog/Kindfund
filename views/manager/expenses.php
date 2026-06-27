<?php $pageTitle='Expenses'; $activeNav='expenses'; require __DIR__.'/_layout.php'; ?>
<div style="margin-bottom:20px"><div class="page-title">💰 Expenses</div><div class="page-subtitle">Submit and track expense requests.</div></div>
<div class="card" style="margin-bottom:20px">
  <div class="card-header"><div class="card-title">Submit Expense Request</div></div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px">Title *</label><input id="ex-title" type="text" placeholder="e.g. School supplies" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
      <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px">Amount (KES) *</label><input id="ex-amount" type="number" min="1" placeholder="0.00" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
      <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px">Date *</label><input id="ex-date" type="date" value="<?= date('Y-m-d') ?>" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
      <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px">Description</label><input id="ex-desc" type="text" placeholder="Optional details" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
    </div>
    <div id="ex-msg" style="font-size:13px;margin-top:8px"></div>
  </div>
  <div class="card-footer" style="display:flex;justify-content:flex-end"><button class="btn btn-primary btn-sm" id="submitExpense">Submit Request</button></div>
</div>
<div class="card">
  <div class="card-header"><div class="card-title">My Expense Requests</div><div id="expensesSyncStatus" style="display:none;align-items:center;gap:8px;"><span class="spinner" style="width:16px;height:16px;border-width:2px;"></span><span id="expensesSyncMessage"></span></div></div>
  <div class="table-wrap"><table id="expTable">
    <thead><tr><th>Title</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>
<script>
function fetchWithTimeout(url, options = {}, timeout = 8000) {
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => {
      reject(new Error('Request timed out'));
    }, timeout);
    fetch(url, options)
      .then(response => {
        clearTimeout(timer);
        resolve(response);
      })
      .catch(err => {
        clearTimeout(timer);
        reject(err);
      });
  });
}

function loadExpenses(){
  var tbody=document.querySelector('#expTable tbody');
  tbody.innerHTML='<tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
  fetchWithTimeout(window.MG_API+'/expenses?per_page=20', {headers:Object.assign(window.mgH(),{'Cache-Control':'no-cache'})}, 12000)
    .then(r => r.json())
    .then(j => {
      var rows=j.data||[];
      if(!rows.length){tbody.innerHTML='<tr><td colspan="4" style="padding:32px;text-align:center;color:var(--muted)">No expense requests.</td></tr>';return;}
      var sMap={draft:'badge-default',submitted:'badge-warning',approved:'badge-success',rejected:'badge-danger',paid:'badge-purple'};
      tbody.innerHTML=rows.map(r =>
        '<tr><td><strong>'+r.title+'</strong></td>'
        +'<td style="font-weight:700;color:#D97706">KES '+Number(r.amount||0).toLocaleString()+'</td>'
        +'<td style="font-size:12px">'+(r.expense_date?new Date(r.expense_date).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td></tr>'
      ).join('');
    })
    .catch(err => {
      console.error('loadExpenses error:', err);
      tbody.innerHTML='<tr><td colspan="4" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';
    });
}

// Automatic synchronization for expenses
let expenseSyncing = false;
let lastExpenseSync = null;
async function syncExpenses() {
    if (expenseSyncing) return;
    expenseSyncing = true;
    const statusEl = document.getElementById('expensesSyncStatus');
    const msgEl = document.getElementById('expensesSyncMessage');
    if (statusEl) statusEl.style.display = 'flex';
    if (msgEl) msgEl.textContent = 'Syncing expenses...';
    try {
        await loadExpenses();
        lastExpenseSync = new Date();
        if (msgEl) msgEl.textContent = `Last synced at ${lastExpenseSync.toLocaleTimeString()}`;
    } catch (e) {
        console.error('Expense sync error:', e);
        if (msgEl) msgEl.textContent = 'Sync failed, retrying...';
        setTimeout(syncExpenses, 10000);
    } finally {
        expenseSyncing = false;
        setTimeout(() => { if (statusEl) statusEl.style.display = 'none'; }, 15000);
    }
}
// Initial sync and periodic sync every 2 minutes
syncExpenses();
setInterval(syncExpenses, 120000);
document.getElementById('submitExpense').addEventListener('click',async function(){
  var title=document.getElementById('ex-title').value.trim();
  var amount=document.getElementById('ex-amount').value;
  var date=document.getElementById('ex-date').value;
  var desc=document.getElementById('ex-desc').value;
  var msg=document.getElementById('ex-msg');
  if(!title||!amount||!date){msg.style.color='#DC2626';msg.textContent='Title, amount and date are required.';return;}
  var btn=this;btn.disabled=true;btn.textContent='Submitting…';
  try{
    var res=await fetch(window.MG_API+'/expenses',{method:'POST',headers:window.mgH(),body:JSON.stringify({title:title,amount:parseFloat(amount),expense_date:date,description:desc,status:'submitted'})});
    var j=await res.json();
    if(!res.ok)throw new Error(j.message||'Failed');
    msg.style.color='#059669';msg.textContent='Expense submitted successfully.';
    document.getElementById('ex-title').value='';document.getElementById('ex-amount').value='';document.getElementById('ex-desc').value='';
    mgToast('Expense request submitted','success');loadExpenses();
  }catch(e){msg.style.color='#DC2626';msg.textContent=e.message;}
  finally{btn.disabled=false;btn.textContent='Submit Request';}
});
loadExpenses();
</script>
<?php require __DIR__.'/_layout_end.php'; ?>
