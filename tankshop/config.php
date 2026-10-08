<?php
if (extension_loaded('zlib') && !ini_get('zlib.output_compression')) ob_start('ob_gzhandler');
session_start();
require __DIR__ . '/validators.php';   // e(), vnd() và các hàm kiểm tra dữ liệu

// ===== Sửa thông tin kết nối SQL Server tại đây =====
const DB_SERVER = 'DESKTOP-AS24VLD\SQLEXPRESS';    
const DB_NAME   = 'TankShop';
const DB_USER   = 'sa';               
const DB_PASS   = '1234567';

$pdo = new PDO('sqlsrv:Server=' . DB_SERVER . ';Database=' . DB_NAME . ';TrustServerCertificate=1',
    DB_USER, DB_USER === null ? null : DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

const COUNTRIES = ['DE' => 'Đức', 'SU' => 'Xô Viết / Nga', 'US' => 'Mỹ'];

// Ảnh lấy từ thư mục images/; nếu thiếu file thì hiện chữ "Chưa có ảnh"
function img($file, $alt = '') {
    if ($file && is_file(__DIR__ . '/images/' . $file))
        return '<img src="images/' . e($file) . '" alt="' . e($alt) . '">';
    return '<span>Chưa có ảnh</span>';
}
function user() { return $_SESSION['user'] ?? null; }
function flash($m) { $_SESSION['flash'] = $m; }

// Cột Image chỉ lưu tên file (vd: tiger1.png), ảnh nằm trong thư mục image/
function imgUrl($name) {
    if (!$name) return null;
    $f = basename(trim($name));
    if (!pathinfo($f, PATHINFO_EXTENSION)) $f .= '.png';
    return is_file(__DIR__ . '/image/' . $f) ? 'image/' . rawurlencode($f) : null;
}
function imgTag($name, $alt, $lazy = true) {
    $u = imgUrl($name);
    if (!$u) return '<span>Chưa có ảnh</span>';
    return '<img src="' . e($u) . '" alt="' . e($alt) . '" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>';
}

function head($title) {
    global $pdo;
    $n = 0;
    if (user()) {
        $st = $pdo->prepare('SELECT ISNULL(SUM(Quantity),0) FROM CartItems WHERE UserId=?');
        $st->execute([user()['Id']]);
        $n = (int)$st->fetchColumn();
    }
    $flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
    ?><!doctype html>
<html lang="vi"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | The Tank Shop EAUT</title>
<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"></head><body>
<header class="top">
  <a class="logo" href="index.php">THE TANK SHOP</a>
  <form class="search" action="index.php" method="get">
    <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm mô hình xe tăng...">
  </form>
  <nav class="acc">
    <?php if (user()): ?>
      <span>Chào, <b><?= e(user()['Username']) ?></b></span>
      <a href="orders.php">Đơn hàng</a>
      <a href="login.php?a=logout">Đăng xuất</a>
    <?php else: ?>
      <a href="login.php">Đăng nhập / Đăng ký</a>
    <?php endif; ?>
    <a class="cart" href="cart.php">Giỏ hàng<span class="badge" id="cartn"<?= $n ? '' : ' hidden' ?>><?= $n ?></span></a>
  </nav>
</header>
<?php if ($flash): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>
<main><?php
}

function foot() { ?></main>
<footer>© The Tank shop EAUT</footer>
<div id="toast" role="status" hidden></div>
<script>
(function(){
  var t=document.getElementById('toast'),tm;
  function toast(m){t.textContent=m;t.hidden=false;clearTimeout(tm);tm=setTimeout(function(){t.hidden=true},2200)}
  // Thêm giỏ hàng không tải lại trang
  document.addEventListener('submit',function(ev){
    var f=ev.target;if(!f.matches||!f.matches('form.ajax-add'))return;
    ev.preventDefault();
    fetch(f.action,{method:'POST',body:new FormData(f),headers:{'X-Requested-With':'fetch'},credentials:'same-origin'})
      .then(function(r){return r.json()})
      .then(function(d){
        if(d.login){location.href='login.php?next='+encodeURIComponent(d.next||'index.php');return}
        var b=document.getElementById('cartn');b.textContent=d.n;b.hidden=false;toast('Đã thêm vào giỏ hàng.');
      }).catch(function(){f.submit()});
  });
  // Xem thêm / Thu gọn lịch sử
  document.addEventListener('click',function(ev){
    var b=ev.target.closest('[data-more]');if(!b)return;
    var m=document.getElementById('more-text'),open=m.hidden;
    m.hidden=!open;b.setAttribute('aria-expanded',open);b.textContent=open?'Thu gọn':'Xem thêm';
  });
})();
</script></body></html><?php }
