<?php
require 'config.php';

if (!user()) { flash('Vui lòng đăng nhập để thanh toán.'); header('Location: login.php?next=checkout.php'); exit; }
$uid = user()['Id'];

$st = $pdo->prepare('SELECT t.Id,t.Name,t.Price,c.Quantity FROM CartItems c JOIN Tanks t ON t.Id=c.TankId WHERE c.UserId=? ORDER BY c.Id');
$st->execute([$uid]);
$items = $st->fetchAll();
if (!$items) { flash('Giỏ hàng đang trống.'); header('Location: cart.php'); exit; }
$total = 0;
foreach ($items as $i) $total += $i['Price'] * $i['Quantity'];

$f = ['fullname' => '', 'phone' => '', 'address' => '', 'method' => 'COD', 'cardname' => '', 'cardnum' => '', 'cardexp' => '', 'cardcvv' => ''];
$errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim((string)($_POST[$k] ?? ''));
    $f['phone'] = str_replace(' ', '', $f['phone']);
    if (mb_strlen($f['fullname']) < 2 || mb_strlen($f['fullname']) > 100) $errs['fullname'] = 'Họ tên cần từ 2 đến 100 ký tự.';
    if (!validPhone($f['phone'])) $errs['phone'] = 'Số điện thoại phải dạng 0xxxxxxxxx hoặc +84xxxxxxxxx.';
    if (mb_strlen($f['address']) < 5 || mb_strlen($f['address']) > 200) $errs['address'] = 'Địa chỉ cần từ 5 đến 200 ký tự.';
    if (!in_array($f['method'], ['COD', 'QR', 'CARD'], true)) $f['method'] = 'COD';
    $brand = null; $last4 = null;
    if ($f['method'] === 'CARD') {
        $brand = cardBrand($f['cardnum']);
        if (mb_strlen($f['cardname']) < 2 || mb_strlen($f['cardname']) > 50) $errs['cardname'] = 'Nhập tên in trên thẻ (2–50 ký tự).';
        if (!luhnValid($f['cardnum'])) $errs['cardnum'] = 'Số thẻ không hợp lệ.';
        if (!validExpiry($f['cardexp'])) $errs['cardexp'] = 'Hạn thẻ sai định dạng MM/YY hoặc đã hết hạn.';
        if (!validCvv($f['cardcvv'], $brand)) $errs['cardcvv'] = 'CVV phải gồm ' . ($brand === 'Amex' ? 4 : 3) . ' chữ số.';
        $last4 = substr(preg_replace('/\D/', '', $f['cardnum']), -4);
    }
    if (!$errs) {
        $paid = $f['method'] === 'CARD';   // thẻ hợp lệ = thanh toán thành công (cổng giả lập)
        try {
            $pdo->beginTransaction();
            // Giá trị NULL ghi thẳng 'NULL' vào câu lệnh (tránh lỗi gán tham số NULL của pdo_sqlsrv)
            $vals = ['UserId' => $uid, 'FullName' => $f['fullname'], 'Phone' => $f['phone'], 'Address' => $f['address'],
                     'PaymentMethod' => $f['method'], 'PaymentStatus' => $paid ? 'Paid' : 'Pending', 'CardBrand' => $brand,
                     'CardLast4' => $last4, 'Total' => $total, 'PaidAt' => $paid ? date('Y-m-d H:i:s') : null];
            $ph = []; $args = [];
            foreach ($vals as $v) { if ($v === null) $ph[] = 'NULL'; else { $ph[] = '?'; $args[] = $v; } }
            $ins = $pdo->prepare('INSERT INTO Orders(' . implode(',', array_keys($vals)) . ') OUTPUT INSERTED.Id VALUES(' . implode(',', $ph) . ')');
            $ins->execute($args);
            $oid = (int)$ins->fetchColumn();
            $ins->closeCursor();
            $pdo->prepare('INSERT INTO OrderItems(OrderId,TankId,TankName,UnitPrice,Quantity) SELECT CAST(? AS INT),t.Id,t.Name,t.Price,c.Quantity FROM CartItems c JOIN Tanks t ON t.Id=c.TankId WHERE c.UserId=?')->execute([$oid, $uid]);
            $pdo->prepare('DELETE FROM CartItems WHERE UserId=?')->execute([$uid]);
            $pdo->commit();
            header('Location: ' . ($f['method'] === 'QR' ? "pay_qr.php?id=$oid" : "orders.php?id=$oid&ok=1")); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $m = $ex->getMessage();
            error_log('checkout: ' . $m);
            $debug = defined('DEBUG') ? DEBUG : true;   // thiếu hằng DEBUG trong config.php thì vẫn hiện lỗi
            $hint = (stripos($m, 'Invalid object name') !== false || stripos($m, 'Invalid column name') !== false)
                ? ' → Bảng Orders/OrderItems chưa có hoặc sai cột: chạy update_v3.sql (và check_db.sql) trong SSMS, đúng database TankShop.' : '';
            $errs['db'] = $debug ? 'Lỗi hệ thống: ' . $m . $hint : 'Không thể tạo đơn hàng, vui lòng thử lại.';
        }
    }
}
$er = fn($k) => isset($errs[$k]) ? '<small class="ferr">' . e($errs[$k]) . '</small>' : '';
head('Thanh toán');
?>
<h1>Thanh toán</h1>
<?php if (isset($errs['db'])): ?><div class="flash err"><?= e($errs['db']) ?></div><?php endif; ?>
<form method="post" class="checkout" novalidate>
  <div>
    <fieldset><legend>Thông tin giao hàng</legend>
      <label>Họ và tên <input name="fullname" value="<?= e($f['fullname']) ?>" autocomplete="name"><?= $er('fullname') ?></label>
      <label>Số điện thoại <input name="phone" value="<?= e($f['phone']) ?>" inputmode="tel" autocomplete="tel"><?= $er('phone') ?></label>
      <label>Địa chỉ nhận hàng <input name="address" value="<?= e($f['address']) ?>" autocomplete="street-address"><?= $er('address') ?></label>
    </fieldset>
    <fieldset><legend>Phương thức thanh toán</legend>
      <label class="radio"><input type="radio" name="method" value="COD" <?= $f['method'] === 'COD' ? 'checked' : '' ?>> Thanh toán khi nhận hàng (COD)</label>
      <label class="radio"><input type="radio" name="method" value="QR" <?= $f['method'] === 'QR' ? 'checked' : '' ?>> Quét mã QR chuyển khoản</label>
      <label class="radio"><input type="radio" name="method" value="CARD" <?= $f['method'] === 'CARD' ? 'checked' : '' ?>> Thẻ Visa / Mastercard</label>
      <div id="cardbox"<?= $f['method'] === 'CARD' ? '' : ' hidden' ?>>
        <label>Số thẻ <input name="cardnum" inputmode="numeric" autocomplete="cc-number" placeholder="4111 1111 1111 1111"><?= $er('cardnum') ?></label>
        <label>Tên in trên thẻ <input name="cardname" value="<?= e($f['cardname']) ?>" autocomplete="cc-name"><?= $er('cardname') ?></label>
        <div class="two">
          <label>Hết hạn (MM/YY) <input name="cardexp" value="<?= e($f['cardexp']) ?>" placeholder="12/30" autocomplete="cc-exp"><?= $er('cardexp') ?></label>
          <label>CVV <input name="cardcvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4"><?= $er('cardcvv') ?></label>
        </div>
        <p class="hint">Đây là cổng thanh toán giả lập: không lưu số thẻ đầy đủ và CVV, chỉ lưu loại thẻ và 4 số cuối.</p>
      </div>
    </fieldset>
  </div>
  <aside class="summary">
    <h2>Đơn hàng</h2>
    <?php foreach ($items as $i): ?><p class="row"><span><?= e($i['Name']) ?> × <?= (int)$i['Quantity'] ?></span><span><?= vnd($i['Price'] * $i['Quantity']) ?></span></p><?php endforeach; ?>
    <p class="row"><span>Phí vận chuyển</span><span>Miễn phí</span></p>
    <p class="row sum"><span>Tổng cộng</span><span><?= vnd($total) ?></span></p>
    <button class="btn">Đặt hàng</button>
    <p><a class="small-link" href="cart.php">← Quay lại giỏ hàng</a></p>
  </aside>
</form>
<script>
document.querySelectorAll('input[name=method]').forEach(function(r){r.addEventListener('change',function(){
  document.getElementById('cardbox').hidden=document.querySelector('input[name=method]:checked').value!=='CARD';});});
</script>
<?php foot();
