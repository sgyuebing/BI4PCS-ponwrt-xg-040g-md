  <div class="card">
  <!-- Standard-Panel-Inhalt -->
  <div class="card-header">当前发射<span id="txdot" class="txdot"></span></div>
  <!-- Tabelle -->
  <div class="table-responsive">
  <table id="currtx" class="table table-condensed table-striped table-hover">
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
<style>
#currtx tbody tr.txing td { background:#fff3cd !important; font-weight:600; color:#7a4b00; }
#currtx tbody tr.txing td:nth-child(2) { color:#d0021b; font-size:1.05em; letter-spacing:.5px; }
#currtx tbody tr.txing td:first-child { box-shadow: inset 4px 0 0 #ff9800; }
#currtx tbody tr.txdone td { color:#999; }
@keyframes txflash { 0% { background-color:#ffb300 !important; } 100% { background-color:#fff3cd !important; } }
#currtx tbody tr.txnew td { animation: txflash 1.2s ease-out 1; }
.txdot { display:none; width:10px; height:10px; border-radius:50%; background:#e53935; margin-left:8px; vertical-align:middle; animation: txpulse 1s infinite; }
@keyframes txpulse { 0% { opacity:1; } 50% { opacity:.2; } 100% { opacity:1; } }
</style>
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
	if (dot) { dot.style.display = active ? "inline-block" : "none"; }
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
