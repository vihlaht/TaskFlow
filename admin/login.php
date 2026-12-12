<?php
require '../includes/auth.php';
if(!empty($_SESSION['uid'])) {
    header('Location: '.home($_SESSION['role']));
    exit;
}
if($_SERVER['REQUEST_METHOD']==='POST') {
    $login=trim($_POST['login']??'');
    $s=$pdo->prepare('SELECT * FROM users WHERE (username=? OR email=?) AND role=\'admin\' LIMIT 1');
    $s->execute([$login,$login]);
    $u=$s->fetch();
    if($u && password_verify($_POST['password']??'',$u['password']) && $u['status']==='active') {
        session_regenerate_id(true);
        $_SESSION=['uid'=>$u['id'],'role'=>'admin','name'=>$u['full_name']];
        log_act($pdo,'Logged in');
        if(!empty($_POST['remember'])) setcookie(session_name(),session_id(),['expires'=>time()+2592000,'path'=>'/taskflow','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
        header('Location: '.home('admin'));
        exit;
    }
    flash('error',$u && $u['status']!=='active'?'Account is deactivated.':'Invalid administrator credentials.');
}
$pageTitle='Administrator Login';
include '../includes/auth_top.php';
?>
<h2>Administrator sign in</h2><p class="sub">Use your administrator account to manage TaskFlow.</p>
<form method="post" data-loader="Logging you in...">
 <label class="fl" for="login">Admin email or username</label><input class="form-control mb-3" id="login" name="login" required autofocus>
 <label class="fl" for="pw">Password</label>
 <div class="input-group mb-3"><input class="form-control" type="password" name="password" id="pw" required><button class="btn eye" type="button" aria-label="Show password" onclick="pw.type=pw.type=='password'?'text':'password'"><i class="fa fa-eye"></i></button></div>
 <div class="d-flex justify-content-between mb-4 small"><label><input type="checkbox" name="remember"> Remember me</label><a href="../forgot.php">Forgot password?</a></div>
 <button class="btn btn-tf w-100">Admin log in <i class="fa fa-arrow-right ms-1"></i></button>
</form>
<p class="mt-4 mb-0 text-center small"><a href="../login.php">Back to student and instructor login</a></p>
<?php include '../includes/auth_bottom.php'; ?>
