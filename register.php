<?php
require 'includes/auth.php';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $f=array_map('trim',$_POST);
    $role=$f['role']==='instructor'?'instructor':'student';
    $err=null;
    $need=[$f['full_name'],$f['email'],$f['username'],$f['password'],$role==='student'?$f['student_no']:$f['department']];
    if($role==='student') $need[]=$f['section']??'';
    if(in_array('',$need,true)) $err='Please fill in all required fields.';
    elseif(!filter_var($f['email'],FILTER_VALIDATE_EMAIL)) $err='Invalid email.';
    elseif(strlen($f['password'])<8) $err='Password must be at least 8 characters.';
    elseif($f['password']!==$f['confirm']) $err='Passwords do not match.';
    elseif($role==='instructor' && ($f['code']===''||$f['code']!==setting('instructor_code',''))) $err='Wrong instructor access code.';
    if(!$err) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users(role,full_name,username,email,password) VALUES(?,?,?,?,?)')->execute([$role,$f['full_name'],$f['username'],$f['email'],password_hash($f['password'],PASSWORD_DEFAULT)]);
            $id=$pdo->lastInsertId();
            if($role==='student') $pdo->prepare('INSERT INTO students(user_id,student_no,program,year_level,section) VALUES(?,?,?,?,?)')->execute([$id,$f['student_no'],$f['program'],(int)$f['year_level'],$f['section']]);
            else $pdo->prepare('INSERT INTO instructors(user_id,department) VALUES(?,?)')->execute([$id,$f['department']]);
            if($role==='student') assign_existing($pdo,$id);
            $pdo->commit();
            flash('success','Registered! You can now log in.');
            header('Location: login.php');
            exit;
        } catch(PDOException $x) {
            $pdo->rollBack();
            $err='Username, email, or student ID already exists.';
        }
    }
    flash('error',$err);
}
$pageTitle='Create account';
include 'includes/auth_top.php';
?>
<h2>Create your account</h2><p class="sub">Pick your role to get started.</p>
<form method="post" class="row g-2" data-loader="Creating your account…">
 <div class="col-12"><div class="seg two" role="radiogroup" aria-label="I am a">
  <label><input type="radio" name="role" value="student" checked onchange="tg()"><span><i class="fa fa-user-graduate"></i> Student</span></label>
  <label><input type="radio" name="role" value="instructor" onchange="tg()"><span><i class="fa fa-chalkboard-user"></i> Instructor</span></label></div></div>
 <div class="col-12"><input class="form-control" name="full_name" placeholder="Full name" required></div>
 <div class="col-12"><input class="form-control" type="email" name="email" placeholder="Email" required></div>
 <div class="col-12 stu"><input class="form-control" name="student_no" placeholder="Student ID" required></div>
 <div class="col-6 stu"><input class="form-control" name="program" placeholder="Course / Program" required></div>
 <div class="col-3 stu"><select class="form-select" name="year_level" aria-label="Year level"><?php for($i=1;$i<=5;$i++) echo "<option value=$i>Year $i</option>"; ?></select></div>
 <div class="col-3 stu"><input class="form-control" name="section" placeholder="Section" maxlength="50" required></div>
 <div class="col-12 ins" style="display:none"><input class="form-control" name="department" placeholder="Department"></div>
 <div class="col-12 ins" style="display:none"><input class="form-control" name="code" placeholder="Instructor access code"></div>
 <div class="col-12"><input class="form-control" name="username" placeholder="Username" required></div>
 <div class="col-6"><input class="form-control" type="password" name="password" placeholder="Password" required></div>
 <div class="col-6"><input class="form-control" type="password" name="confirm" placeholder="Confirm password" required></div>
 <div class="col-12 mt-3"><button class="btn btn-tf w-100">Create account</button></div>
</form>
<p class="mt-4 mb-0 text-center small">Already registered? <a href="login.php">Log in</a></p>
<script>function tg(){const i=document.querySelector('input[name=role]:checked').value==='instructor';document.querySelectorAll('.stu').forEach(x=>{x.style.display=i?'none':'';x.querySelectorAll('input,select').forEach(y=>{y.disabled=i;y.required=!i&&y.name!=='year_level';});});document.querySelectorAll('.ins').forEach(x=>{x.style.display=i?'':'none';x.querySelectorAll('input').forEach(y=>{y.disabled=!i;y.required=i;});});}tg();</script>
<?php include 'includes/auth_bottom.php';
