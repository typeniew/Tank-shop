<?php
require 'config.php';

if (($_GET['a'] ?? '') === 'logout') { session_destroy(); header('Location: index.php'); exit; }

$next = $_POST['next'] ?? $_GET['next'] ?? 'index.php';
if (!preg_match('/^[a-z_]+\.php(\?id=\d+)?$/', $next)) $next = 'index.php';
$tab = ($_POST['mode'] ?? $_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
$err = '';
$old = ['username' => trim($_POST['username'] ?? ''), 'email' => trim($_POST['email'] ?? '')];

function loginAs($row) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['Id' => (int)$row['Id'], 'Username' => $row['Username']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($tab === 'register') {
        $un = $old['username']; $em = $old['email']; $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
        if (!validUsername($un)) $err = 'Tên đăng nhập 3–50 ký tự, chỉ gồm chữ, số, dấu chấm hoặc gạch dưới.';
        elseif (!validEmail($em)) $err = 'Email không hợp lệ.';
        elseif (!validPassword($pw)) $err = 'Mật khẩu cần từ 6 đến 72 ký tự.';
        elseif ($pw !== $pw2) $err = 'Hai mật khẩu không giống nhau.';
        else {
            $chk = $pdo->prepare('SELECT 1 FROM Users WHERE Username=? OR Email=?');
            $chk->execute([$un, $em]);
            if ($chk->fetchColumn()) $err = 'Tên đăng nhập hoặc email đã được dùng.';
            else {
                $pdo->prepare('INSERT INTO Users(Username,Email,PasswordHash) VALUES(?,?,?)')->execute([$un, $em, password_hash($pw, PASSWORD_DEFAULT)]);
                loginAs(['Id' => $pdo->lastInsertId(), 'Username' => $un]);
                flash('Đăng ký thành công. Chào mừng bạn!');
                header("Location: $next"); exit;
            }
        }
    } elseif (($_SESSION['lock_until'] ?? 0) > time()) {
        $err = 'Bạn đã nhập sai quá nhiều lần. Thử lại sau ' . ($_SESSION['lock_until'] - time()) . ' giây.';
    } else {
        $st = $pdo->prepare('SELECT * FROM Users WHERE Username=? OR Email=?');
        $st->execute([$old['username'], $old['username']]);
        $row = $st->fetch();
        if ($row && password_verify($_POST['password'] ?? '', $row['PasswordHash'])) {
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            loginAs($row);
            header("Location: $next"); exit;
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $err = 'Sai tên đăng nhập hoặc mật khẩu.';
    }
}

head($tab === 'register' ? 'Tạo tài khoản' : 'Đăng nhập');
$nq = '&next=' . urlencode($next);
?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<section class="auth one">
  <div class="tabs">
    <a href="login.php?tab=login<?= $nq ?>" class="<?= $tab === 'login' ? 'on' : '' ?>">Đăng nhập</a>
    <a href="login.php?tab=register<?= $nq ?>" class="<?= $tab === 'register' ? 'on' : '' ?>">Tạo tài khoản</a>
  </div>
  <?php if ($tab === 'login'): ?>
  <form method="post">
    <h2>Đăng nhập</h2>
    <input type="hidden" name="mode" value="login"><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Tên đăng nhập hoặc email <input name="username" value="<?= e($old['username']) ?>" required></label>
    <label>Mật khẩu <input type="password" name="password" required></label>
    <a class="small-link" href="forgot.php">Quên mật khẩu?</a>
    <button class="btn">Đăng nhập</button>
    <p class="switch">Chưa có tài khoản? <a href="login.php?tab=register<?= $nq ?>">Tạo tài khoản</a></p>
  </form>
  <?php else: ?>
  <form method="post">
    <h2>Tạo tài khoản</h2>
    <input type="hidden" name="mode" value="register"><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Tên đăng nhập <input name="username" value="<?= e($old['username']) ?>" required minlength="3" maxlength="50"></label>
    <label>Email <input type="email" name="email" value="<?= e($old['email']) ?>" required></label>
    <label>Mật khẩu (6–72 ký tự) <input type="password" name="password" required minlength="6" maxlength="72"></label>
    <label>Nhập lại mật khẩu <input type="password" name="password2" required></label>
    <button class="btn">Đăng ký</button>
    <p class="switch">Đã có tài khoản? <a href="login.php?tab=login<?= $nq ?>">Đăng nhập</a></p>
  </form>
  <?php endif; ?>
</section>
<?php foot();
