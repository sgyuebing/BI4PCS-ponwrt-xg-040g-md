<?php
if (!function_exists('getGitVersion')) {
	function getGitVersion() {
		return '诺基亚XG-040G-MD';
	}
}
define("VERSION", "2026.12.20-1 (".getGitVersion().")");
?>
