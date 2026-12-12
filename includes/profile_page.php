<?php
/**
 * @var PDO $pdo
 */
// shared My Profile page; caller already ran require_role()
$uid=$_SESSION['uid'];
$role=$_SESSION['role'];
$title='My Profile';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if($a==='save') {
        $n=trim($_POST['full_name']);
        $em=trim($_POST['email']);
        if($n===''||!filter_var($em,FILTER_VALIDATE_EMAIL)) flash('error','Enter your name and a valid email.');
        else {
            try {
                if(!empty($_FILES['photo']['name'])) {
                    $r=save_avatar($uid,$_FILES['photo']);
                    if($r!==true) throw new Exception($r);
                }
                $pdo->prepare('UPDATE users SET full_name=?,email=? WHERE id=?')->execute([$n,$em,$uid]);
                if($role==='student') $pdo->prepare('UPDATE students SET program=?,year_level=? WHERE user_id=?')->execute([trim($_POST['program']),(int)$_POST['year_level'],$uid]);
                if($role==='instructor') $pdo->prepare('UPDATE instructors SET department=? WHERE user_id=?')->execute([trim($_POST['department']),$uid]);
                $_SESSION['name']=$n;
                log_act($pdo,'Updated profile');
                flash('success','Profile updated.');
            } catch(PDOException $x) {
                flash('error','That email is already used.');
            } catch(Exception $x) {
                flash('error',$x->getMessage());
            }
        }
    } elseif($a==='password') {
        $s=$pdo->prepare('SELECT password FROM users WHERE id=?');
        $s->execute([$uid]);
        if(!password_verify($_POST['current'],$s->fetchColumn())) flash('error','Current password is wrong.');
        elseif(strlen($_POST['new'])<8) flash('error','New password must be at least 8 characters.');
        elseif($_POST['new']!==$_POST['confirm']) flash('error','New passwords do not match.');
        else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new'],PASSWORD_DEFAULT),$uid]);
            log_act($pdo,'Changed password');
            flash('success','Password changed.');
        }
    } elseif($role==='admin' && $a==='add_admin') {
        $f=array_map('trim',$_POST);
        if(!$f['full_name']||!$f['username']||!filter_var($f['email'],FILTER_VALIDATE_EMAIL)||strlen($f['password'])<8) flash('error','Complete all fields (password min 8 chars, valid email).');
        else {
            try {
                $pdo->prepare("INSERT INTO users(role,full_name,username,email,password) VALUES('admin',?,?,?,?)")->execute([$f['full_name'],$f['username'],$f['email'],password_hash($f['password'],PASSWORD_DEFAULT)]);
                log_act($pdo,'Added admin '.$f['username']);
                flash('success','Admin account created.');
            } catch(PDOException $x) {
                flash('error','Username or email already exists.');
            }
        }
    } elseif($role==='admin' && $a==='admin_toggle') {
        $pdo->prepare("UPDATE users SET status=IF(status='active','inactive','active') WHERE id=? AND role='admin' AND id<>?")->execute([(int)$_POST['id'],$uid]);
        flash('success','Admin status changed.');
    }
    header('Location: profile.php');
    exit;
}
$s=$pdo->prepare('SELECT u.*,s.student_no,s.program,s.year_level,s.section,i.department FROM users u LEFT JOIN students s ON s.user_id=u.id LEFT JOIN instructors i ON i.user_id=u.id WHERE u.id=?');
$s->execute([$uid]);
$u=$s->fetch();
$av=avatar($uid);
$q=trim($_GET['q']??'');
if($role==='admin') {
    $l=$pdo->prepare("SELECT * FROM users WHERE role='admin' AND (full_name LIKE ? OR email LIKE ?) ORDER BY id");
    $l->execute(["%$q%","%$q%"]);
    $admins=$l->fetchAll();
}
include __DIR__.'/header.php';
?>
<div class="row g-3"><div class="col-lg-5"><div class="cardx">
 <h6 class="mb-3">My profile</h6>
 <form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="save">
  <div class="text-center mb-3">
   <?php if($av): ?><img src="<?= e($av) ?>" alt="Profile photo" style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid var(--lav)">
   <?php else: ?><div style="width:110px;height:110px;border-radius:50%;background:var(--lav);color:var(--dp);font:600 2.4rem 'Fraunces',serif;display:grid;place-items:center;margin:0 auto"><?= e(strtoupper(mb_substr($u['full_name'],0,1))) ?></div><?php endif; ?>
   <div class="mt-2 fw-bold"><?= e($u['full_name']) ?></div><span class="badge-role"><?= e(ucfirst($role)) ?></span>
   <input class="form-control mt-3" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-label="Profile photo">
  </div>
  <label class="small fw-bold">Full name</label><input class="form-control mb-2" name="full_name" value="<?= e($u['full_name']) ?>" required>
  <label class="small fw-bold">Email</label><input class="form-control mb-2" type="email" name="email" value="<?= e($u['email']) ?>" required>
  <label class="small fw-bold">Username</label><input class="form-control mb-2" value="<?= e($u['username']) ?>" disabled>
  <?php if($role==='student'): ?>
   <label class="small fw-bold">Student ID</label><input class="form-control mb-2" value="<?= e($u['student_no']) ?>" disabled>
  <div class="row g-2 mb-2"><div class="col-8"><label class="small fw-bold">Course / Program</label><input class="form-control" name="program" value="<?= e($u['program']) ?>"></div>
   <div class="col-4"><label class="small fw-bold">Year</label><select class="form-select" name="year_level"><?php for($i=1;$i<=5;$i++) echo "<option value=$i".($u['year_level']==$i?' selected':'').">Year $i</option>"; ?></select></div></div>
  <label class="small fw-bold">Section</label><input class="form-control mb-2" value="<?= e($u['section']??'') ?>" disabled>
  <?php elseif($role==='instructor'): ?>
   <label class="small fw-bold">Department</label><input class="form-control mb-2" name="department" value="<?= e($u['department']) ?>">
  <?php endif; ?>
  <p class="small text-muted mb-3">Member since <?= e(date('M j, Y',strtotime($u['created_at']))) ?></p>
  <button class="btn btn-tf w-100">Save changes</button>
 </form></div></div>
