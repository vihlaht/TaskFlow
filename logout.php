<?php
require 'includes/auth.php';
log_act($pdo,'Logged out');
setcookie(session_name(),'',[
    'expires'=>time()-3600,
    'path'=>'/taskflow',
    'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off',
    'httponly'=>true,
    'samesite'=>'Lax',
]);
$_SESSION=[];
session_destroy();
header('Location: /taskflow/login.php');
exit;
