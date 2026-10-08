<?php
require 'config.php';
if (!user()) { header('Location: login.php?next=orders.php'); exit; }
$uid = user()['Id']; $id = (int)($_GET['id'] ?? 0);

$cols = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='Orders'")->fetchAll(PDO::FETCH_COLUMN);
$hasQrIssuedAt = in_array('QrIssuedAt', $cols, true);
$ageExpr = $hasQrIssuedAt
    ? "DATEDIFF(SECOND, ISNULL(QrIssuedAt, CreatedAt), SYSDATETIME())"
    : "DATEDIFF(SECOND, CreatedAt, SYSDATETIME())";

$sql = "SELECT *, $ageExpr AS Age FROM Orders WHERE Id=? AND UserId=? AND PaymentMethod='QR'";
$st = $pdo->prepare($sql); $st->execute([$id, $uid]); $o = $st->fetch();
if (!$o) { http_response_code(404); head('Không tìm thấy'); echo '<p class="empty">Không tìm thấy đơn hàng. <a href="orders.php">Xem đơn hàng</a></p>'; foot(); exit; }
if ($o['PaymentStatus'] === 'Paid') { header("Location: orders.php?id=$id"); exit; }

$remain = max(0, 600 - (int)$o['Age']);   // mã QR có hiệu lực 10 phút
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    if ($a === 'confirm' && $remain > 0) {
        $pdo->prepare("UPDATE Orders SET PaymentStatus='Paid', PaidAt=SYSDATETIME() WHERE Id=? AND UserId=? AND PaymentStatus='Pending'")->execute([$id, $uid]);
        header("Location: orders.php?id=$id&ok=1"); exit;
    }
    if ($a === 'renew') {
        if ($hasQrIssuedAt) {
            $pdo->prepare('UPDATE Orders SET QrIssuedAt=SYSDATETIME() WHERE Id=? AND UserId=?')->execute([$id, $uid]);
        }
        header("Location: pay_qr.php?id=$id"); exit;
    }
}
$code = orderCode($id);
head('Thanh toán QR');
?>
<section class="qrbox">
  <h1>Quét mã để thanh toán</h1>
  <div class="qr"><?= fakeQrSvg($code) ?></div>
  <p class="hint">Mã QR minh họa – không quét được.</p>
  <table class="specs">
    <tr><th>Ngân hàng</th><td>TankBank (giả lập)</td></tr>
    <tr><th>Số tài khoản</th><td>0123456789</td></tr>
    <tr><th>Số tiền</th><td><?= vnd($o['Total']) ?></td></tr>
    <tr><th>Nội dung chuyển khoản</th><td><b><?= e($code) ?></b></td></tr>
    <tr><th>Mã hết hạn sau</th><td><b id="cd">--:--</b></td></tr>
  </table>
  <form method="post" class="qract">
    <button class="btn" name="action" value="confirm" id="ok">Tôi đã thanh toán</button>
    <button class="btn alt" name="action" value="renew" id="renew" hidden>Tạo mã mới</button>
    <a class="small-link" href="orders.php?id=<?= $id ?>">Thanh toán sau</a>
  </form>
</section>
<script>
var s=<?= $remain ?>,cd=document.getElementById('cd'),ok=document.getElementById('ok'),rn=document.getElementById('renew');
(function t(){
  if(s<=0){cd.textContent='Hết hạn';ok.disabled=true;rn.hidden=false;return}
  cd.textContent=String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');s--;setTimeout(t,1000);
})();
</script>
<?php foot();
