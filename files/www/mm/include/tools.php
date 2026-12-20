<?php
// 兼容垫片：原版 checkSetup() 里直接调用 gettext 的 _()，
// OpenWrt 没装 php8-mod-gettext 时会是“未定义函数”致命错误。
if (!function_exists('_')) {
	function _($text) {
		return $text;
	}
}

function format_time($seconds) {
	$seconds = (float)$seconds;
	// 用显式 (int) 转换，避免 PHP 8.1+ 对 intval(float) 的隐式转换告警
	$secs = (int)fmod($seconds, 60);
	$mins = (int)(floor($seconds / 60) % 60);
	$hours = (int)(floor($seconds / 3600) % 24);
	$days = (int)floor($seconds / 86400);
	$uptimeString = "";

	if ($days > 0) {
		$uptimeString .= $days;
		$uptimeString .= "&nbsp;天";
	}
	if ($hours > 0) {
		$uptimeString .= (($days > 0) ? "，" : "") . $hours;
		$uptimeString .= "&nbsp;小时";
	}
	if ($mins > 0) {
		$uptimeString .= (($days > 0 || $hours > 0) ? "，" : "") . $mins;
		$uptimeString .= "&nbsp;分";
	}
	if ($secs > 0) {
		$uptimeString .= (($days > 0 || $hours > 0 || $mins > 0) ? "，" : "") . $secs;
		$uptimeString .= "&nbsp;秒";
	}
	if ($uptimeString === "") {
		$uptimeString = "0&nbsp;秒";
	}
	return $uptimeString;
}

function startsWith($haystack, $needle) {
	$haystack = (string)$haystack;
	$needle = (string)$needle;
	if ($needle === "") {
		return true;
	}
	if (strlen($needle) > strlen($haystack)) {
		return false;
	}
	return substr($haystack, 0, strlen($needle)) === $needle;
}

function searchForKey($field, $needle, $array) {
	foreach ($array as $key => $val) {
		if (isset($val[$field]) && $val[$field] === $needle) {
			return $key;
		}
	}
	return null;
}

function getMHZ($freq) {
	return substr($freq,0,3) . "." . substr($freq,3,3) . "." . substr($freq,6) . " Mhz";
}

function isProcessRunning($processname) {
	$pids = array();
	@exec("pgrep " . escapeshellarg($processname) . " 2>/dev/null", $pids);
	return !empty($pids);
}

function createConfigLines() {
	$out = "";
	foreach ($_GET as $key=>$val) {
		if ($key != "cmd") {
			$out .= "define(\"$key\", \"$val\");"."\n";
		}
	}
	return $out;
}

function checkSetup() {
	$el = error_reporting();
	error_reporting(E_ERROR | E_WARNING | E_PARSE);
	if (defined("DISTRIBUTION")) {
?>
<div class="alert alert-danger" role="alert"><?php echo _("You are using an old config.php. Please configure your Dashboard by calling <a href=\"setup.php\">setup.php</a>!"); ?></div>
<?php
	} else {
		if (file_exists("setup.php") && !defined("DISABLESETUPWARNING")) {
?>
<div class="alert alert-danger" role="alert"><?php echo _("You forgot to remove setup.php in root-directory of your dashboard or you forgot to configure it! Please delete the file or configure your Dashboard by calling <a href=\"setup.php\">setup.php</a>!"); ?></div>
<?php
		}
	}
	error_reporting($el);
}

function convertTimezone($timestamp) {
	try {
		$date = new DateTime($timestamp);
	} catch (Exception $e) {
		return (string)$timestamp;
	}
	$tz = defined("TIMEZONE") ? TIMEZONE : "UTC";
	$date->setTimezone(new DateTimeZone($tz));
	return $date->format('Y-m-d H:i:s');
}
?>
