<?php
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
include "config/config.php";
include "include/tools.php";
include "include/functions.php";
$configs = getYSFReflectorConfig();
$logLines = getShortYSFReflectorLog();
$reverseLogLines = $logLines;
array_multisort($reverseLogLines, SORT_DESC);
$lastHeard = getLastHeard($reverseLogLines);
$listElem = isset($lastHeard[0]) ? $lastHeard[0] : null;

if (is_array($listElem) && isset($listElem[1]) && strlen($listElem[1]) !== 0) {
	// 有 duration 说明这次发射已结束，否则仍在发射中
	$txing = !(isset($listElem[4]) && is_numeric($listElem[4]));
	echo $txing ? "<tr class=\"txing\">" : "<tr class=\"txdone\">";
	echo "<td nowrap>".$listElem[0]."</td>";
	if (defined("SHOWQRZ") && $listElem[1] !== "??????????" && !is_numeric($listElem[1])) {
		echo "<td nowrap><a target=\"_new\" href=\"https://qrz.com/db/$listElem[1]\">".str_replace("0","&Oslash;",$listElem[1])."</a></td>";
	} else {
		if (defined("GDPR"))
			echo "<td nowrap>".str_replace("0","&Oslash;",substr($listElem[1],0,3)."***")."</td>";
		else
			echo "<td nowrap>".str_replace("0","&Oslash;",$listElem[1])."</td>";
	}
	echo "<td nowrap>".$listElem[2]."</td>";
	if (defined("GDPR"))
		echo "<td nowrap>".str_replace("0","&Oslash;",substr($listElem[3],0,3)."***")."</td>";
	else
		echo "<td nowrap>".str_replace("0","&Oslash;",$listElem[3])."</td>";

	$diff = 0;
	try {
		$tz = new DateTimeZone(TIMEZONE);
		$d1 = new DateTime($listElem[0], $tz);
		$d2 = new DateTime('now', $tz);
		$diff = $d2->getTimestamp() - $d1->getTimestamp();
	} catch (Exception $e) {
		$diff = 0;
	}
	if (isset($listElem[4]) && is_numeric($listElem[4])) {
		echo "<td nowrap>已结束 ".$listElem[4]." 秒</td>";
	} else {
		echo "<td nowrap>".$diff." 秒</td>";
	}
	echo "</tr>";
} else {
	echo "<tr><td colspan=\"5\"></td></tr>";
}
?>
