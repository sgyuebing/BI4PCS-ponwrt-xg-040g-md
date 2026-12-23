<?php
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
include "config/config.php";
include "include/tools.php";
include "include/functions.php";
$logLines = getYSFReflectorLog();
$reverseLogLines = $logLines;
array_multisort($reverseLogLines, SORT_DESC);
$allHeard = getHeardList($reverseLogLines);
include "include/allheard_rows.php";
?>
