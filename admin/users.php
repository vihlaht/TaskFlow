<?php
require '../includes/auth.php';
require_role('admin');
$role=($_GET['role']??'student')==='instructor'?'instructor':'student';
$title='Manage '.ucfirst($role).'s';
if($_SERVER['REQUEST_METHOD']==='POST') {
    if(isset($_POST['delete_id'])) {
        $id=(int)$_POST['delete_id'];
        try {
            if($role==='student') {
                $q=$pdo->prepare("SELECT (SELECT COUNT(*) FROM tasks WHERE student_id=u.id)+(SELECT COUNT(*) FROM submissions WHERE student_id=u.id)+(SELECT COUNT(*) FROM class_students WHERE student_id=u.id) FROM users u WHERE u.id=? AND u.role='student'");
                $q->execute([$id]);
                $academicRecords=$q->fetchColumn();
            } else {
                $q=$pdo->prepare("SELECT (SELECT COUNT(*) FROM assignments WHERE instructor_id=u.id)+(SELECT COUNT(*) FROM classes WHERE instructor_id=u.id)+(SELECT COUNT(*) FROM subjects WHERE instructor_id=u.id) FROM users u WHERE u.id=? AND u.role='instructor'");
                $q->execute([$id]);
                $academicRecords=$q->fetchColumn();
            }
            if($academicRecords===false) throw new RuntimeException('That account was not found.');
            if((int)$academicRecords>0) throw new RuntimeException('This account has academic records. Deactivate it to preserve its history; permanent deletion is only allowed for unused accounts.');
            $nameQ=$pdo->prepare('SELECT username FROM users WHERE id=? AND role=?'); $nameQ->execute([$id,$role]); $username=$nameQ->fetchColumn();
            $delete=$pdo->prepare('DELETE FROM users WHERE id=? AND role=?'); $delete->execute([$id,$role]);
            if(!$delete->rowCount()) throw new RuntimeException('That account could not be deleted.');
            log_act($pdo,"Permanently deleted unused $role account #$id ($username)");
            flash('success','Unused account permanently deleted.');
        } catch(RuntimeException $x) {
            flash('error',$x->getMessage());
        } catch(PDOException $x) {
            flash('error','Could not delete this account. Deactivate it to preserve linked records.');
        }
    } elseif(isset($_POST['toggle'])) {
        $pdo->prepare("UPDATE users SET status=IF(status='active','inactive','active') WHERE id=? AND role<>'admin'")->execute([(int)$_POST['toggle']]);
        log_act($pdo,'Toggled account #'.(int)$_POST['toggle']);
        flash('success','Account status changed.');
    } elseif(isset($_POST['edit_id'])) {
        $f=array_map('trim',$_POST);
        $id=(int)$f['edit_id'];
        if(!$f['full_name']||!filter_var($f['email'],FILTER_VALIDATE_EMAIL)) flash('error','Enter a name and a valid email.');
        else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE users SET full_name=?,email=? WHERE id=? AND role=?')->execute([$f['full_name'],$f['email'],$id,$role]);
                if($role==='student') $pdo->prepare('UPDATE students SET student_no=?,program=?,year_level=?,section=? WHERE user_id=?')->execute([$f['extra'],$f['program'],(int)$f['year_level'],$f['section'],$id]);
                else $pdo->prepare('UPDATE instructors SET department=? WHERE user_id=?')->execute([$f['extra'],$id]);
                if(strlen($f['password'])>=8) $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($f['password'],PASSWORD_DEFAULT),$id]);
                $pdo->commit();
                log_act($pdo,"Edited $role #$id");
                flash('success','Changes saved.');
            } catch(PDOException $x) {
                $pdo->rollBack();
                flash('error','Email or ID already used.');
            }
        }
    } else {
        $f=array_map('trim',$_POST);
        if(!$f['full_name']||!$f['username']||!filter_var($f['email'],FILTER_VALIDATE_EMAIL)||strlen($f['password'])<8||($role==='student'&&empty($f['section']))) flash('error','Complete all fields, enter a student section, and use a password with at least 8 characters.');
        else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users(role,full_name,username,email,password) VALUES(?,?,?,?,?)')->execute([$role,$f['full_name'],$f['username'],$f['email'],password_hash($f['password'],PASSWORD_DEFAULT)]);
                $id=$pdo->lastInsertId();
                if($role==='student') {
                    $pdo->prepare('INSERT INTO students(user_id,student_no,program,year_level,section) VALUES(?,?,?,1,?)')->execute([$id,$f['extra'],$f['section']]);
                    assign_existing($pdo,$id);
                } else $pdo->prepare('INSERT INTO instructors(user_id,department) VALUES(?,?)')->execute([$id,$f['extra']]);
                $pdo->commit();
                log_act($pdo,"Created $role {$f['username']}");
                flash('success',ucfirst($role).' account created.');
            } catch(PDOException $x) {
                $pdo->rollBack();
                flash('error','Username, email, or ID already exists.');
            }
        }
    }
    header("Location: users.php?role=$role");
    exit;
}
$ed=null;
if(isset($_GET['edit'])) {
    $s=$pdo->prepare('SELECT u.*,s.student_no,s.program,s.year_level,s.section,i.department FROM users u LEFT JOIN students s ON s.user_id=u.id LEFT JOIN instructors i ON i.user_id=u.id WHERE u.id=? AND u.role=?');
    $s->execute([(int)$_GET['edit'],$role]);
    $ed=$s->fetch();
}
$q=trim($_GET['q']??'');
$s=$pdo->prepare("SELECT u.*,s.student_no,s.program,s.year_level,s.section,i.department,COALESCE(s.student_no,i.department) extra FROM users u LEFT JOIN students s ON s.user_id=u.id LEFT JOIN instructors i ON i.user_id=u.id WHERE u.role=? AND (u.full_name LIKE ? OR u.username LIKE ?) ORDER BY u.id DESC");
$s->execute([$role,"%$q%","%$q%"]);
$rows=$s->fetchAll();
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-4"><div class="cardx"><h6><?= $ed?'Edit '.$role:'Add '.$role ?></h6><form method="post">
<?php if($ed): ?><input type="hidden" name="edit_id" value="<?= $ed['id'] ?>"><?php endif; ?>
<input class="form-control mb-2" name="full_name" placeholder="Full name" value="<?= e($ed['full_name']??'') ?>" required>
<?php if($ed): ?><input class="form-control mb-2" value="<?= e($ed['username']) ?>" disabled><?php else: ?><input class="form-control mb-2" name="username" placeholder="Username" required><?php endif; ?>
<input class="form-control mb-2" type="email" name="email" placeholder="Email" value="<?= e($ed['email']??'') ?>" required>
<input class="form-control mb-2" name="extra" placeholder="<?= $role==='student'?'Student ID':'Department' ?>" value="<?= e($ed?($role==='student'?$ed['student_no']:$ed['department']):'') ?>" required>
<?php if($role==='student'): ?><div class="row g-2 mb-2"><div class="col-6"><input class="form-control" name="program" placeholder="Program" value="<?= e($ed['program']??'') ?>" required></div><div class="col-3"><select class="form-select" name="year_level" aria-label="Year level"><?php for($i=1;$i<=5;$i++) echo "<option value=$i".(($ed['year_level']??1)==$i?' selected':'').">Year $i</option>"; ?></select></div><div class="col-3"><input class="form-control" name="section" placeholder="Section" value="<?= e($ed['section']??'') ?>" maxlength="50" required></div></div><?php endif; ?>
<input class="form-control mb-3" type="password" name="password" placeholder="<?= $ed?'New password (leave blank to keep)':'Password (min 8)' ?>" <?= $ed?'':'required' ?>>
<button class="btn btn-tf w-100"><?= $ed?'Save changes':'Create' ?></button><?php if($ed): ?><a class="btn btn-link w-100" href="users.php?role=<?= $role ?>">Cancel</a><?php endif; ?></form></div></div>
<div class="col-lg-8"><div class="cardx"><p class="small text-muted">Deactivate accounts to preserve academic history. Permanent deletion is available only for accounts with no class, assignment, task, or submission records.</p><form class="mb-3"><input type="hidden" name="role" value="<?= $role ?>"><input class="form-control" name="q" placeholder="Search name or username" value="<?= e($q) ?>"></form>
<table class="table align-middle"><thead><tr><th>Name</th><th>Username</th><th><?= $role==='student'?'ID':'Dept' ?></th><?php if($role==='student'): ?><th>Program · Year · Section</th><?php endif; ?><th>Status</th><th></th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><span class="av me-2"><?= e(mb_strtoupper(mb_substr($r['full_name'],0,1))) ?></span><?= e($r['full_name']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['extra']) ?></td><?php if($role==='student'): ?><td><?= e($r['program']??'—') ?> · Year <?= e($r['year_level']??'—') ?> · <?= e($r['section']??'—') ?></td><?php endif; ?><td><span class="badge bg-<?= $r['status']==='active'?'success':'secondary' ?>"><?= e($r['status']) ?></span></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="users.php?role=<?= $role ?>&edit=<?= $r['id'] ?>" aria-label="Edit account"><i class="fa fa-pen"></i></a>
<form method="post" class="d-inline" data-confirm="Change account status? This preserves the account and its records."><input type="hidden" name="toggle" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Activate/Deactivate</button></form>
<form method="post" class="d-inline" data-confirm="Permanently delete this unused account? Accounts with academic records cannot be deleted."><input type="hidden" name="delete_id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<?php include '../includes/footer.php'; ?>
