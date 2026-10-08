<?php
require 'config.php';
// Chưa có máy chủ email: true = hiện liên kết đặt lại ngay trên màn hình (chế độ demo). Khi gửi email thật, đặt false.
const DEMO_SHOW_LINK = true;

$err = ''; $sent = false; $link = '';
$token = (string)($_GET['token'] ?? '');
$reset = null;

if ($token !== '') {
    $st = $pdo->prepare('SELECT Id,UserId FROM PasswordResets WHERE TokenHash=? AND UsedAt IS NULL AND ExpiresAt>SYSDATETIME()');
    $st->execute([hash('sha256', $token)]);
    $reset = $st->fetch();
    if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
        if (!validPassword($pw)) $err = 'Mật khẩu cần từ 6 đến 72 ký tự.';
        elseif ($pw !== $pw2) $err = 'Hai mật khẩu không giống nhau.';
        else {
            $pdo->prepare('UPDATE Users SET PasswordHash=? WHERE Id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $reset['UserId']]);
            $pdo->prepare('UPDATE PasswordResets SET UsedAt=SYSDATETIME() WHERE Id=?')->execute([$reset['Id']]);
            flash('Đã đổi mật khẩu. Hãy đăng nhập bằng mật khẩu mới.');
            header('Location: login.php'); exit;
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $em = trim($_POST['email'] ?? '');
    if (!validEmail($em)) $err = 'Email không hợp lệ.';
    else {
        $st = $pdo->prepare('SELECT Id FROM Users WHERE Email=?');
        $st->execute([$em]);
        if ($uid = $st->fetchColumn()) {
            $tok = bin2hex(random_bytes(32));
            $pdo->prepare('INSERT INTO PasswordResets(UserId,TokenHash,ExpiresAt) VALUES(?,?,DATEADD(MINUTE,30,SYSDATETIME()))')->execute([$uid, hash('sha256', $tok)]);
            $link = 'forgot.php?token=' . $tok;
        }
        $sent = true;   // thông báo giống nhau dù email có tồn tại hay không
    }
}

head('Quên mật khẩu');
?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<section class="auth one">
<?php if ($token !== ''): ?>
  <?php if (!$reset): ?>
    <form><h2>Liên kết không hợp lệ</h2><p>Liên kết không hợp lệ hoặc đã hết hạn (hiệu lực 30 phút, dùng một lần).</p><a class="btn" href="forgot.php">Yêu cầu liên kết mới</a></form>
  <?php else: ?>
    <form method="post">
      <h2>Đặt mật khẩu mới</h2>
      <label>Mật khẩu mới (6–72 ký tự) <input type="password" name="password" required minlength="6" maxlength="72"></label>
      <label>Nhập lại mật khẩu <input type="password" name="password2" required></label>
      <button class="btn">Đổi mật khẩu</button>
    </form>
  <?php endif; ?>
<?php elseif ($sent): ?>
  <form>
    <h2>Kiểm tra email của bạn</h2>
    <p>Nếu email có tài khoản, liên kết đặt lại mật khẩu (hiệu lực 30 phút) đã được tạo.</p>
    <?php if (DEMO_SHOW_LINK && $link): ?><p class="demo">Chế độ demo (chưa có máy chủ email): <a href="<?= e($link) ?>">bấm vào đây để đặt lại mật khẩu</a></p><?php endif; ?>
    <a class="small-link" href="login.php">← Quay lại đăng nhập</a>
  </form>
<?php else: ?>
  <form method="post">
    <h2>Quên mật khẩu</h2>
    <p>Nhập email đã đăng ký, chúng tôi sẽ tạo liên kết đặt lại mật khẩu.</p>
    <label>Email <input type="email" name="email" required></label>
    <button class="btn">Gửi liên kết</button>
    <a class="small-link" href="login.php">← Quay lại đăng nhập</a>
  </form>
<?php endif; ?>
</section>
<?php foot();