<div class="col-lg-7">
<?php if($role==='admin'): ?>
 <div class="cardx mb-3"><div class="d-flex justify-content-between align-items-center mb-3"><h6 class="m-0">Registered administrators</h6>
  <button class="btn btn-tf btn-sm" data-bs-toggle="collapse" data-bs-target="#addAdmin"><i class="fa fa-user-plus"></i> Add new admin</button></div>
  <div class="collapse mb-3" id="addAdmin"><form method="post" class="row g-2 p-3 rounded" style="background:var(--lav)"><input type="hidden" name="action" value="add_admin">
   <div class="col-6"><input class="form-control" name="full_name" placeholder="Full name" required></div><div class="col-6"><input class="form-control" name="username" placeholder="Username" required></div>
   <div class="col-6"><input class="form-control" type="email" name="email" placeholder="Email" required></div><div class="col-6"><input class="form-control" type="password" name="password" placeholder="Password (min 8)" required></div>
   <div class="col-12"><button class="btn btn-tf">Create admin</button></div></form></div>
  <form class="mb-3"><input class="form-control" name="q" placeholder="Search administrators" value="<?= e($q) ?>"></form>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach($admins as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><span class="badge bg-<?= $r['status']==='active'?'success':'secondary' ?>"><?= e($r['status']) ?></span></td>
  <td><?php if($r['id']==$uid): ?><span class="badge bg-light text-dark border">You</span><?php else: ?><form method="post" data-confirm="Change this admin's status?"><input type="hidden" name="action" value="admin_toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Activate/Deactivate</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
 <div class="cardx"><h6 class="mb-3">Change password</h6><form method="post"><input type="hidden" name="action" value="password">
  <input class="form-control mb-2" type="password" name="current" placeholder="Current password" required>
  <div class="row g-2"><div class="col-6"><input class="form-control" type="password" name="new" placeholder="New password (min 8)" required></div><div class="col-6"><input class="form-control" type="password" name="confirm" placeholder="Confirm new password" required></div></div>
  <button class="btn btn-tf mt-3">Update password</button></form></div>
</div></div>
<?php include __DIR__.'/footer.php'; ?>
