<?php
require 'config.php';

$st = $pdo->prepare('SELECT * FROM Tanks WHERE Id=?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$t = $st->fetch(PDO::FETCH_ASSOC);

if (!$t) {
    http_response_code(404);
    head('Không tìm thấy');
    echo '<p class="empty">Mô hình này không tồn tại. <a href="index.php">Quay lại cửa hàng</a></p>';
    foot(); exit;
}
head($t['Name']);
$specs = [
    'Quốc gia' => COUNTRIES[$t['Country']],
    'Loại xe' => $t['TankType'],
    'Năm đưa vào sử dụng' => $t['YearIntroduced'],
    'Trọng lượng' => $t['WeightTons'] . ' tấn',
    'Vũ khí chính (nòng súng)' => $t['Gun'],
    'Kíp lái' => $t['Crew'],
    'Động cơ' => $t['EngineHp'] . ' mã lực',
    'Tốc độ tối đa' => $t['SpeedKmh'] . ' km/h',
    'Tầm hoạt động' => $t['RangeKm'] . ' km',
];
?>
<p class="crumb"><a href="index.php">Cửa hàng</a> / <a href="index.php?c=<?= e($t['Country']) ?>"><?= e(COUNTRIES[$t['Country']]) ?></a> / <?= e($t['Name']) ?></p>
<section class="detail">
  <div class="img big"><?= imgTag($t['Image'], $t['Name'], false) ?></div>
  <div>
    <h1><?= e($t['Name']) ?></h1>
    <p class="flag"><?= e(COUNTRIES[$t['Country']]) ?> · Mô hình tỉ lệ <?= e($t['ModelScale']) ?></p>
    <p class="price big"><?= vnd($t['Price']) ?></p>
    <p><?= e($t['ShortDesc']) ?></p>
    <form method="post" action="cart.php" class="buy ajax-add">
      <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $t['Id'] ?>">
      <label>Số lượng <input type="number" name="qty" value="1" min="1" max="99"></label>
      <button class="btn">Thêm vào giỏ</button>
    </form>
    <?php if (!user()): ?><p class="hint">Bạn cần <a href="login.php?next=tank.php?id=<?= $t['Id'] ?>">đăng nhập</a> để thêm vào giỏ.</p><?php endif; ?>
  </div>
</section>

<section class="info">
  <h2>Thông số thực tế ngoài đời</h2>
  <table class="specs">
    <?php foreach ($specs as $k => $v): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?>
  </table>

  <h2>Lịch sử</h2>
  <?php $paras = preg_split('/\R\s*\R/', trim((string)$t['History'])); $first = array_shift($paras); ?>
  <div class="history">
    <p><?= e($first) ?></p>
    <?php if ($paras): ?><div id="more-text" hidden><?php foreach ($paras as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></div><?php endif; ?>
  </div>
  <?php if ($paras): ?><button type="button" class="link" data-more aria-expanded="false" aria-controls="more-text">Xem thêm</button><?php endif; ?>
</section>
<?php foot();
