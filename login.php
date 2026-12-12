<?php
require 'includes/auth.php';
if(!empty($_SESSION['uid'])) {
    header('Location: '.home($_SESSION['role']));
    exit;
}
if($_SERVER['REQUEST_METHOD']==='POST') {
    $s=$pdo->prepare('SELECT * FROM users WHERE (username=? OR email=?) LIMIT 1');
    $s->execute([trim($_POST['login']),trim($_POST['login'])]);
    $u=$s->fetch();
    if($u && in_array($u['role'],['student','instructor'],true) && password_verify($_POST['password'],$u['password']) && $u['status']==='active' && $u['role']===($_POST['as']??'')) {
        session_regenerate_id(true);
        $_SESSION=['uid'=>$u['id'],'role'=>$u['role'],'name'=>$u['full_name']];
        log_act($pdo,'Logged in');
        if(!empty($_POST['remember'])) setcookie(session_name(),session_id(),['expires'=>time()+2592000,'path'=>'/taskflow','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
        header('Location: '.home($u['role']));
        exit;
    }
    flash('error', $u && $u['status']!=='active' ? 'Account is deactivated.' : 'Invalid credentials or wrong account type.');
}
$pageTitle='Login';
include 'includes/auth_top.php';
?>
<h2>Welcome back</h2><p class="sub">Log in to see your tasks and deadlines.</p>
<?php if(($_GET['inactive']??'')==='1'): ?><div class="alert alert-warning">Your account is inactive. Ask an administrator to reactivate it.</div><?php endif; ?>
<form method="post" data-loader="Logging you in…">
 <div class="seg two" role="radiogroup" aria-label="Login as">
  <label><input type="radio" name="as" value="student" checked><span><i class="fa fa-user-graduate"></i> Student</span></label>
  <label><input type="radio" name="as" value="instructor"><span><i class="fa fa-chalkboard-user"></i> Instructor</span></label>
 </div>
 <label class="fl" for="login">Email or username</label><input class="form-control mb-3" id="login" name="login" required autofocus>
 <label class="fl" for="pw">Password</label>
 <div class="input-group mb-3"><input class="form-control" type="password" name="password" id="pw" required><button class="btn eye" type="button" aria-label="Show password" onclick="pw.type=pw.type=='password'?'text':'password'"><i class="fa fa-eye"></i></button></div>
 <div class="d-flex justify-content-between mb-4 small"><label><input type="checkbox" name="remember"> Remember me</label><a href="forgot.php">Forgot password?</a></div>
 <button class="btn btn-tf w-100">Log in <i class="fa fa-arrow-right ms-1"></i></button>
</form>
<p class="mt-4 mb-0 text-center small">New here? <a href="register.php">Create an account</a></p>
<p class="mt-2 mb-0 text-center small"><a href="admin/login.php">Administrator sign in</a></p>
<?php include 'includes/auth_bottom.php';
