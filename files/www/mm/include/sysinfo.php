<?php
	$cputemp = NULL;
	$cpufreq = NULL;

	$tmp = array();
	if (is_readable("/sys/class/thermal/thermal_zone0/temp")) {
		@exec("cat /sys/class/thermal/thermal_zone0/temp", $tmp);
		if (isset($tmp[0]) && is_numeric(trim($tmp[0]))) {
			$cputemp = round(trim($tmp[0]) / 1000, 1);
		}
	}

	$tmp = array();
	if (is_readable("/sys/devices/system/cpu/cpu0/cpufreq/scaling_cur_freq")) {
		@exec("cat /sys/devices/system/cpu/cpu0/cpufreq/scaling_cur_freq", $tmp);
		if (isset($tmp[0]) && is_numeric(trim($tmp[0]))) {
			$cpufreq = round(trim($tmp[0]) / 1000);
		}
	}

	if (defined("TEMPERATUREALERT") && $cputemp !== NULL && $cputemp > TEMPERATUREHIGHLEVEL) {
?>
		<script>
			function deleteLayer(id) {
				if (document.getElementById && document.getElementById(id)) {
					var theNode = document.getElementById(id);
					theNode.parentNode.removeChild(theNode);
				}
			}

			function makeLayer(id,L,T,W,H,bgColor,visible,zIndex) {
				if (document.getElementById) {
					if (document.getElementById(id)) {
						return;
					}
					var ST = 'position:absolute; text-align:center;padding-top:20px;'
					+'; left:'+L+'px'
					+'; top:'+T+'px'
					+'; width:'+W+'px'
					+'; height:'+H+'px'
					+'; clip:rect(0,'+W+','+H+',0)'
					+'; visibility:'
					+(null==visible || 1==visible ? 'visible':'hidden')
					+(null==zIndex  ? '' : '; z-index:'+zIndex)
					+(null==bgColor ? '' : '; background-color:'+bgColor);

					var LR = '<DIV id='+id+' style="'+ST+'">CPU 温度过高！<br><input type="button" value="关闭" onclick="deleteLayer(\'LYR1\')"></DIV>';

					if (document.body) {
						if (document.body.insertAdjacentHTML)
							document.body.insertAdjacentHTML("BeforeEnd",LR);
						else if (document.createElement && document.body.appendChild) {
							var newNode = document.createElement('div');
							newNode.setAttribute('id',id);
							newNode.setAttribute('style',ST);
							document.body.appendChild(newNode);
						}
					}
				}
			}
			var x = window.innerWidth/2-100;
			var y = window.innerHeight/2-50;

			makeLayer('LYR1',x,y,200,100,'red',1,1);
		</script>
<?php
	}

	$sysload = 0;
	$loadavg = @shell_exec("cat /proc/loadavg");
	if ($loadavg !== null && trim($loadavg) !== "") {
		$sysload = round(floatval($loadavg) * 100, 1);
	}

	$cpuusage = 0;
	$stat1 = @file('/proc/stat');
	if (is_array($stat1) && isset($stat1[0])) {
		sleep(1);
		$stat2 = @file('/proc/stat');
		if (is_array($stat2) && isset($stat2[0])) {
			$info1 = explode(" ", preg_replace("!cpu +!", "", $stat1[0]));
			$info2 = explode(" ", preg_replace("!cpu +!", "", $stat2[0]));
			$dif = array();
			$dif['user'] = (isset($info2[0]) ? $info2[0] : 0) - (isset($info1[0]) ? $info1[0] : 0);
			$dif['nice'] = (isset($info2[1]) ? $info2[1] : 0) - (isset($info1[1]) ? $info1[1] : 0);
			$dif['sys']  = (isset($info2[2]) ? $info2[2] : 0) - (isset($info1[2]) ? $info1[2] : 0);
			$dif['idle'] = (isset($info2[3]) ? $info2[3] : 0) - (isset($info1[3]) ? $info1[3] : 0);
			$total = array_sum($dif);
			if ($total > 0) {
				$cpuusage = round(($dif['user'] + $dif['sys']) / $total * 100, 1);
			}
		}
	}

	$cpucores = (int)@shell_exec("grep -c processor /proc/cpuinfo");
	if ($cpucores < 1) {
		$cpucores = 1;
	}

	$uptime = "";
	$idletime = "";
	$uptimeRaw = @shell_exec("cat /proc/uptime");
	if ($uptimeRaw !== null && trim($uptimeRaw) !== "") {
		$parts = explode(" ", trim($uptimeRaw));
		$uptime = format_time(isset($parts[0]) ? $parts[0] : 0);
		$idle = isset($parts[1]) ? $parts[1] : 0;
		$idletime = format_time($idle / $cpucores);
	}

	$cpuClass = "bar-ok";
	if ($cpuusage >= 30) {
		$cpuClass = "bar-warn";
	}
	if ($cpuusage >= 60) {
		$cpuClass = "bar-bad";
	}
	$tempClass = "bar-ok";
	if ($cputemp !== NULL) {
		if ($cputemp >= 60) {
			$tempClass = "bar-warn";
		}
		if ($cputemp >= 70) {
			$tempClass = "bar-bad";
		}
	}
?>
<div class="card">
  <div class="card-header">系统信息</div>
  <div class="kpi-grid">
<?php if ($cputemp !== NULL) { ?>
    <div class="kpi">
      <span class="k">CPU 温度</span>
      <span class="v"><?php echo $cputemp; ?><small>°C</small></span>
      <div class="bar <?php echo $tempClass; ?>"><span style="width: <?php echo min(100, (int)round($cputemp)); ?>%;"></span></div>
    </div>
<?php } ?>
<?php if ($cpufreq !== NULL) { ?>
    <div class="kpi">
      <span class="k">CPU 频率</span>
      <span class="v"><?php echo $cpufreq; ?><small>MHz</small></span>
    </div>
<?php } ?>
    <div class="kpi">
      <span class="k">系统负载</span>
      <span class="v"><?php echo $sysload; ?><small>%</small></span>
    </div>
    <div class="kpi">
      <span class="k">CPU 使用率</span>
      <span class="v"><?php echo $cpuusage; ?><small>%</small></span>
<?php if (defined("SHOWPROGRESSBARS")) { ?>
      <div class="bar <?php echo $cpuClass; ?>" role="progressbar" aria-valuenow="<?php echo $cpuusage; ?>" aria-valuemin="0" aria-valuemax="100"><span style="width: <?php echo $cpuusage; ?>%;"></span></div>
<?php } ?>
    </div>
    <div class="kpi">
      <span class="k">运行时长</span>
      <span class="v sm"><?php echo $uptime; ?></span>
    </div>
    <div class="kpi">
      <span class="k">空闲时长</span>
      <span class="v sm"><?php echo $idletime; ?></span>
    </div>
  </div>
</div>
