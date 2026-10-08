<?php
require 'config.php';

if (!user()) {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        header('Content-Type: application/json');
        echo json_encode(['login' => true, 'next' => 'index.php']);
        exit;
    }
    flash('Vui lòng đăng nhập để dùng giỏ hàng.');
    header('Location: login.php?next=cart.php');
    exit;
}
$uid = user()['Id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $qty = max(1, min(99, (int)($_POST['qty'] ?? 1)));

    if ($a === 'add') {
        $u = $pdo->prepare('UPDATE CartItems SET Quantity = CASE WHEN Quantity+? > 99 THEN 99 ELSE Quantity+? END WHERE UserId=? AND TankId=?');
        $u->execute([$qty, $qty, $uid, $id]);
        if (!$u->rowCount()) {
            $pdo->prepare('INSERT INTO CartItems(UserId,TankId,Quantity) SELECT ?,Id,? FROM Tanks WHERE Id=?')->execute([$uid, $qty, $id]);
        }
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            $c = $pdo->prepare('SELECT ISNULL(SUM(Quantity),0) FROM CartItems WHERE UserId=?');
            $c->execute([$uid]);
            header('Content-Type: application/json');
            echo json_encode(['n' => (int)$c->fetchColumn()]);
            exit;
        }
        flash('Đã thêm vào giỏ hàng.');
        $back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header('Location: ' . $back);
        exit;
    }
    if ($a === 'update') {
        $pdo->prepare('UPDATE CartItems SET Quantity=? WHERE UserId=? AND TankId=?')->execute([$qty, $uid, $id]);
    } elseif ($a === 'remove') {
        $pdo->prepare('DELETE FROM CartItems WHERE UserId=? AND TankId=?')->execute([$uid, $id]);
    }
    header('Location: cart.php');
    exit;
}

$st = $pdo->prepare('SELECT t.Id,t.Name,t.Price,t.Image,c.Quantity FROM CartItems c JOIN Tanks t ON t.Id=c.TankId WHERE c.UserId=? ORDER BY c.Id');
$st->execute([$uid]);
$items = $st->fetchAll(PDO::FETCH_ASSOC);
$total = 0;

head('Giỏ hàng');
?>
<h1>Giỏ hàng của bạn</h1>
<?php if (!$items): ?>
  <p class="empty">Giỏ hàng đang trống. <a href="index.php">Xem các mô hình xe tăng</a></p>
<?php else: ?>
<table class="cart-table">
  <tr><th></th><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th></th></tr>
  <?php foreach ($items as $i): $sub = $i['Price'] * $i['Quantity']; $total += $sub; ?>
  <tr>
    <td><div class="img thumb"><?= imgTag($i['Image'], $i['Name']) ?></div></td>
    <td><a href="tank.php?id=<?= $i['Id'] ?>"><?= e($i['Name']) ?></a></td>
    <td><?= vnd($i['Price']) ?></td>
    <td>
      <form method="post" class="inline">
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $i['Id'] ?>">
        <input type="number" name="qty" value="<?= $i['Quantity'] ?>" min="1" max="99">
        <button class="btn small">Cập nhật</button>
      </form>
    </td>
    <td><?= vnd($sub) ?></td>
    <td>
      <form method="post" class="inline">
        <input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $i['Id'] ?>">
        <button class="link">Xóa</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<p class="total">Tổng cộng: <b><?= vnd($total) ?></b></p>
<p class="total"><a class="btn" href="checkout.php">Thanh toán</a></p>
<?php endif; ?>
<?php foot();
