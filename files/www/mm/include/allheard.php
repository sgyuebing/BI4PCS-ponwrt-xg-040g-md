  <div class="card">
  <div class="card-header">今日收听列表</div>
  <div class="table-responsive">
  <table id="allHeard" class="table table-condensed">
  <thead>
    <tr>
      <th>时间（北京时间）</th>
      <th>呼号</th>
      <th>目标</th>
      <th>网关</th>
      <th>时长(秒)</th>
    </tr>
  </thead>
  <tbody id="allHeard-body">
<?php include "include/allheard_rows.php"; ?>
  </tbody>
  </table>
  </div>
  <script>
  var allHeardSig = "";
  function initAllHeard() {
    $('#allHeard').dataTable({ "aaSorting": [[0,'desc']] });
  }
    function renderAllHeard(html) {
    var $old = $('#allHeard');
    var $resp = $old.closest('.table-responsive');
    var thead = $old.find('thead').html();
    $resp.empty().append(
      '<table id="allHeard" class="table table-condensed"><thead>' + thead + '</thead><tbody id="allHeard-body">' + html + '</tbody></table>'
    );
    initAllHeard();
  }
  function pollAllHeard() {
    var x = new XMLHttpRequest();
    x.onreadystatechange = function(){
      if (x.readyState == 4 && x.status == 200) {
        var sig = x.responseText.replace(/<[^>]+>/g, '').replace(/\s+/g, '');
        if (sig === allHeardSig) { return; }
        allHeardSig = sig;
        renderAllHeard(x.responseText);
      }
    };
    x.open("GET", "allheard.php?ts=" + (new Date()).getTime(), true);
    x.send();
  }
  $(document).ready(function(){
    initAllHeard();
    allHeardSig = $('#allHeard-body').text().replace(/\s+/g, '');
  });
  setInterval(pollAllHeard, 5000);
  </script>
</div>
