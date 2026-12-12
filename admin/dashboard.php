<?php
require '../includes/auth.php';
require_role('admin');
$title='Admin Dashboard';
$listTitle='Recent system activities';
$c=counts($pdo);
$inactive=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='inactive'")->fetchColumn();
$total=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$extra=[['Inactive Accounts',$inactive],['Total Users',$total]];
$heroBtn='<a class="btn btn-light" href="users.php?role=student"><i class="fa fa-users me-1"></i> Manage accounts</a>';
$rows=$pdo->query("SELECT action a, created_at b FROM activity_logs ORDER BY id DESC LIMIT 10")->fetchAll();
include '../includes/dash_view.php';
