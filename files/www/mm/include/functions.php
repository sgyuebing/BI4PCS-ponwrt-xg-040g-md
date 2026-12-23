<?php
// OpenWrt / PHP 8.x 兼容版本
// 修改点：去掉对 egrep 的依赖、修正数组越界与 substr(null) 的告警、修正日志扫描循环边界。

function getYSFReflectorVersion() {
	// returns creation-time of YSFReflector as version-number
	$filename = YSFREFLECTORPATH."/YSFReflector";
	$output = array();
	@exec($filename." -v 2>&1", $output);
	$first = isset($output[0]) ? $output[0] : "";
	if (strlen($first) < 29 || !startsWith(substr($first, 21, 8), "20")) {
		return getYSFReflectorFileVersion();
	} else {
		return substr($first, 21, 8)." (compiled ".getYSFReflectorFileVersion().")";
	}
}


function getYSFReflectorFileVersion() {
	// returns creation-time of YSFReflector as version-number
	$filename = YSFREFLECTORPATH."/YSFReflector";
	if (file_exists($filename)) {
		return date("d M Y", filectime($filename));
	}
	return "";
}

function getGitVersion(){
	if (file_exists(".git")) {
		$output = array();
		@exec("git rev-parse --short HEAD 2>/dev/null", $output);
		$rev = isset($output[0]) ? trim($output[0]) : "";
		if ($rev === "") {
			return '诺基亚XG-040G-MD';
		}
		return 'GitID #<a href="https://github.com/dg9vh/YSFReflector-Dashboard/commit/'.$rev.'" target="_blank">'.$rev.'</a>';
	} else {
		return '诺基亚XG-040G-MD';
	}
}

function getYSFReflectorConfig() {
	// loads YSFReflector.ini into array for further use
	$conf = array();
	$inifile = YSFREFLECTORINIPATH."/".YSFREFLECTORINIFILENAME;
	if (is_readable($inifile) && ($configs = fopen($inifile, 'r'))) {
		while (($config = fgets($configs)) !== false) {
			array_push($conf, trim($config, " \t\n\r\0\x0B"));
		}
		fclose($configs);
	}
	return $conf;
}

function getConfigItem($section, $key, $configs) {
	// retrieves the corresponding config-entry within a [section]
	$sectionpos = array_search("[" . $section . "]", $configs);
	if ($sectionpos === false) {
		return null;
	}
	$sectionpos++;
	$len = count($configs);
	while ($sectionpos < $len) {
		if (startsWith($configs[$sectionpos], "[")) {
			return null;
		}
		if (startsWith($configs[$sectionpos], $key."=")) {
			return substr($configs[$sectionpos], strlen($key) + 1);
		}
		$sectionpos++;
	}
	return null;
}

function getYSFReflectorLog() {
	// Open Logfile and copy loglines into LogLines-Array()
	$logLines = array();
	$logfile = YSFREFLECTORLOGPATH."/".YSFREFLECTORLOGPREFIX."-".date("Y-m-d").".log";
	if (is_readable($logfile) && ($log = fopen($logfile, 'r'))) {
		while (($logLine = fgets($log)) !== false) {
			if (startsWith($logLine, "M:")) {
				array_push($logLines, $logLine);
			}
		}
		fclose($log);
	}
	return $logLines;
}


function listdir_by_date($path){
	$list = array();
	if (!is_dir($path) || !($dir = opendir($path))) {
		return $list;
	}
	while (($file = readdir($dir)) !== false) {
		if ($file != '.' and $file != '..' and startsWith($file, YSFREFLECTORLOGPREFIX)) {
			$ctime = filectime($path . "/" . $file) . ',' . $file;
			$list[$ctime] = $file;
		}
	}
	closedir($dir);
	krsort($list);
	return $list;
}


