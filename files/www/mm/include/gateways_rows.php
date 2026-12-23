<?php
$gateways = getLinkedGateways($logLines);
foreach ($gateways as $gateway) {
	preg_match('/(\d{1,3}(?:\.\d{1,3}){3}):(\d+)/', $gateway['ipport'], $m);
	$ip = isset($m[1]) ? $m[1] : '';
	$port = isset($m[2]) ? $m[2] : '';
	$addr = $ip !== '' ? $ip . ($port !== '' ? ':' . $port : '') : htmlspecialchars(trim($gateway['ipport']));
	$call = trim($gateway['callsign']);
	echo "<tr>";
	echo "<td>".convertTimezone($gateway['timestamp'])."</td>";
	if (defined("GDPR"))
		echo "<td nowrap>".htmlspecialchars(substr($call,0,3)."***")."</td>";
	else
		echo "<td nowrap>".htmlspecialchars($call)."</td>";
	echo "<td class=\"gw-addr\" data-ip=\"".htmlspecialchars($ip)."\">".htmlspecialchars($addr)."</td>";
	echo "<td class=\"gw-loc\" data-ip=\"".htmlspecialchars($ip)."\">—</td>";
	echo "</tr>";
}
?>
