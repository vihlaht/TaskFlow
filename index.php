<?php
require 'includes/auth.php';
header('Location: '.(empty($_SESSION['uid'])?BASE.'/login.php':home($_SESSION['role'])));
