<?php
require 'config.php';

$c = $_GET['c'] ?? '';
$q = trim($_GET['q'] ?? '');
$s = $_GET['s'] ?? '';
$order = ['pa' => 'Price ASC', 'pd' => 'Price DESC', 'n' => 'Name ASC'][$s] ?? 'Id ASC';

$w = []; $p = [];
if (isset(COUNTRIES[$c])) { $w[] = 'Country=?'; $p[] = $c; }
if ($q !== '') { $w[] = 'Name LIKE ?'; $p[] = "%$q%"; }
$st = $pdo->prepare('SELECT Id,Name,Country,Price,ShortDesc,Image FROM Tanks'
    . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY $order");
$st->execute($p);
$tanks = $st->fetchAll(PDO::FETCH_ASSOC);

head('Mô hình xe tăng');
$qs = $q !== '' ? '&q=' . urlencode($q) : '';
?>
<nav class="filters">
  <a href="?<?= ltrim($qs, '&') ?>" class="<?= $c === '' ? 'on' : '' ?>">Tất cả</a>
  <?php foreach (COUNTRIES as $k => $v): ?>
    <a href="?c=<?= $k . $qs ?>" class="<?= $c === $k ? 'on' : '' ?>"><?= e($v) ?></a>
  <?php endforeach; ?>
</nav>

<form class="sortbar" method="get">
  <input type="hidden" name="c" value="<?= e($c) ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
  <span><?= count($tanks) ?> sản phẩm</span>
  <label>Sắp xếp
    <select name="s" onchange="this.form.submit()">
      <option value="">Nổi bật</option>
      <option value="n" <?= $s === 'n' ? 'selected' : '' ?>>Tên A–Z</option>
      <option value="pa" <?= $s === 'pa' ? 'selected' : '' ?>>Giá tăng dần</option>
      <option value="pd" <?= $s === 'pd' ? 'selected' : '' ?>>Giá giảm dần</option>
    </select>
  </label>
</form>

<?php if (!$tanks): ?><p class="empty">Không tìm thấy mô hình nào. Thử bỏ bộ lọc hoặc đổi từ khóa.</p><?php endif; ?>
<section class="grid">
<?php foreach ($tanks as $t): ?>
  <article class="card">
    <a href="tank.php?id=<?= $t['Id'] ?>">
      <div class="img"><?= imgTag($t['Image'], $t['Name']) ?></div>
      <h3><?= e($t['Name']) ?></h3>
      <p class="flag"><?= e(COUNTRIES[$t['Country']]) ?></p>
      <p class="desc"><?= e($t['ShortDesc']) ?></p>
    </a>
    <div class="price"><?= vnd($t['Price']) ?></div>
    <form method="post" action="cart.php" class="ajax-add">
      <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $t['Id'] ?>">
      <input type="hidden" name="qty" value="1">
      <button class="btn">Thêm vào giỏ</button>
    </form>
  </article>
<?php endforeach; ?>
</section>
<?php foot();
