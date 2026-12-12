<?php
require 'includes/auth.php';
$rawToken=(string)($_GET['token']??$_POST['token']??'');
$tokenValid=false;
if(preg_match('/^[a-f0-9]{64}$/',$rawToken)) {
    $check=$pdo->prepare('SELECT 1 FROM password_reset_tokens WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW()');
    try { $check->execute([hash('sha256',$rawToken)]); $tokenValid=(bool)$check->fetchColumn(); } catch(PDOException $x) { $tokenValid=false; }
}
if($_SERVER['REQUEST_METHOD']==='POST') {
    if($rawToken!=='') {
        $new=(string)($_POST['password']??''); $confirm=(string)($_POST['confirm']??'');
        if(!$tokenValid) flash('error','This reset link is invalid or has expired. Request a new one.');
        elseif(strlen($new)<10) flash('error','Use a password with at least 10 characters.');
        elseif($new!==$confirm) flash('error','Passwords do not match.');
        else {
            $q=$pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW()'); $q->execute([hash('sha256',$rawToken)]); $uid=$q->fetchColumn();
            if($uid) {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$uid]);
                $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([$uid]);
                $pdo->commit();
                flash('success','Password changed. Please log in with your new password.');
                header('Location: login.php'); exit;
            }
            flash('error','This reset link is invalid or has expired. Request a new one.');
        }
    } else {
        $username=trim($_POST['username']??''); $email=trim($_POST['email']??'');
        $q=$pdo->prepare("SELECT id,email FROM users WHERE username=? AND email=? AND status='active'"); $q->execute([$username,$email]); $user=$q->fetch();
        $generic='If an active account matches those details, a reset link will be sent to its email.';
        if($user) {
            $rawToken=bin2hex(random_bytes(32)); $tokenHash=hash('sha256',$rawToken);
            $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([$user['id']]);
            $pdo->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))')->execute([$user['id'],$tokenHash]);
            $host=$_SERVER['SERVER_NAME']??'localhost';
            if(!preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/i',$host)) $host='localhost';
            $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
            $port=(int)($_SERVER['SERVER_PORT']??($scheme==='https'?443:80));
            if($port&&$port!==($scheme==='https'?443:80)&&strpos($host,':')===false) $host.=':'.$port;
            $url=$scheme.'://'.$host.BASE.'/forgot.php?token='.$rawToken;
            $sent=@mail($user['email'],'TaskFlow password reset',"Use this one-time link within 30 minutes to reset your password:\r\n\r\n$url\r\n\r\nIf you did not request this, ignore this email.",'From: TaskFlow <no-reply@localhost>');
            if(!$sent) flash('error','Password reset email could not be sent. Configure PHP mail in Laragon, then try again.');
            else flash('success',$generic);
        } else flash('success',$generic);
        if(!$user) { header('Location: forgot.php'); exit; }
    }
}
$pageTitle='Reset password';
include 'includes/auth_top.php';
?>
<?php if($tokenValid): ?>
<h2>Choose a new password</h2><p class="sub">This one-time link expires after 30 minutes.</p>
<form method="post" data-loader="Updating your password…"><input type="hidden" name="token" value="<?= e($rawToken) ?>"><label class="fl" for="new-password">New password</label><input id="new-password" class="form-control mb-2" type="password" name="password" minlength="10" autocomplete="new-password" required><label class="fl" for="confirm-password">Confirm password</label><input id="confirm-password" class="form-control mb-3" type="password" name="confirm" minlength="10" autocomplete="new-password" required><button class="btn btn-tf w-100">Reset password</button></form>
<?php else: ?>
<h2>Reset password</h2><p class="sub">We’ll email a one-time reset link if your account details match.</p>
<form method="post" data-loader="Sending reset link…"><label class="fl" for="username">Username</label><input class="form-control mb-2" id="username" name="username" autocomplete="username" required><label class="fl" for="email">Account email</label><input class="form-control mb-3" id="email" type="email" name="email" autocomplete="email" required><button class="btn btn-tf w-100">Send reset link</button></form>
<?php endif; ?><p class="mt-4 mb-0 text-center small"><a href="login.php">Back to login</a></p>
<?php include 'includes/auth_bottom.php';
