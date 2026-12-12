<?php
require '../includes/auth.php';
require_role('admin');
$title='Activity Logs';
$rows=$pdo->query("SELECT l.action,l.created_at,u.username FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 10")->fetchAll();
include '../includes/header.php';
?>
<div class="cardx"><p class="small text-muted">Showing the 10 most recent activities.</p><div class="table-responsive"><table class="table"><thead><tr><th>When</th><th>User</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['username']??'System') ?></td><td><?= e($r['action']) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="3" class="text-muted">No activity has been recorded yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include '../includes/footer.php'; ?>
