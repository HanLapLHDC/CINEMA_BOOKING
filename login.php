<?php
require_once __DIR__ . '/includes/bootstrap.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 $st=db()->prepare('SELECT id,full_name,password_hash FROM users WHERE email=?'); $st->execute([$email]); $u=$st->fetch();
 if($u && password_verify($password,$u['password_hash'])){session_regenerate_id(true);$_SESSION['user_id']=(int)$u['id'];$_SESSION['full_name']=$u['full_name'];$next=$_POST['next']??'index.php';if(!is_string($next)||!str_starts_with($next,'/')&&!str_starts_with($next,'index.php')&&!str_starts_with($next,'showtimes.php'))$next='index.php';header('Location: '.$next);exit;} else $error='Email hoặc mật khẩu không chính xác.';
}
page_header('Đăng nhập'); ?>
<section class="auth-wrap"><div class="auth-decoration"><span class="eyebrow">WELCOME BACK</span><h1>Ánh đèn đã bật.<br><em>Chỗ ngồi đang chờ.</em></h1><p>Đăng nhập để tiếp tục hành trình điện ảnh của bạn.</p></div><form class="glass-panel auth-form" method="post"><h2>Đăng nhập</h2><p class="muted">Chào mừng bạn quay trở lại Aurora.</p><?php if($error): ?><div class="alert alert-error"><?=e($error)?></div><?php endif; ?><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="next" value="<?=e($_GET['next']??'index.php')?>"><label>Email</label><input name="email" type="email" required placeholder="you@example.com"><label>Mật khẩu</label><input name="password" type="password" required placeholder="Mật khẩu"><button class="button button-primary full-width">Đăng nhập →</button><p class="form-foot">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p></form></section>
<?php page_footer(); ?>
