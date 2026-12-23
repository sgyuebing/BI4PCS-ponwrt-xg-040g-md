  <div class="card">
	  <div class="card-header">磁盘使用</div>
	  <div class="table-responsive">
			<table id="diskuse" class="table table-condensed table-striped table-hover">

					<thead>
						<tr>

							<th class="w10p filesystem">文件系统</th>
							<th class="w20p">挂载点</th>
							<th>使用率</th>
							<th class="w15p">可用</th>
							<th class="w15p">已用</th>
							<th class="w15p">总量</th>
						</tr>
					</thead>
					<tbody>

<?php
// OpenWrt / BusyBox 兼容：
// 原版是 "df -T | awk ..."，BusyBox 的 df 没有 -T，grep 也没有 -b，结果整块只会显示 N.A。
// 这里改成 df -kP 固定输出格式，自己切字段；文件系统类型从 /proc/mounts 反查。

$df = array();
@exec('/bin/df -kP 2>/dev/null | tail -n +2', $df);
if (count($df) === 0) {
	// 个别 busybox 没启 -P，退回普通输出（首行同样是表头）
	$df = array();
	@exec('/bin/df -k 2>/dev/null | tail -n +2', $df);
}

$fstypes = array();
if (is_readable('/proc/mounts')) {
	foreach (file('/proc/mounts') as $mline) {
		$mp = preg_split('/\s+/', trim($mline));
		if (count($mp) >= 3) {
			$fstypes[$mp[1]] = $mp[2];
		}
	}
}

$rows = 0;
foreach ($df as $mounted) {
	$p = preg_split('/\s+/', trim($mounted));
	if (count($p) < 6) {
		continue;
	}
	list($filesystem, $total, $used, $free, $percent, $mount) = $p;

	$type = isset($fstypes[$mount]) ? $fstypes[$mount] : "";
	// 跳过内存文件系统；overlay / rootfs / 外挂盘照常显示
	if ($filesystem === "tmpfs" || $filesystem === "devtmpfs"
		|| $type === "tmpfs" || $type === "devtmpfs") {
		continue;
	}
	// overlayfs:/overlay 是 /dev/ubi0_6 /overlay 的叠加视图，去重
	if (strpos($filesystem, "overlayfs:") === 0) {
		continue;
	}
	if (!is_numeric($total) || (int)$total <= 0) {
		continue;
	}

	$pct = (int)trim($percent, '%');
	$barClass = "bar-ok";
	if ($pct >= 60) {
		$barClass = "bar-warn";
	}
	if ($pct >= 85) {
		$barClass = "bar-bad";
	}
	$rows++;
?>

						<tr>
							<td><?php echo htmlspecialchars($filesystem); ?></td>
							<td><?php echo htmlspecialchars($mount); ?></td>
							<td class="cell-bar"><div class="bar <?php echo $barClass; ?>" role="progressbar" aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100"><span style="width: <?php echo $pct; ?>%;"></span></div><span class="pct"><?php echo $pct; ?>%</span></td>
							<td><?php echo getSize($free * 1024); ?></td>
							<td><?php echo getSize($used * 1024); ?></td>
							<td><?php echo getSize($total * 1024); ?></td>
						</tr>

<?php
}

if ($rows === 0) {
?>
						<tr>
							<td>无数据</td>
							<td>无数据</td>
							<td>无数据</td>
							<td>无数据</td>
							<td>无数据</td>
							<td>无数据</td>
						</tr>
<?php
}
?>

					</tbody>
			</table>
	  </div>
  </div>
