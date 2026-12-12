<?php
require '../includes/auth.php';
require_role(basename(__DIR__));
$title='Notifications';
if($_SERVER['REQUEST_METHOD']==='POST') {
    if(($_POST['action']??'')==='read_all') $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$_SESSION['uid']]);
    elseif(($_POST['action']??'')==='read_one') $pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?')->execute([(int)$_POST['id'],$_SESSION['uid']]);
    header('Location: notifications.php'); exit;
}
$category=in_array($_GET['category']??'', ['assignment','deadline','feedback','announcement','general'], true)?$_GET['category']:'';
$q=$pdo->prepare('SELECT * FROM notifications WHERE user_id=? AND (?=\'\' OR category=?) ORDER BY id DESC LIMIT 50');
$q->execute([$_SESSION['uid'],$category,$category]);
$rows=$q->fetchAll();
$viewedIds=[];
foreach($rows as &$row) {
    if(!(int)$row['is_read']) $viewedIds[]=(int)$row['id'];
    $row['is_read']=1;
}
unset($row);
if($viewedIds) {
    $marks=implode(',',array_fill(0,count($viewedIds),'?'));
    $read=$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND id IN ($marks)");
    $read->execute([$_SESSION['uid'],...$viewedIds]);
}
include '../includes/header.php';
?><div class="notification-toolbar"><form method="get"><label class="visually-hidden" for="notice-category">Filter notifications</label><select class="form-select form-select-sm" id="notice-category" name="category" onchange="this.form.submit()"><option value="">All categories</option><?php foreach(['assignment'=>'Assignments','deadline'=>'Deadlines','feedback'=>'Feedback','announcement'=>'Announcements','general'=>'Other'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $category===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></form><form method="post"><input type="hidden" name="action" value="read_all"><button class="btn btn-outline-secondary btn-sm" <?= !$rows?'disabled':'' ?>><i class="fa fa-check-double me-1"></i> Mark all as read</button></form></div><div class="cardx notification-list"><?php foreach($rows as $r): $href=!empty($r['link'])&&preg_match('~^(student|instructor)/(assignments|submissions|tasks)\.php(?:\?[A-Za-z0-9_=&%-]*)?(?:#[A-Za-z0-9_-]+)?$~',$r['link'])?BASE.'/'.$r['link']:''; ?><div class="notification-item <?= $r['is_read']?'':'unread' ?>"><div class="notification-dot" aria-hidden="true"></div><div class="notification-body"><div class="notification-message"><?= e($r['message']) ?></div><span class="badge-role"><?= e(ucfirst($r['category'])) ?></span> <small class="text-muted"><?= e(date('M j, Y g:i A',strtotime($r['created_at']))) ?></small></div><div class="notification-actions"><?php if($href): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e($href) ?>">Open related work</a><?php endif; ?><?php if(!$r['is_read']): ?><form method="post"><input type="hidden" name="action" value="read_one"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-primary">Mark read</button></form><?php endif; ?></div></div><?php
endforeach;
if(!$rows) echo '<div class="notification-empty"><span class="ic"><i class="fa fa-bell-slash"></i></span><strong>You are all caught up</strong><span class="text-muted">New updates and feedback will appear here.</span></div>';
?></div><?php include '../includes/footer.php'; ?>
