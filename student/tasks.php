<?php
require '../includes/auth.php';
require_role('student');
$uid=$_SESSION['uid'];
$title='My Tasks';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action'];
    $id=(int)($_POST['id']??0);
    if($a==='delete') {
        $pdo->prepare('DELETE FROM tasks WHERE id=? AND student_id=? AND assignment_id IS NULL')->execute([$id,$uid]);
        flash('success','Task deleted.');
    } elseif($a==='status'&&in_array($_POST['status'],['Not Started','In Progress','Completed'])) {
        $owned=$pdo->prepare('SELECT id FROM tasks WHERE id=? AND student_id=? AND assignment_id IS NULL'); $owned->execute([$id,$uid]);
        if($owned->fetchColumn()) {
            $pdo->prepare('UPDATE tasks SET status=? WHERE id=? AND student_id=? AND assignment_id IS NULL')->execute([$_POST['status'],$id,$uid]);
            flash('success','Personal task status updated.');
        } else flash('error','Instructor-assigned tasks change status after submission review.');
    } else {
        $t=trim($_POST['title']);
        $d=$_POST['due_date'];
        if($t===''||!$d) flash('error','Title and due date are required.');
        elseif($a==='edit') {
            $owned=$pdo->prepare('SELECT id FROM tasks WHERE id=? AND student_id=? AND assignment_id IS NULL'); $owned->execute([$id,$uid]);
            if(!$owned->fetchColumn()) flash('error','Instructor-assigned tasks cannot be edited as personal tasks.');
            else {
                $pdo->prepare('UPDATE tasks SET title=?,description=?,priority=?,due_date=? WHERE id=? AND student_id=? AND assignment_id IS NULL')->execute([$t,trim($_POST['description']),$_POST['priority'],$d,$id,$uid]);
                flash('success','Personal task updated.');
            }
        } else {
            $pdo->prepare('INSERT INTO tasks(student_id,title,description,priority,due_date) VALUES(?,?,?,?,?)')->execute([$uid,$t,trim($_POST['description']),$_POST['priority'],$d]);
            flash('success','Task added.');
        }
    }
    header('Location: tasks.php');
    exit;
}
$ed=null;
if(isset($_GET['edit'])) {
    $s=$pdo->prepare('SELECT * FROM tasks WHERE id=? AND student_id=? AND assignment_id IS NULL');
    $s->execute([(int)$_GET['edit'],$uid]);
    $ed=$s->fetch();
}
$q=trim($_GET['q']??'');
$f=$_GET['status']??'';
$pr=$_GET['priority']??'';
$sql='SELECT t.*,sb.name subject,u.full_name teacher,sub.status submission_status FROM tasks t LEFT JOIN subjects sb ON sb.id=t.subject_id LEFT JOIN assignments a ON a.id=t.assignment_id LEFT JOIN users u ON u.id=a.instructor_id LEFT JOIN submissions sub ON sub.assignment_id=t.assignment_id AND sub.student_id=t.student_id WHERE t.student_id=? AND t.title LIKE ?';
$p=[$uid,"%$q%"];
if($f) {
    $sql.=' AND t.status=?';
    $p[]=$f;
}
if($pr) {
    $sql.=' AND t.priority=?';
    $p[]=$pr;
}
$s=$pdo->prepare($sql.' ORDER BY t.due_date');
$s->execute($p);
$tasks=$s->fetchAll();
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-4"><div class="cardx"><h6><?= $ed?'Edit task':'Add personal task' ?></h6>
<form method="post"><input type="hidden" name="action" value="<?= $ed?'edit':'add' ?>"><input type="hidden" name="id" value="<?= (int)($ed['id']??0) ?>">
<input class="form-control mb-2" name="title" placeholder="Title" value="<?= e($ed['title']??'') ?>" required>
<textarea class="form-control mb-2" name="description" placeholder="Description"><?= e($ed['description']??'') ?></textarea>
<select class="form-select mb-2" name="priority"><?php foreach(['Low','Medium','High'] as $o) echo "<option ".(($ed['priority']??'Medium')==$o?'selected':'').">$o</option>"; ?></select>
<input class="form-control mb-3" type="date" name="due_date" value="<?= e($ed['due_date']??'') ?>" required><button class="btn btn-tf w-100"><?= $ed?'Save':'Add' ?></button></form></div></div>
<div class="col-lg-8"><div class="cardx"><form class="row g-2 mb-3"><div class="col"><input class="form-control" name="q" placeholder="Search" value="<?= e($q) ?>"></div>
<div class="col-4"><select class="form-select" name="status" onchange="this.form.submit()"><option value="">All</option><?php foreach(['Not Started','In Progress','Completed'] as $o) echo "<option ".($f==$o?'selected':'').">$o</option>"; ?></select></div><div class="col-3"><select class="form-select" name="priority" onchange="this.form.submit()"><option value="">Any priority</option><?php foreach(['Low','Medium','High'] as $o) echo "<option ".($pr==$o?'selected':'').">$o</option>"; ?></select></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Task</th><th>Due</th><th>Priority</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach($tasks as $t): $od=$t['status']!='Completed'&&$t['due_date']<date('Y-m-d'); ?><tr id="task-<?= (int)$t['id'] ?>"><td><?= e($t['title']) ?><?php
$meta=implode(' · ',array_filter([$t['subject'],$t['teacher']]));
if($meta):
?><small class="d-block text-muted"><?= e($meta) ?></small><?php
endif;
if($t['description']):
?><small class="d-block"><?= e($t['description']) ?></small><?php endif; ?></td><td class="text-nowrap <?= $od?'text-danger fw-bold':'' ?>"><?= e($t['due_date']) ?><?= $od?' (Overdue)':'' ?></td><td><?= e($t['priority']) ?></td>
<td><?php if($t['assignment_id']): $ss=$t['submission_status']??''; ?><span class="badge bg-<?= $ss==='Accepted'?'success':($ss==='Needs Revision'?'warning':($ss==='Submitted'?'info':'secondary')) ?>"><?= e($ss?:'Not submitted') ?></span><?php else: ?><form method="post"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $t['id'] ?>"><select class="form-select form-select-sm" style="min-width:150px" name="status" onchange="this.form.submit()" aria-label="Status for <?= e($t['title']) ?>"><?php foreach(['Not Started','In Progress','Completed'] as $o) echo "<option ".($t['status']==$o?'selected':'').">$o</option>"; ?></select></form><?php endif; ?></td>
<td class="text-nowrap"><?php if(!$t['assignment_id']): ?><a class="btn btn-sm btn-outline-secondary" href="?edit=<?= $t['id'] ?>" aria-label="Edit <?= e($t['title']) ?>"><i class="fa fa-pen"></i></a><?php endif; ?>
<?php if(!$t['assignment_id']): ?><form method="post" class="d-inline" data-confirm="Delete this task?"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php
endforeach;
if(!$tasks) echo '<tr><td colspan="5" class="text-muted">No tasks found.</td></tr>';
?></tbody></table></div></div></div></div>
<?php include '../includes/footer.php'; ?>