function getOldYSFReflectorLog() {
	$dir = YSFREFLECTORLOGPATH;
	$scannedLogs = 0;
	$oldlogLines = array();
	$maxLogs = defined("SHOWOLDMHEARD") ? (int)SHOWOLDMHEARD : 0;

	$dir_files = listdir_by_date($dir);

	foreach ($dir_files as $file) {
		$filepath = $dir."/".$file;
		if (is_file($filepath) && substr($filepath, -4) == '.log') {
			if (is_readable($filepath) && ($log = fopen($filepath, 'r'))) {
				while (($oldlogLine = fgets($log)) !== false) {
					if (startsWith($oldlogLine, "M:")) {
						array_push($oldlogLines, $oldlogLine);
					}
				}
				fclose($log);

				$scannedLogs++;
				if ($maxLogs > 0 && $scannedLogs > $maxLogs) {
					break;
				}
			}
		}
	}
	return $oldlogLines;
}


function getShortYSFReflectorLog() {
	// 供 txinfo.php 使用：返回最后一条通联行（Received data from ... to ... at ...）
	// 以及它后面的结束行。原实现只取最后一条含 Received 的行，会被
	// "Received end of transmission" 覆盖，导致 Currently TXing 一直是空的。
	$logPath = YSFREFLECTORLOGPATH."/".YSFREFLECTORLOGPREFIX."-".date("Y-m-d").".log";
	$tail = array();

	if (is_readable($logPath) && ($fp = fopen($logPath, 'r'))) {
		$size = filesize($logPath);
		$chunkSize = 65536;
		if ($size > $chunkSize) {
			fseek($fp, -$chunkSize, SEEK_END);
			fgets($fp); // 丢掉可能被截断的首行
		}
		while (($line = fgets($fp)) !== false) {
			$tail[] = rtrim($line, "\r\n");
		}
		fclose($fp);
	}

	$count = count($tail);
	if ($count === 0) {
		return array("");
	}

	$start = -1;
	for ($i = 0; $i < $count; $i++) {
		if (stripos($tail[$i], "data from") !== false) {
			$start = $i;
		}
	}
	if ($start === -1) {
		return array($tail[$count - 1]);
	}
	return array_slice($tail, $start);
}

function getConnectedGateways($logLines) {
	$gateways = Array();
	foreach ($logLines as $logLine) {
		if (strpos($logLine, "YSFReflector") !== false) {
			$gateways = Array();
		}
		if (strpos($logLine, "Adding") !== false) {
			$lineParts = explode(" ", $logLine);
			if (isset($lineParts[4]) && !array_search($lineParts[4], array_column($gateways, 'callsign'))) {
				array_push($gateways, Array('callsign'=>$lineParts[4],'timestamp'=>$lineParts[1]." ".substr($lineParts[2],0,8)));
			}
		}
		if (strpos($logLine, "Removing") !== false) {
			$lineParts = explode(" ", $logLine);
			if (isset($lineParts[4])) {
				$pos = array_search($lineParts[4], array_column($gateways, 'callsign'));
				if ($pos !== false) {
					array_splice($gateways, $pos, 1);
				}
			}
		}
	}
	return $gateways;
}

function getLinkedGateways($logLines) {
	$gateways = Array();
	$count = count($logLines);
	// 定位当前进程会话起点（最后一条 Starting YSFReflector）
	$sessionStart = 0;
	for ($i = $count - 1; $i >= 0; $i--) {
		if (strpos($logLines[$i], "Starting YSFReflector") !== false) {
			$sessionStart = $i + 1;
			break;
		}
	}
	$byPort = Array();
	// 先解析会话内的 Adding / Removing 实时链路
	for ($i = $sessionStart; $i < $count; $i++) {
		$logLine = $logLines[$i];
		if (preg_match('/Adding\s+(\S+)\s+\(([^)]+)\)/', $logLine, $m)) {
			$byPort[trim($m[2])] = Array('callsign' => trim($m[1]), 'timestamp' => substr($logLine, 3, 19), 'ipport' => trim($m[2]));
		} elseif (preg_match('/Removing\s+(\S+)\s+\(([^)]+)\)/', $logLine, $m)) {
			unset($byPort[trim($m[2])]);
		}
	}
	// 回退：最近一个 “Currently linked” 汇总块
	if (empty($byPort)) {
		for ($i = $count - 1; $i >= $sessionStart; $i--) {
			$logLine = $logLines[$i];
			if (strpos($logLine, "Currently linked repeaters/gateways") !== false) {
				for ($j = $i + 1; $j < $count; $j++) {
					$child = $logLines[$j];
					if (!startsWith(substr($child, 27), "   ")) { break; }
					$raw = substr($child, 31);
					if (preg_match('/(\d{1,3}(?:\.\d{1,3}){3}):(\d+)/', $raw, $mm)) {
						$ipport = $mm[1] . ':' . $mm[2];
					} else {
						$ipport = $raw;
					}
					if (!isset($byPort[$ipport])) {
						$byPort[$ipport] = Array('callsign' => trim(substr($child, 31, 10)), 'timestamp' => substr($child, 3, 19), 'ipport' => $ipport);
					}
				}
				break;
			}
		}
	}
	return array_values($byPort);
}

