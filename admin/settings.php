<?php
require '../includes/auth.php';
require_role('admin');
$title='Settings';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $n=trim($_POST['system_name']);
    $c=trim($_POST['instructor_code']);
    if($n===''||strlen($c)<4) flash('error','System name is required and the access code needs 4+ characters.');
    else {
        try {
            $r=$pdo->prepare('REPLACE INTO settings(k,v) VALUES(?,?)');
            $r->execute(['system_name',$n]);
            $r->execute(['instructor_code',$c]);
            log_act($pdo,'Updated system settings');
            flash('success','Settings saved.');
        } catch(PDOException $x) {
            flash('error','Run migrate.php first.');
        }
    }
    header('Location: settings.php');
    exit;
}
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-5"><div class="cardx"><h6 class="mb-3">System information</h6><form method="post">
<label class="small fw-bold">System name</label><input class="form-control mb-2" name="system_name" value="<?= e(setting('system_name','TaskFlow')) ?>" required>
<label class="small fw-bold">Instructor access code</label><input class="form-control mb-3" name="instructor_code" value="<?= e(setting('instructor_code','')) ?>" required>
<button class="btn btn-tf w-100">Save settings</button></form></div></div>
<div class="col-lg-7"><div class="cardx"><h6 class="mb-3">Roles and permissions</h6><table class="table"><thead><tr><th>Role</th><th>Can do</th></tr></thead><tbody>
<tr><td>Admin</td><td>Manage all accounts and tasks, view reports and logs, change settings</td></tr>
<tr><td>Instructor</td><td>Create and edit assignments, review submissions, send announcements, monitor progress</td></tr>
<tr><td>Student</td><td>Manage own tasks, submit assignments, view calendar, progress and notifications</td></tr></tbody></table>
<p class="small text-muted mb-0">Roles are fixed. Anyone registering as an instructor must enter the access code.</p></div></div></div>
<?php include '../includes/footer.php'; ?>
