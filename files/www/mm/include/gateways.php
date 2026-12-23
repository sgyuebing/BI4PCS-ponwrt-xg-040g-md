  <div class="card">
  <div class="card-header">已连接网关</div>
  <div class="table-responsive">
  <table id="gateways" class="table table-condensed">
  	<thead>
    <tr>
      <th>上线时间（北京时间）</th>
      <th>呼号</th>
      <th>地址</th>
      <th>归属地</th>
    </tr>
    </thead>
    <tbody id="gateways-body">
<?php include "include/gateways_rows.php"; ?>
  </tbody>
  </table>
  </div>
  <script>
  var gwGeoCache = {};
  function gwIsPrivate(ip) {
    return /^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/.test(ip);
  }
  function gwFillLoc(tr) {
    var loc = tr.querySelector('.gw-loc');
    if (!loc) return;
    var ip = loc.getAttribute('data-ip') || '';
    if (!ip) { loc.textContent = '—'; return; }
    if (gwIsPrivate(ip)) { loc.textContent = '本地/内网'; return; }
    if (gwGeoCache[ip]) { loc.textContent = gwGeoCache[ip]; return; }
    fetch('http://ip-api.com/json/' + ip + '?lang=zh-CN&fields=status,country,regionName,city')
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (d.status !== 'success') { gwGeoCache[ip] = '未知'; loc.textContent = '未知'; return; }
        var s = [d.country, d.regionName, d.city].filter(Boolean).join(' ');
        gwGeoCache[ip] = s; loc.textContent = s;
      })
      .catch(function(){ loc.textContent = '—'; });
  }
  var gwSig = "";
  function initGateways() {
    $('#gateways').dataTable({ "aaSorting": [[1,'asc']] });
  }
  function refillGwLoc() {
    var rows = document.querySelectorAll('#gateways-body tr');
    Array.prototype.forEach.call(rows, gwFillLoc);
  }
    function renderGateways(html) {
    var $old = $('#gateways');
    var $resp = $old.closest('.table-responsive');
    var thead = $old.find('thead').html();
    $resp.empty().append(
      '<table id="gateways" class="table table-condensed"><thead>' + thead + '</thead><tbody id="gateways-body">' + html + '</tbody></table>'
    );
    initGateways();
    refillGwLoc();
  }
  function pollGateways() {
    var x = new XMLHttpRequest();
    x.onreadystatechange = function(){
      if (x.readyState == 4 && x.status == 200) {
        var sig = x.responseText.replace(/<[^>]+>/g, '').replace(/\s+/g, '');
        if (sig === gwSig) { return; }
        gwSig = sig;
        renderGateways(x.responseText);
      }
    };
    x.open("GET", "gateways.php?ts=" + (new Date()).getTime(), true);
    x.send();
  }
  $(document).ready(function(){
    initGateways();
    refillGwLoc();
    gwSig = $('#gateways-body').text().replace(/\s+/g, '');
  });
  setInterval(pollGateways, 10000);
  </script>
</div>
