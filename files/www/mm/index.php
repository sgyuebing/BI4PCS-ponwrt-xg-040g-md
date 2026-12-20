<?php
$time = microtime();
$time = explode(' ', $time);
$time = $time[1] + $time[0];
$start = $time;
// do not touch this includes!!! Never ever!!!
include "config/config.php";
include "include/tools.php";
include "include/functions.php";
include "include/init.php";
include "version.php";

$reflectorRunning = @isProcessRunning("YSFReflector");
$gatewayCount = 0;
if (function_exists("getLinkedGateways") && isset($logLines)) {
	$gw = @getLinkedGateways($logLines);
	if (is_array($gw)) {
		$gatewayCount = count($gw);
	}
}
?>

<!DOCTYPE html>
<html lang="zh-CN">

<head>

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="YSF Reflector Dashboard · BI4PCS">
  <meta name="author" content="DG9VH, KC1AWV">
  <!-- 自动刷新改由脚本控制（输入搜索时自动暂停），不再使用 meta refresh -->
  <meta http-equiv="expires" content="0">
  <meta name="theme-color" content="#080e18">

  <title><?php echo getConfigItem("Info", "Name", $configs); ?> 反射器</title>

  <link rel="stylesheet" href="assets/app.css?v=<?php echo @filemtime(__DIR__ . '/assets/app.css'); ?>">
  <script src="assets/jquery.min.js"></script>
  <script src="assets/jquery.dataTables.min.js"></script>

  <!-- 表格控件中文化 -->
  <script>
  jQuery(function(){
    if (jQuery.fn && jQuery.fn.dataTable) {
      jQuery.extend(true, jQuery.fn.dataTable.defaults, {
        language: {
          "emptyTable": "没有数据",
          "info": "共 _TOTAL_ 条，当前显示第 _START_ 至 _END_ 条",
          "infoEmpty": "没有记录",
          "infoFiltered": "（从 _MAX_ 条中筛选）",
          "lengthMenu": "每页 _MENU_ 条",
          "loadingRecords": "加载中…",
          "processing": "处理中…",
          "search": "搜索：",
          "zeroRecords": "没有匹配的记录",
          "paginate": {"first": "首页", "last": "末页", "next": "下一页", "previous": "上一页"},
          "aria": {"sortAscending": "：升序排列", "sortDescending": "：降序排列"}
        }
      });
    }
  });
  </script>

</head>

<body>

  <!-- 顶栏 -->
  <header class="topbar">
    <div class="topbar-inner">
      <?php if (defined("LOGO") && LOGO !== "") { ?>
      <img class="logo" src="<?php echo LOGO; ?>" alt="BI4PCS">
      <?php } ?>
      <div class="brand-text">
        <h1 class="brand-title">YSF ⇄ BM TG46001 互通</h1>
        <div class="brand-sub">BI4PCS · 山东·潍坊 · DMR TG46001 全国组</div>
      </div>
      <div class="topbar-tools">
        <span class="pill"><i class="dot"></i>YSF Reflector <?php echo $reflectorRunning ? "运行中" : "未运行"; ?></span>
        <span class="pill">已连接网关 <?php echo (int)$gatewayCount; ?></span>
        <div class="clock">
          <div class="lbl">北京时间</div>
          <div class="val" id="clockTime">--:--:--</div>
          <div class="date" id="clockDate">—</div>
        </div>
      </div>
    </div>
  </header>

  <main class="page">
    <?php checkSetup(); ?>

    <div class="layout">
      <!-- 当前发射 -->
      <section class="hero span-12">
        <?php include "include/txinfo.php"; ?>
      </section>

      <!-- 今日收听 -->
      <div class="span-8">
        <?php include "include/allheard.php"; ?>
      </div>

      <!-- 已连接网关 + 系统信息 -->
      <div class="span-4 stack">
        <?php include "include/gateways.php"; ?>
        <?php include "include/sysinfo.php"; ?>
      </div>

      <!-- 磁盘使用 -->
      <div class="span-12">
        <?php include "include/disk.php"; ?>
      </div>

      <!-- 历史收听 -->
      <?php if (defined("SHOWOLDMHEARD")) { ?>
      <div class="span-12">
        <?php include "include/oldheard.php"; ?>
      </div>
      <?php } ?>
    </div>

    <!-- 页脚 -->
    <div class="footer">
      <span class="ver"><?php echo "BI4PCS 反射器 " . VERSION; ?></span>
      <?php
        $time = microtime();
        $time = explode(' ', $time);
        $time = $time[1] + $time[0];
        $total_time = round(($time - $start), 4);
      ?>
      <span>生成于 <?php echo $total_time; ?> 秒</span>
      <span style="margin-left:auto"></span>
      <a class="chip" href="https://hose.brandmeister.network" target="_blank" rel="noopener">BM46001 服务器</a>
      <a class="chip" href="http://42.194.130.14/BI4PCS" target="_blank" rel="noopener">无线电资料</a>
      <a class="chip" href="http://yuebing.iask.in:8073/" target="_blank" rel="noopener">SDR 接收</a>
    </div>
  </main>

  <script>
  // ---------- 顶栏时钟 ----------
  function updateRealTimeClock() {
    var now = new Date();
    var tz = '<?php echo TIMEZONE; ?>';
    var timeStr = now.toLocaleTimeString('zh-CN', {timeZone: tz, hour12: false});
    var dateStr = now.toLocaleDateString('zh-CN', {timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit'});
    var tEl = document.getElementById('clockTime');
    var dEl = document.getElementById('clockDate');
    if (tEl) { tEl.textContent = timeStr; }
    if (dEl) { dEl.textContent = dateStr.replace(/\//g, '-') + '　' + ['周日','周一','周二','周三','周四','周五','周六'][now.getDay()]; }
  }
  updateRealTimeClock();
  setInterval(updateRealTimeClock, 1000);

  // ---------- 定时刷新（用户正在搜索/操作时自动跳过一轮） ----------
  var REFRESH_SECONDS = <?php echo (int)REFRESHAFTER; ?>;
  function userBusy() {
    var a = document.activeElement;
    if (a && /^(INPUT|SELECT|TEXTAREA)$/.test(a.tagName)) { return true; }
    var inputs = document.querySelectorAll('.dataTables_filter input');
    for (var i = 0; i < inputs.length; i++) {
      if (inputs[i].value.trim() !== '') { return true; }
    }
    return false;
  }
  function scheduleRefresh() {
    var wait = Math.max(5, REFRESH_SECONDS || 60) * 1000;
    setTimeout(function () {
      if (userBusy()) {
        // 用户正在筛选，15 秒后再看一次
        setTimeout(scheduleRefresh, 15000);
        return;
      }
      window.location.reload();
    }, wait);
  }
  scheduleRefresh();
  </script>
</body>
</html>
