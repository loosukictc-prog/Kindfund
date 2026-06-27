<?php $pageTitle = 'Logistics'; $activeNav = 'logistics'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">🚚 Logistics</div>
  <div class="page-subtitle">Vehicles, assets, and home maintenance across all locations.</div>
</div>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
  <button class="btn btn-primary btn-sm active-tab" data-tab="vehicles" id="tabVehicles" onclick="switchTab('vehicles')">Vehicles</button>
  <button class="btn btn-secondary btn-sm" data-tab="assets" id="tabAssets" onclick="switchTab('assets')">Assets</button>
</div>

<!-- Vehicles panel -->
<div id="panelVehicles">
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Registered Vehicles</div><div class="card-subtitle">All vehicles across homes</div></div>
      <div style="display:flex;gap:8px">
        <select id="vehicleHome" style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);font-family:inherit">
          <option value="">All Homes</option>
        </select>
        <button class="btn btn-secondary btn-sm" onclick="loadVehicles()">Refresh</button>
      </div>
    </div>
    <div class="table-wrap"><table id="vehiclesTable">
      <thead><tr><th>Registration</th><th>Make/Model</th><th>Value (KES)</th><th>Home</th><th>Notes</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>

<!-- Assets panel -->
<div id="panelAssets" style="display:none">
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Home Assets</div><div class="card-subtitle">Equipment, furniture and other assets</div></div>
      <div style="display:flex;gap:8px">
        <select id="assetHome" style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);font-family:inherit">
          <option value="">All Homes</option>
        </select>
        <button class="btn btn-secondary btn-sm" onclick="loadAssets()">Refresh</button>
      </div>
    </div>
    <div class="table-wrap"><table id="assetsTable">
      <thead><tr><th>Name</th><th>Value (KES)</th><th>Purchased</th><th>Home</th><th>Notes</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>

<script>
(function(){
  var API=window.KF_API;
  var homes=[];

  function fmtK(n){return n==null?'—':'KES '+Number(n).toLocaleString(undefined,{maximumFractionDigits:0});}

  window.switchTab=function(tab){
    ['vehicles','assets'].forEach(function(t){
      document.getElementById('panel'+t.charAt(0).toUpperCase()+t.slice(1)).style.display=t===tab?'':'none';
      var btn=document.getElementById('tab'+t.charAt(0).toUpperCase()+t.slice(1));
      btn.className=t===tab?'btn btn-primary btn-sm':'btn btn-secondary btn-sm';
    });
  };

  async function loadHomes(){
    try{
      var res=await fetch(API+'/homes?per_page=100',{headers:window.kfH()});
      var j=await res.json();homes=j.data||[];
      ['vehicleHome','assetHome'].forEach(function(id){
        var sel=document.getElementById(id);
        homes.forEach(function(h){var o=document.createElement('option');o.value=h.id;o.textContent=h.name;sel.appendChild(o);});
      });
    }catch(e){}
  }

  window.loadVehicles=async function(){
    var homeId=document.getElementById('vehicleHome').value;
    var tbody=document.querySelector('#vehiclesTable tbody');
    tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    var list=homeId?[{id:homeId}]:homes;
    if(!list.length){tbody.innerHTML='<tr><td colspan="5" style="padding:24px;text-align:center;color:var(--muted)">No homes available.</td></tr>';return;}
    var all=[];
    await Promise.all(list.slice(0,20).map(async function(h){
      try{
        var r=await fetch(API+'/homes/'+h.id+'/vehicles',{headers:window.kfH()});
        var j=await r.json();
        (j.data||j||[]).forEach(function(v){v._homeName=homes.find(function(x){return x.id==h.id;})||{name:h.id};all.push(v);});
      }catch(e){}
    }));
    if(!all.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No vehicles recorded.</td></tr>';return;}
    tbody.innerHTML=all.map(function(v){
      return '<tr>'
        +'<td><strong>'+v.registration+'</strong></td>'
        +'<td>'+[(v.make||''),(v.model||'')].filter(Boolean).join(' ')+'</td>'
        +'<td>'+fmtK(v.value)+'</td>'
        +'<td>'+(v._homeName.name||'—')+'</td>'
        +'<td style="color:var(--muted);font-size:12px">'+(v.notes||'—')+'</td>'
        +'</tr>';
    }).join('');
  };

  window.loadAssets=async function(){
    var homeId=document.getElementById('assetHome').value;
    var tbody=document.querySelector('#assetsTable tbody');
    tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    var list=homeId?[{id:homeId}]:homes;
    var all=[];
    await Promise.all(list.slice(0,20).map(async function(h){
      try{
        var r=await fetch(API+'/homes/'+h.id+'/assets',{headers:window.kfH()});
        var j=await r.json();
        (j.data||j||[]).forEach(function(a){a._homeName=homes.find(function(x){return x.id==h.id;})||{name:h.id};all.push(a);});
      }catch(e){}
    }));
    if(!all.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No assets recorded.</td></tr>';return;}
    tbody.innerHTML=all.map(function(a){
      return '<tr>'
        +'<td><strong>'+a.name+'</strong></td>'
        +'<td>'+fmtK(a.value)+'</td>'
        +'<td>'+(a.purchased_at?new Date(a.purchased_at).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td>'+(a._homeName.name||'—')+'</td>'
        +'<td style="color:var(--muted);font-size:12px">'+(a.notes||'—')+'</td>'
        +'</tr>';
    }).join('');
  };

  loadHomes().then(function(){loadVehicles();});
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
