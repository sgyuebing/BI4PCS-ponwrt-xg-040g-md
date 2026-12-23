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

// 解析起始 / 结束时间戳（原始日志顺序）
$tz = new DateTimeZone(TIMEZONE);
$startDt = null;
$endDt = null;
$startIdx = -1;
for ($i = count($logLines) - 1; $i >= 0; $i--) {
	if (stripos($logLines[$i], "data from") !== false) { $startIdx = $i; break; }
}
if ($startIdx >= 0) {
	try { $startDt = new DateTime(substr($logLines[$startIdx], 3, 19), $tz); } catch (Exception $e) {}
	for ($j = $startIdx + 1; $j < count($logLines); $j++) {
		$l = $logLines[$j];
		if (strpos($l, "end of") !== false || strpos($l, "watchdog has expired") !== false
			|| strpos($l, "ended RF data") !== false || strpos($l, "ended network") !== false) {
			try { $endDt = new DateTime(substr($l, 3, 19), $tz); } catch (Exception $e) {}
			break;
		}
	}
}

if (is_array($listElem) && isset($listElem[1]) && strlen($listElem[1]) !== 0) {
	// 没有结束行 => 仍在发射；有结束行 => 已结束
	$txing = ($endDt === null);
	echo $txing ? "<tr class=\"txing\">" : "<tr class=\"txdone\">";
	echo "<td nowrap>".$listElem[0]."</td>";
	if (defined("SHOWQRZ") && $listElem[1] !== "??????????" && !is_numeric($listElem[1])) {
		echo "<td nowrap><a target=\"_new\" href=\"https://qrz.com/db/$listElem[1]\">".htmlspecialchars($listElem[1])."</a></td>";
	} else {
		if (defined("GDPR"))
			echo "<td nowrap>".htmlspecialchars(substr($listElem[1],0,3)."***")."</td>";
		else
			echo "<td nowrap>".htmlspecialchars($listElem[1])."</td>";
	}
	echo "<td nowrap>".$listElem[2]."</td>";
	if (defined("GDPR"))
		echo "<td nowrap>".htmlspecialchars(substr($listElem[3],0,3)."***")."</td>";
	else
		echo "<td nowrap>".htmlspecialchars($listElem[3])."</td>";

	if ($txing) {
		$now = new DateTime('now', $tz);
		$diff = $startDt ? ($now->getTimestamp() - $startDt->getTimestamp()) : 0;
		echo "<td nowrap>".max(0, $diff)." 秒</td>";
	} else {
		// 已结束：定格本次通话总时长，不再递增
		$dur = (isset($listElem[4]) && is_numeric($listElem[4])) ? $listElem[4] : 0;
		echo "<td nowrap>".$dur." 秒</td>";
	}
	echo "</tr>";
} else {
	echo "<tr><td colspan=\"5\"></td></tr>";
}
?>
