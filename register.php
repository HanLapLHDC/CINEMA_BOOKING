<?php
require_once __DIR__ . '/includes/bootstrap.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) $error = 'Vui lòng nhập tên, email hợp lệ và mật khẩu ít nhất 8 ký tự.';
    else {
        try {
            $st = db()->prepare('INSERT INTO users(full_name,email,password_hash) VALUES(?,?,?)');
            $st->execute([$name,$email,password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true); $_SESSION['user_id']=(int)db()->lastInsertId(); $_SESSION['full_name']=$name;
            header('Location: index.php'); exit;
        } catch (PDOException $ex) { $error = $ex->getCode() === '23000' ? 'Email này đã được đăng ký.' : 'Không thể tạo tài khoản. Vui lòng thử lại.'; }
    }
}
page_header('Đăng ký'); ?>
<section class="auth-wrap"><div class="auth-decoration"><span class="eyebrow">JOIN THE EXPERIENCE</span><h1>Điện ảnh<br><em>bắt đầu từ đây.</em></h1><p>Tạo tài khoản để chọn ghế, đặt vé và quản lý những buổi xem phim của bạn.</p></div><form class="glass-panel auth-form" method="post"><h2>Tạo tài khoản</h2><p class="muted">Chỉ mất một phút để bắt đầu.</p><?php if($error): ?><div class="alert alert-error"><?=e($error)?></div><?php endif; ?><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Họ và tên</label><input name="full_name" required maxlength="100" placeholder="Nguyễn Văn A"><label>Email</label><input name="email" type="email" required placeholder="you@example.com"><label>Mật khẩu</label><input name="password" type="password" minlength="8" required placeholder="Ít nhất 8 ký tự"><button class="button button-primary full-width">Đăng ký ngay →</button><p class="form-foot">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p></form></section>
<?php page_footer(); ?>
