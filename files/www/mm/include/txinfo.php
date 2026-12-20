  <div class="card" id="txcard">
  <!-- Standard-Panel-Inhalt -->
  <div class="card-header">当前发射<span id="txdot" class="txdot"></span><span id="txpill" class="pill"><i class="dot"></i><span id="txstate">空闲</span></span></div>
  <!-- Tabelle -->
  <div class="table-responsive">
  <table id="currtx" class="table table-condensed">
   <thead>
    <tr>
      <th>时间（北京时间）</th>
      <th>呼号</th>
      <th>目标</th>
      <th>网关</th>
      <th>发射时长</th>
    </tr>
   </thead>
   <tbody id="txline">
   </tbody>
  </table>
  </div>
</div>
<script>
var lastTxCall = "";

function applyTx(html) {
	var el = document.getElementById("txline");
	if (!el) { return; }
	var prevCall = lastTxCall;
	el.innerHTML = html;
	var tr = el.querySelector("tr");
	var tds = tr ? tr.getElementsByTagName("td") : [];
	var call = (tds.length > 2) ? tds[1].textContent.replace(/\s+/g, "") : "";
	var active = tr && tr.className.indexOf("txing") > -1;
	var dot = document.getElementById("txdot");
	var pill = document.getElementById("txpill");
	var state = document.getElementById("txstate");
	var card = document.getElementById("txcard");
	if (dot) { dot.style.display = active ? "inline-block" : "none"; }
	if (pill) { pill.className = active ? "pill is-tx" : "pill"; }
	if (state) { state.textContent = active ? "发射中" : "空闲"; }
	if (card) { card.className = active ? "card is-tx" : "card"; }
	if (call !== "" && call !== prevCall) {
		tr.className = tr.className + " txnew";
	}
	lastTxCall = call;
}

function pollTx() {
	var xmlhttp = new XMLHttpRequest();
	xmlhttp.onreadystatechange = function() {
		if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
			applyTx(xmlhttp.responseText);
		}
	};
	xmlhttp.open("GET", "txinfo.php?ts=" + (new Date()).getTime(), true);
	xmlhttp.send();
}

function refreshInQSOAndLastHeardList() {
	pollTx();
}

pollTx();
window.setInterval(pollTx, 1000);
</script>
