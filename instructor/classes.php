<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='Classes & Subjects';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??'';
    try {
        if($action==='create_class') {
            $name=trim($_POST['name']??''); $section=trim($_POST['section']??'');
            if($name===''||$section==='') throw new RuntimeException('Enter both a class name and section.');
            $pdo->prepare('INSERT INTO classes(instructor_id,name,section) VALUES(?,?,?)')->execute([$uid,$name,$section]);
            flash('success','Class created.');
        } elseif($action==='update_class') {
            $name=trim($_POST['name']??''); $section=trim($_POST['section']??'');
            if($name===''||$section==='') throw new RuntimeException('Enter both a class name and section.');
            $pdo->prepare('UPDATE classes SET name=?,section=? WHERE id=? AND instructor_id=?')->execute([$name,$section,(int)$_POST['class_id'],$uid]);
            flash('success','Class details updated.');
        } elseif($action==='delete_class') {
            $pdo->prepare('DELETE FROM classes WHERE id=? AND instructor_id=?')->execute([(int)$_POST['class_id'],$uid]);
            flash('success','Class removed. Existing assignments and student records are preserved.');
        } elseif($action==='add_student') {
            $cid=(int)$_POST['class_id']; $sid=(int)$_POST['student_id'];
            $own=$pdo->prepare('SELECT id FROM classes WHERE id=? AND instructor_id=?'); $own->execute([$cid,$uid]);
            $student=$pdo->prepare("SELECT id FROM users WHERE id=? AND role='student' AND status='active'"); $student->execute([$sid]);
            if(!$own->fetchColumn()||!$student->fetchColumn()) throw new RuntimeException('Choose one of your classes and an active student.');
            $authorized=$pdo->prepare('SELECT 1 FROM instructor_students WHERE instructor_id=? AND student_id=?'); $authorized->execute([$uid,$sid]);
            if(!$authorized->fetchColumn()) throw new RuntimeException('Admin must grant access to this student before you can enroll them.');
            $sectionCheck=$pdo->prepare('SELECT (c.section=s.section) FROM classes c JOIN students s ON s.user_id=? WHERE c.id=? AND c.instructor_id=?'); $sectionCheck->execute([$sid,$cid,$uid]);
            if(!(int)$sectionCheck->fetchColumn()) throw new RuntimeException('Only students registered in this class section can be enrolled. Ask Admin to correct the student section if it is wrong.');
            $pdo->prepare('INSERT IGNORE INTO class_students(class_id,student_id) VALUES(?,?)')->execute([$cid,$sid]);
            $pdo->prepare("UPDATE students SET section=(SELECT section FROM classes WHERE id=?) WHERE user_id=? AND (section IS NULL OR section='')")->execute([$cid,$sid]);
            $q=$pdo->prepare("INSERT INTO tasks(student_id,assignment_id,subject_id,title,description,priority,due_date) SELECT ?,a.id,a.subject_id,a.title,a.description,a.priority,a.deadline FROM assignments a WHERE a.instructor_id=? AND a.class_id=? AND a.deadline>=CURDATE() AND NOT EXISTS(SELECT 1 FROM tasks t WHERE t.assignment_id=a.id AND t.student_id=?)");
            $q->execute([$sid,$uid,$cid,$sid]);
            flash('success','Student added to the class.');
        } elseif($action==='remove_student') {
            $pdo->prepare('DELETE cs FROM class_students cs JOIN classes c ON c.id=cs.class_id WHERE cs.class_id=? AND cs.student_id=? AND c.instructor_id=?')->execute([(int)$_POST['class_id'],(int)$_POST['student_id'],$uid]);
            flash('success','Student removed from this class. Existing assignments remain in the student’s records.');
        } elseif($action==='create_subject') {
            $code=mb_strtoupper(trim($_POST['code']??'')); $name=trim($_POST['subject_name']??''); $cid=(int)($_POST['subject_class']??0);
            if($code===''||$name==='') throw new RuntimeException('Enter a subject code and name.');
            if($cid) { $q=$pdo->prepare('SELECT id FROM classes WHERE id=? AND instructor_id=?'); $q->execute([$cid,$uid]); if(!$q->fetchColumn()) throw new RuntimeException('Choose one of your classes.'); }
            $q=$pdo->prepare('SELECT id FROM subjects WHERE instructor_id=? AND code=?'); $q->execute([$uid,$code]);
            if($q->fetchColumn()) throw new RuntimeException('You already have a subject with that code.');
            $pdo->prepare('INSERT INTO subjects(code,name,instructor_id) VALUES(?,?,?)')->execute([$code,$name,$uid]);
            $subId=(int)$pdo->lastInsertId();
            if($cid) $pdo->prepare('INSERT INTO class_subjects(class_id,subject_id) VALUES(?,?)')->execute([$cid,$subId]);
            flash('success','Subject created.');
        } elseif($action==='update_subject') {
            $subId=(int)$_POST['subject_id']; $code=mb_strtoupper(trim($_POST['code']??'')); $name=trim($_POST['subject_name']??'');
            if($code===''||$name==='') throw new RuntimeException('Enter a subject code and name.');
            $q=$pdo->prepare('SELECT id FROM subjects WHERE instructor_id=? AND code=? AND id<>?'); $q->execute([$uid,$code,$subId]);
            if($q->fetchColumn()) throw new RuntimeException('You already have another subject with that code.');
            $pdo->prepare('UPDATE subjects SET code=?,name=? WHERE id=? AND instructor_id=?')->execute([$code,$name,$subId,$uid]);
            flash('success','Subject details updated.');
        } elseif($action==='link_subject') {
            $cid=(int)$_POST['class_id']; $subId=(int)$_POST['subject_id'];
            $c=$pdo->prepare('SELECT id FROM classes WHERE id=? AND instructor_id=?'); $c->execute([$cid,$uid]);
            $s=$pdo->prepare('SELECT id FROM subjects WHERE id=? AND instructor_id=?'); $s->execute([$subId,$uid]);
            if(!$c->fetchColumn()||!$s->fetchColumn()) throw new RuntimeException('Choose one of your classes and subjects.');
            $pdo->prepare('INSERT IGNORE INTO class_subjects(class_id,subject_id) VALUES(?,?)')->execute([$cid,$subId]);
            flash('success','Subject linked to the class.');
        } elseif($action==='unlink_subject') {
            $cid=(int)$_POST['class_id']; $subId=(int)$_POST['subject_id'];
            $used=$pdo->prepare('SELECT COUNT(*) FROM assignments WHERE class_id=? AND subject_id=? AND instructor_id=?'); $used->execute([$cid,$subId,$uid]);
            if((int)$used->fetchColumn()) throw new RuntimeException('This subject is used by a class assignment. Keep it linked while those assignments are active.');
            $pdo->prepare('DELETE cs FROM class_subjects cs JOIN classes c ON c.id=cs.class_id JOIN subjects s ON s.id=cs.subject_id WHERE cs.class_id=? AND cs.subject_id=? AND c.instructor_id=? AND s.instructor_id=?')->execute([$cid,$subId,$uid,$uid]);
            flash('success','Subject unlinked from the class.');
        } else throw new RuntimeException('That action is not available.');
    } catch(RuntimeException $x) { flash('error',$x->getMessage()); }
      catch(PDOException $x) { flash('error','Could not save this change. Check for duplicate class or subject details.'); }
    header('Location: classes.php'); exit;
}
$classesQ=$pdo->prepare('SELECT c.*,COUNT(DISTINCT cs.student_id) student_count FROM classes c LEFT JOIN class_students cs ON cs.class_id=c.id WHERE c.instructor_id=? GROUP BY c.id ORDER BY c.name,c.section');
$classesQ->execute([$uid]); $classes=$classesQ->fetchAll();
$subjectsQ=$pdo->prepare('SELECT id,code,name FROM subjects WHERE instructor_id=? ORDER BY code'); $subjectsQ->execute([$uid]); $subjects=$subjectsQ->fetchAll();
$studentQ=$pdo->prepare("SELECT u.id,u.full_name,s.student_no,s.program,s.year_level,s.section FROM instructor_students ix JOIN users u ON u.id=ix.student_id JOIN students s ON s.user_id=u.id WHERE ix.instructor_id=? AND u.role='student' AND u.status='active' ORDER BY u.full_name"); $studentQ->execute([$uid]); $students=$studentQ->fetchAll();
include '../includes/header.php';
?>
<div class="row g-3 mb-3"><div class="col-lg-5"><div class="cardx"><h6>Create a class or section</h6><form method="post" class="row g-2"><input type="hidden" name="action" value="create_class"><div class="col-7"><label class="form-label small fw-bold" for="class-name">Class name</label><input id="class-name" class="form-control" name="name" required maxlength="100" placeholder="e.g. BSIT 3"></div><div class="col-5"><label class="form-label small fw-bold" for="class-section">Section</label><input id="class-section" class="form-control" name="section" required maxlength="50" placeholder="e.g. A"></div><div class="col-12"><button class="btn btn-tf">Create class</button></div></form></div></div>
<div class="col-lg-7"><div class="cardx"><h6>Create a subject</h6><form method="post" class="row g-2"><input type="hidden" name="action" value="create_subject"><div class="col-sm-3"><label class="form-label small fw-bold" for="subject-code">Code</label><input id="subject-code" class="form-control" name="code" maxlength="20" required placeholder="IT 309"></div><div class="col-sm-4"><label class="form-label small fw-bold" for="subject-name">Subject name</label><input id="subject-name" class="form-control" name="subject_name" maxlength="120" required placeholder="Systems Analysis"></div><div class="col-sm-5"><label class="form-label small fw-bold" for="subject-class">Link to class</label><select id="subject-class" class="form-select" name="subject_class"><option value="0">No class yet</option><?php foreach($classes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name'].' · '.$c['section']) ?></option><?php endforeach; ?></select></div><div class="col-12"><button class="btn btn-tf">Create subject</button></div></form></div></div></div>
<?php if(!$classes): ?><div class="cardx notification-empty"><span class="ic"><i class="fa fa-chalkboard"></i></span><strong>No classes yet</strong><span class="text-muted">Create a class above, then enroll students and link subjects.</span></div><?php endif; ?>
<div class="row g-3"><?php foreach($classes as $c):
 $mq=$pdo->prepare('SELECT u.id,u.full_name,u.email,s.student_no,s.program,s.year_level,s.section FROM class_students cs JOIN users u ON u.id=cs.student_id JOIN students s ON s.user_id=u.id WHERE cs.class_id=? AND u.status=\'active\' ORDER BY u.full_name'); $mq->execute([$c['id']]); $members=$mq->fetchAll();
 $memberIds=array_fill_keys(array_map('intval',array_column($members,'id')),true);
 $availableStudents=array_values(array_filter($students,fn($st)=>strcasecmp(trim((string)($st['section']??'')),trim((string)$c['section']))===0&&!isset($memberIds[(int)$st['id']])));
 $sq=$pdo->prepare('SELECT s.id,s.code,s.name FROM class_subjects cs JOIN subjects s ON s.id=cs.subject_id WHERE cs.class_id=? AND s.instructor_id=? ORDER BY s.code'); $sq->execute([$c['id'],$uid]); $linked=$sq->fetchAll(); ?>
<div class="col-xl-6"><div class="cardx class-card"><div class="d-flex justify-content-between align-items-start gap-2"><div><h5 class="mb-1"><?= e($c['name']) ?> <span class="text-muted">·</span> <?= e($c['section']) ?></h5><small class="text-muted"><?= (int)$c['student_count'] ?> enrolled</small></div><form method="post" data-confirm="Remove this class? Existing assignments and student records will remain."><input type="hidden" name="action" value="delete_class"><input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-danger" aria-label="Remove class"><i class="fa fa-trash"></i></button></form></div><details class="mt-2"><summary class="small">Edit class details</summary><form method="post" class="row g-2 mt-1"><input type="hidden" name="action" value="update_class"><input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>"><div class="col-7"><label class="visually-hidden" for="class-name-<?= (int)$c['id'] ?>">Class name</label><input id="class-name-<?= (int)$c['id'] ?>" class="form-control form-control-sm" name="name" value="<?= e($c['name']) ?>" required></div><div class="col-3"><label class="visually-hidden" for="class-section-<?= (int)$c['id'] ?>">Section</label><input id="class-section-<?= (int)$c['id'] ?>" class="form-control form-control-sm" name="section" value="<?= e($c['section']) ?>" required></div><div class="col-2"><button class="btn btn-sm btn-outline-primary">Save</button></div></form></details>
<form method="post" class="row g-2 mt-2"><input type="hidden" name="action" value="add_student"><input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>"><div class="col"><label class="visually-hidden" for="student-<?= (int)$c['id'] ?>">Add a student from section <?= e($c['section']) ?></label><select id="student-<?= (int)$c['id'] ?>" class="form-select" name="student_id" required><option value=""><?= $availableStudents?'Choose a student from section '.e($c['section']):'No unenrolled students in section '.e($c['section']) ?></option><?php foreach($availableStudents as $st): ?><option value="<?= (int)$st['id'] ?>"><?= e($st['full_name'].' — '.($st['program']?:'Program not set').' · Year '.($st['year_level']?:'—').' · Section '.$st['section'].' · ID '.$st['student_no']) ?></option><?php endforeach; ?></select></div><div class="col-auto"><button class="btn btn-outline-primary" <?= $availableStudents?'':'disabled' ?>>Enroll</button></div></form><small class="text-muted d-block mt-1">Only students registered in section <?= e($c['section']) ?> appear here. Ask Admin to correct a student's section if needed.</small>
<h6 class="mt-4 mb-2">Subjects</h6><?php if($linked): foreach($linked as $sub): ?><div class="d-flex justify-content-between align-items-center border-bottom py-2"><span><strong><?= e($sub['code']) ?></strong> · <?= e($sub['name']) ?></span><form method="post"><input type="hidden" name="action" value="unlink_subject"><input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>"><button class="btn btn-sm btn-link text-danger">Unlink</button></form></div><?php endforeach; else: ?><p class="small text-muted">No subjects linked yet.</p><?php endif; ?>
<?php if($subjects): ?><form method="post" class="d-flex gap-2 mt-2"><input type="hidden" name="action" value="link_subject"><input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>"><select class="form-select" name="subject_id" aria-label="Subject to link" required><option value="">Link a subject…</option><?php foreach($subjects as $sub): ?><option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'].' · '.$sub['name']) ?></option><?php endforeach; ?></select><button class="btn btn-outline-secondary">Link</button></form><?php endif; ?>
<h6 class="mt-4 mb-2">Students in section <?= e($c['section']) ?></h6><?php if($members): ?><div class="class-members"><?php foreach($members as $st): ?><div class="d-flex align-items-center justify-content-between gap-2 border-bottom py-2"><span><?= e($st['full_name']) ?><small class="d-block text-muted"><?= e(($st['program']?:'Program not set').' · Year '.($st['year_level']?:'—').' · Section '.($st['section']?:'Not set').' · ID '.$st['student_no']) ?></small></span><form method="post"><input type="hidden" name="action" value="remove_student"><input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="student_id" value="<?= (int)$st['id'] ?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></div><?php endforeach; ?></div><?php else: ?><p class="small text-muted mb-0">No students enrolled yet.</p><?php endif; ?>
</div></div><?php endforeach; ?></div>
<div class="cardx mt-3"><h6 class="mb-2">Your subjects</h6><?php if($subjects): ?><div class="subject-list"><?php foreach($subjects as $sub): ?><details class="border-bottom py-2"><summary><span class="badge-role"><?= e($sub['code'].' · '.$sub['name']) ?></span></summary><form method="post" class="row g-2 mt-1"><input type="hidden" name="action" value="update_subject"><input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>"><div class="col-sm-3"><label class="visually-hidden" for="edit-code-<?= (int)$sub['id'] ?>">Code</label><input id="edit-code-<?= (int)$sub['id'] ?>" class="form-control form-control-sm" name="code" value="<?= e($sub['code']) ?>" required></div><div class="col-sm-6"><label class="visually-hidden" for="edit-subject-<?= (int)$sub['id'] ?>">Subject name</label><input id="edit-subject-<?= (int)$sub['id'] ?>" class="form-control form-control-sm" name="subject_name" value="<?= e($sub['name']) ?>" required></div><div class="col-sm-3"><button class="btn btn-sm btn-outline-primary">Save subject</button></div></form></details><?php endforeach; ?></div><?php else: ?><p class="text-muted mb-0">Create a subject above to use it in your assignments.</p><?php endif; ?></div>
<?php include '../includes/footer.php'; ?>
