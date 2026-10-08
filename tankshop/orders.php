<?php
require 'config.php';
if (!user()) { flash('Vui lòng đăng nhập để xem đơn hàng.'); header('Location: login.php?next=orders.php'); exit; }
$uid = user()['Id']; $id = (int)($_GET['id'] ?? 0);
const PAYM = ['COD' => 'Thanh toán khi nhận hàng', 'QR' => 'Mã QR', 'CARD' => 'Thẻ'];
const PAYS = ['Pending' => 'Chờ thanh toán', 'Paid' => 'Đã thanh toán', 'Failed' => 'Thất bại'];
function dt($d) { return is_object($d) ? $d->format('d/m/Y H:i') : date('d/m/Y H:i', strtotime((string)$d)); }

if ($id) {
    $st = $pdo->prepare('SELECT * FROM Orders WHERE Id=? AND UserId=?'); $st->execute([$id, $uid]); $o = $st->fetch();
    if (!$o) { http_response_code(404); head('Không tìm thấy'); echo '<p class="empty">Không tìm thấy đơn hàng. <a href="orders.php">Xem đơn hàng của tôi</a></p>'; foot(); exit; }
    $it = $pdo->prepare('SELECT TankId,TankName,UnitPrice,Quantity FROM OrderItems WHERE OrderId=?'); $it->execute([$id]); $items = $it->fetchAll();
    head('Đơn hàng ' . orderCode($id));
    ?>
    <?php if (isset($_GET['ok'])): ?><div class="flash">Đặt hàng thành công!</div><?php endif; ?>
    <h1>Đơn hàng <?= e(orderCode($id)) ?></h1>
    <table class="specs">
      <tr><th>Ngày đặt</th><td><?= e(dt($o['CreatedAt'])) ?></td></tr>
      <tr><th>Người nhận</th><td><?= e($o['FullName']) ?> – <?= e($o['Phone']) ?></td></tr>
      <tr><th>Địa chỉ</th><td><?= e($o['Address']) ?></td></tr>
      <tr><th>Phương thức</th><td><?= e(PAYM[$o['PaymentMethod']]) ?><?= $o['CardLast4'] ? ' – ' . e($o['CardBrand']) . ' •••• ' . e($o['CardLast4']) : '' ?></td></tr>
      <tr><th>Trạng thái</th><td><b><?= e(PAYS[$o['PaymentStatus']]) ?></b></td></tr>
    </table>
    <table class="cart-table">
      <tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr>
      <?php foreach ($items as $i): ?><tr><td><a href="tank.php?id=<?= (int)$i['TankId'] ?>"><?= e($i['TankName']) ?></a></td><td><?= vnd($i['UnitPrice']) ?></td><td><?= (int)$i['Quantity'] ?></td><td><?= vnd($i['UnitPrice'] * $i['Quantity']) ?></td></tr><?php endforeach; ?>
    </table>
    <p class="total">Tổng cộng: <b><?= vnd($o['Total']) ?></b></p>
    <?php if ($o['PaymentMethod'] === 'QR' && $o['PaymentStatus'] === 'Pending'): ?><p class="total"><a class="btn" href="pay_qr.php?id=<?= $id ?>">Thanh toán bằng QR</a></p><?php endif; ?>
    <p><a class="small-link" href="orders.php">← Tất cả đơn hàng</a></p>
    <?php foot(); exit;
}
$st = $pdo->prepare('SELECT Id,CreatedAt,PaymentMethod,PaymentStatus,Total FROM Orders WHERE UserId=? ORDER BY Id DESC'); $st->execute([$uid]); $rows = $st->fetchAll();
head('Đơn hàng của tôi');
?>
<h1>Đơn hàng của tôi</h1>
<?php if (!$rows): ?><p class="empty">Bạn chưa có đơn hàng. <a href="index.php">Xem các mô hình xe tăng</a></p>
<?php else: ?><table class="cart-table"><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Phương thức</th><th>Trạng thái</th><th>Tổng tiền</th></tr>
<?php foreach ($rows as $r): ?><tr><td><a href="orders.php?id=<?= (int)$r['Id'] ?>"><b><?= e(orderCode($r['Id'])) ?></b></a></td><td><?= e(dt($r['CreatedAt'])) ?></td><td><?= e(PAYM[$r['PaymentMethod']]) ?></td><td><?= e(PAYS[$r['PaymentStatus']]) ?></td><td><?= vnd($r['Total']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
<?php foot();