function getHeardList($logLines) {
	$heardList = array();
	$dttxend = "";
	foreach ($logLines as $logLine) {
		if (strpos($logLine, "Data from") === false && strpos($logLine, "Received command") === false
			&& strpos($logLine, "blocked") === false && strpos($logLine, "Reload the Blacklist from File") === false
			&& strpos($logLine, "YSF server status enquiry from") === false) {
			$duration = "发射中";
			$timestamp = substr($logLine, 3, 19);
			if (strlen($timestamp) < 19) {
				continue;
			}
			try {
				$dttimestamp = new DateTime($timestamp);
			} catch (Exception $e) {
				continue;
			}
			if ($dttxend !== "") {
				$duration = $dttimestamp->diff($dttxend)->format("%s");
			}
			$posFrom = strpos($logLine, "from");
			$posTo = strpos($logLine, " to ");
			$posAt = strpos($logLine, " at ");
			// 只有三个锚点都在的行才是通联行；注意不能直接跳过，
			// 否则后面的 "end of ..." 行不会更新 $dttxend，所有记录都会一直是 transmitting
			if ($posFrom !== false && $posTo !== false && $posAt !== false) {
				$callsign = trim((string)substr($logLine, $posFrom + 5, $posTo - $posFrom - 6));
				$target = substr($logLine, $posTo + 4, $posAt - $posTo - 3);
				$gateway = substr($logLine, strrpos($logLine, " at ") + 4);
				if (strpos($gateway, "FICH") !== false) {
					$gateway = substr($gateway, 0, strpos($gateway, "FICH"));
				}
				// Callsign or ID should be less than 11 chars long, otherwise it could be errorneous
				if (strlen($callsign) < 11) {
					array_push($heardList, array(convertTimezone($timestamp), $callsign, $target, $gateway, $duration));
				}
			}
			if (strpos($logLine, "end of") !== false || strpos($logLine, "watchdog has expired") !== false
				|| strpos($logLine, "ended RF data") !== false || strpos($logLine, "ended network") !== false) {
				$txend = substr($logLine, 3, 19);
				try {
					$dttxend = new DateTime($txend);
				} catch (Exception $e) {
					$dttxend = "";
				}
			}
		}
	}
	return $heardList;
}

function getLastHeard($logLines) {
	//returns last heard list from log
	$lastHeard = array();
	$heardCalls = array();
	$heardList = getHeardList($logLines);
	foreach ($heardList as $listElem) {
		// array_search 未命中返回 false，PHP 8 下 false > -1 恒为 true，
		// 原写法会导致一条都不入列表，这里显式判断 false
		if (array_search($listElem[1], $heardCalls) === false) {
			array_push($heardCalls, $listElem[1]);
			array_push($lastHeard, $listElem);
		}
	}
	return $lastHeard;
}

function getSize($filesize, $precision = 2) {
	$units = array('', 'K', 'M', 'G', 'T', 'P', 'E', 'Z', 'Y');
	$idUnit = 0;
	foreach ($units as $idUnit => $unit) {
		if ($filesize > 1024) {
			$filesize /= 1024;
		} else {
			break;
		}
	}
	return round($filesize, $precision).' '.$units[$idUnit].'B';
}
?>
