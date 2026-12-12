<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='My Students';
if(isset($_GET['id'])) {
    $sid=(int)$_GET['id'];
    $q=$pdo->prepare("SELECT u.full_name,u.email,s.student_no,s.program,s.year_level,s.section FROM users u JOIN students s ON s.user_id=u.id WHERE u.id=? AND u.status='active' AND EXISTS(SELECT 1 FROM instructor_students ix WHERE ix.instructor_id=? AND ix.student_id=u.id)");
    $q->execute([$sid,$uid]);
    $stu=$q->fetch();
    $q=$pdo->prepare("SELECT t.title,t.due_date,t.status,sub.status sstatus FROM tasks t JOIN assignments a ON a.id=t.assignment_id AND a.instructor_id=? LEFT JOIN submissions sub ON sub.assignment_id=a.id AND sub.student_id=t.student_id WHERE t.student_id=? ORDER BY t.due_date");
    $q->execute([$uid,$sid]);
    $tk=$q->fetchAll();
    include '../includes/header.php';
    if(!$stu) {
        echo '<div class="cardx">Student not found.</div>';
    } else {
?>
 <a href="students.php" class="btn btn-link mb-2">&larr; All students</a>
 <div class="cardx mb-3"><h5><?= e($stu['full_name']) ?></h5><p class="mb-0 text-muted"><?= e($stu['student_no']) ?> · <?= e($stu['program']) ?> · Year <?= e($stu['year_level']) ?> · Section <?= e($stu['section']??'—') ?> · <?= e($stu['email']) ?></p></div>
 <div class="cardx"><div class="table-responsive"><table class="table"><thead><tr><th>Assignment</th><th>Due</th><th>Task</th><th>Submission</th></tr></thead><tbody>
 <?php foreach($tk as $t): $od=$t['status']!=='Completed'&&$t['due_date']<date('Y-m-d'); ?><tr><td><?= e($t['title']) ?></td><td><?= e($t['due_date']) ?></td><td><span class="badge bg-<?= $od?'danger':($t['status']==='Completed'?'success':'secondary') ?>"><?= $od?'Overdue':e($t['status']) ?></span></td><td><?= e($t['sstatus']?:'Not submitted') ?></td></tr><?php endforeach; if(!$tk): ?><tr><td colspan="4" class="text-muted">No assignments given to this student yet.</td></tr><?php endif; ?>
 </tbody></table></div></div>
 <?php
    }
    include '../includes/footer.php';
    exit;
}
require_once '../includes/instr_data.php';
$studentRows=instructor_students($pdo,$uid,$_GET['q']??'');
include '../includes/header.php';
?>
<div class="cardx"><form class="mb-3"><input class="form-control" name="q" placeholder="Search students" value="<?= e($_GET['q']??'') ?>"></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>ID</th><th>Program</th><th>Year</th><th>Section</th><th>Done</th><th>Overdue</th><th></th></tr></thead><tbody>
<?php foreach($studentRows as $r): ?><tr><td><span class="av me-2"><?= e(mb_strtoupper(mb_substr($r['full_name'],0,1))) ?></span><?= e($r['full_name']) ?></td><td><?= e($r['student_no']) ?></td><td><?= e($r['program']) ?></td><td><?= e($r['year_level']) ?></td><td><?= e($r['section']??'—') ?></td><td><?= $r['done'] ?>/<?= $r['total'] ?></td><td><?= $r['overdue'] ?></td><td><a class="btn btn-sm btn-outline-secondary" href="?id=<?= (int)$r['id'] ?>">View progress</a></td></tr><?php endforeach; if(!$studentRows): ?><tr><td colspan="8" class="text-muted">No students found.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include '../includes/footer.php'; ?>
