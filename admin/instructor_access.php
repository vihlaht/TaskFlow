<?php
require '../includes/auth.php'; require_role('admin'); $title='Instructor access';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??''; $iid=(int)($_POST['instructor_id']??0); $sid=(int)($_POST['student_id']??0);
    try {
        if($action==='grant') {
            $q=$pdo->prepare("SELECT COUNT(*) FROM users WHERE id=? AND role='instructor' AND status='active'"); $q->execute([$iid]);
            $s=$pdo->prepare("SELECT COUNT(*) FROM users WHERE id=? AND role='student' AND status='active'"); $s->execute([$sid]);
            if(!(int)$q->fetchColumn()||!(int)$s->fetchColumn()) throw new RuntimeException('Choose an active instructor and student.');
            $pdo->prepare('INSERT INTO instructor_students(instructor_id,student_id,authorized_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE authorized_by=VALUES(authorized_by)')->execute([$iid,$sid,$_SESSION['uid']]);
            log_act($pdo,"Granted instructor $iid access to student $sid"); flash('success','Student access granted.');
        } elseif($action==='revoke') {
            $q=$pdo->prepare("SELECT (EXISTS(SELECT 1 FROM tasks t JOIN assignments a ON a.id=t.assignment_id WHERE a.instructor_id=? AND t.student_id=?) OR EXISTS(SELECT 1 FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE a.instructor_id=? AND s.student_id=?))"); $q->execute([$iid,$sid,$iid,$sid]);
            if((int)$q->fetchColumn()) throw new RuntimeException('Access cannot be revoked while this instructor has task or submission history for the student. Preserve the academic record first.');
            $pdo->prepare('DELETE cs FROM class_students cs JOIN classes c ON c.id=cs.class_id WHERE c.instructor_id=? AND cs.student_id=?')->execute([$iid,$sid]);
            $pdo->prepare('DELETE FROM instructor_students WHERE instructor_id=? AND student_id=?')->execute([$iid,$sid]);
            log_act($pdo,"Revoked instructor $iid access to student $sid"); flash('success','Access revoked.');
        } else throw new RuntimeException('Action not available.');
    } catch(RuntimeException $e) { flash('error',$e->getMessage()); } catch(PDOException $e) { flash('error','Could not update access.'); }
    header('Location: instructor_access.php'); exit;
}
$instructors=$pdo->query("SELECT id,full_name,email FROM users WHERE role='instructor' AND status='active' ORDER BY full_name")->fetchAll();
$students=$pdo->query("SELECT u.id,u.full_name,s.student_no,s.section FROM users u JOIN students s ON s.user_id=u.id WHERE u.role='student' AND u.status='active' ORDER BY u.full_name")->fetchAll();
$grants=$pdo->query("SELECT ix.instructor_id,ix.student_id,ix.authorized_at,i.full_name instructor_name,su.full_name student_name,st.student_no,st.section FROM instructor_students ix JOIN users i ON i.id=ix.instructor_id JOIN users su ON su.id=ix.student_id JOIN students st ON st.user_id=su.id WHERE i.status='active' AND su.status='active' ORDER BY i.full_name,su.full_name")->fetchAll();
include '../includes/header.php';
?>
<div class="cardx mb-3"><h5>Grant student access</h5><p class="text-muted">Instructors can see and manage only students granted here. Existing class and assignment relationships were carried over automatically.</p><form method="post" class="row g-2 align-items-end"><input type="hidden" name="action" value="grant"><div class="col-md-5"><label class="form-label" for="grant-instructor">Instructor</label><select class="form-select" id="grant-instructor" name="instructor_id" required><option value="">Choose instructor</option><?php foreach($instructors as $i): ?><option value="<?= (int)$i['id'] ?>"><?= e($i['full_name'].' · '.$i['email']) ?></option><?php endforeach; ?></select></div><div class="col-md-5"><label class="form-label" for="grant-student">Student</label><select class="form-select" id="grant-student" name="student_id" required><option value="">Choose student</option><?php foreach($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name'].' · '.$s['student_no'].' · Section '.($s['section']?:'Not set')) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><button class="btn btn-tf w-100">Grant access</button></div></form></div>
<div class="cardx"><h5>Current access (<?= count($grants) ?>)</h5><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Instructor</th><th>Student</th><th>Student ID</th><th>Section</th><th>Granted</th><th></th></tr></thead><tbody><?php foreach($grants as $g): ?><tr><td><?= e($g['instructor_name']) ?></td><td><?= e($g['student_name']) ?></td><td><?= e($g['student_no']) ?></td><td><?= e($g['section']?:'Not set') ?></td><td><?= e($g['authorized_at']) ?></td><td><form method="post" data-confirm="Revoke this instructor’s student access? Existing academic history prevents revocation."><input type="hidden" name="action" value="revoke"><input type="hidden" name="instructor_id" value="<?= (int)$g['instructor_id'] ?>"><input type="hidden" name="student_id" value="<?= (int)$g['student_id'] ?>"><button class="btn btn-sm btn-outline-danger">Revoke</button></form></td></tr><?php endforeach; if(!$grants): ?><tr><td colspan="6" class="text-muted">No instructor access grants yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include '../includes/footer.php'; ?>
