<?php
for ($i = 0; $i < count($allHeard); $i++) {
	$listElem = $allHeard[$i];
	echo "<tr>";
	echo "<td>$listElem[0]</td>";
	if (defined("GDPR"))
		echo "<td nowrap>".htmlspecialchars(substr($listElem[1],0,3)."***")."</td>";
	else
		echo "<td nowrap>".htmlspecialchars($listElem[1])."</td>";
	echo "<td>$listElem[2]</td>";
	if (defined("GDPR"))
		echo "<td nowrap>".htmlspecialchars(substr($listElem[3],0,3)."***")."</td>";
	else
		echo "<td nowrap>".htmlspecialchars($listElem[3])."</td>";
	echo "<td>$listElem[4]</td>";
	echo "</tr>\n";
}
?>
