<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='Assignments';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $act=$_POST['action']??'add';
    if($act==='delete') {
        $pdo->prepare('DELETE FROM assignments WHERE id=? AND instructor_id=?')->execute([(int)$_POST['id'],$uid]);
        flash('success','Assignment deleted.');
    } else {
        $t=trim($_POST['title']);
        $subjectId=(int)($_POST['subject_id']??0);
        $classId=(int)($_POST['class_id']??0);
        $dl=$_POST['deadline'];
        $d=trim($_POST['description']);
        $err=null;
        $pri=in_array($_POST['priority'],['Low','Medium','High'])?$_POST['priority']:'Medium';
        $fp=save_file($_FILES['file']??[],'assignments');
        if($t===''||$dl==='') $err='Title and deadline are required.';
        elseif($fp===false) $err='File not allowed or too big (max 10 MB: pdf, doc, ppt, xls, txt, png, jpg, zip).';
        if(!$err&&$subjectId) { $v=$pdo->prepare('SELECT id FROM subjects WHERE id=? AND instructor_id=?'); $v->execute([$subjectId,$uid]); if(!$v->fetchColumn()) $err='Choose one of your subjects.'; }
        if(!$err&&$classId) { $v=$pdo->prepare('SELECT id FROM classes WHERE id=? AND instructor_id=?'); $v->execute([$classId,$uid]); if(!$v->fetchColumn()) $err='Choose one of your classes.'; }
        if(!$err&&$classId&&$subjectId) { $v=$pdo->prepare('SELECT 1 FROM class_subjects WHERE class_id=? AND subject_id=?'); $v->execute([$classId,$subjectId]); if(!$v->fetchColumn()) $err='Link this subject to the selected class first.'; }
        if(!$err && $act==='edit') {
            $id=(int)$_POST['id'];
            $o=$pdo->prepare('SELECT id FROM assignments WHERE id=? AND instructor_id=?');
            $o->execute([$id,$uid]);
            if(!$o->fetch()) $err='Assignment not found.';
            else {
                $pdo->prepare('UPDATE assignments SET subject_id=?,class_id=?,title=?,description=?,priority=?,deadline=?,file_path=COALESCE(?,file_path) WHERE id=?')->execute([$subjectId?:null,$classId?:null,$t,$d,$pri,$dl,$fp,$id]);
                $pdo->prepare('UPDATE tasks SET subject_id=?,title=?,description=?,priority=?,due_date=? WHERE assignment_id=?')->execute([$subjectId?:null,$t,$d,$pri,$dl,$id]);
                $pdo->prepare('INSERT INTO notifications(user_id,message,category,link) SELECT student_id,?,?,? FROM tasks WHERE assignment_id=?')->execute([mb_substr("Updated assignment: $t (due $dl)",0,255),'assignment','student/assignments.php?assignment='.$id.'#assignment-'.$id,$id]);
                log_act($pdo,"Edited assignment $t");
                flash('success','Assignment updated.');
            }
        } elseif(!$err) {
            $to=($_POST['to']??'all');
            if($to==='class'&&$classId) {
                $q=$pdo->prepare("SELECT u.id FROM class_students cs JOIN classes c ON c.id=cs.class_id JOIN instructor_students ix ON ix.instructor_id=c.instructor_id AND ix.student_id=cs.student_id JOIN users u ON u.id=cs.student_id WHERE c.id=? AND c.instructor_id=? AND u.role='student' AND u.status='active' ORDER BY u.full_name");
                $q->execute([$classId,$uid]); $ids=$q->fetchAll(PDO::FETCH_COLUMN);
            } elseif($to==='all') {
                $q=$pdo->prepare("SELECT DISTINCT u.id FROM class_students cs JOIN classes c ON c.id=cs.class_id JOIN instructor_students ix ON ix.instructor_id=c.instructor_id AND ix.student_id=cs.student_id JOIN users u ON u.id=cs.student_id WHERE c.instructor_id=? AND u.role='student' AND u.status='active' ORDER BY u.full_name");
                $q->execute([$uid]); $ids=$q->fetchAll(PDO::FETCH_COLUMN);
            } else {
                $sel=array_values(array_filter(array_map('intval',$_POST['sel']??[])));
                $ids=[];
                if($sel) {
                    $in=implode(',',array_fill(0,count($sel),'?'));
                    $q=$pdo->prepare("SELECT DISTINCT u.id FROM users u JOIN instructor_students ix ON ix.student_id=u.id AND ix.instructor_id=? WHERE u.role='student' AND u.status='active' AND u.id IN ($in)");
                    $q->execute([$uid,...$sel]);
                    $ids=$q->fetchAll(PDO::FETCH_COLUMN);
                }
            }
            if($to==='class'&&!$classId) $err='Choose a class to assign this work to.';
            elseif(!$ids) $err='Choose at least one of your enrolled students.';
            else {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO assignments(instructor_id,subject_id,class_id,title,description,priority,deadline,file_path,audience) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$uid,$subjectId?:null,$to==='class'?$classId:null,$t,$d,$pri,$dl,$fp,'selected']);
                $aid=$pdo->lastInsertId();
                $ins=$pdo->prepare('INSERT INTO tasks(student_id,assignment_id,subject_id,title,description,priority,due_date) VALUES(?,?,?,?,?,?,?)');
                $nt=$pdo->prepare('INSERT INTO notifications(user_id,message,category,link) VALUES(?,?,?,?)');
                foreach($ids as $s) {
                    $ins->execute([$s,$aid,$subjectId?:null,$t,$d,$pri,$dl]);
                    $nt->execute([$s,mb_substr("New assignment: $t (due $dl)",0,255),'assignment','student/assignments.php?assignment='.$aid.'#assignment-'.$aid]);
                }
                $pdo->commit();
                log_act($pdo,"Created assignment $t");
                flash('success','Assignment sent to '.count($ids).' student(s).');
            }
        }
        if($err) flash('error',$err);
    }
    header('Location: assignments.php');
    exit;
}
$ed=null;
if(isset($_GET['edit'])) {
    $s=$pdo->prepare('SELECT a.*,sb.name subject,c.name class_name,c.section FROM assignments a LEFT JOIN subjects sb ON sb.id=a.subject_id LEFT JOIN classes c ON c.id=a.class_id WHERE a.id=? AND a.instructor_id=?');
    $s->execute([(int)$_GET['edit'],$uid]);
    $ed=$s->fetch();
}
$ownStudents=$pdo->prepare("SELECT u.id,u.full_name,s.student_no FROM instructor_students ix JOIN users u ON u.id=ix.student_id JOIN students s ON s.user_id=u.id WHERE ix.instructor_id=? AND u.status='active' ORDER BY u.full_name");
$ownStudents->execute([$uid]); $studs=$ownStudents->fetchAll();
$classesQ=$pdo->prepare('SELECT id,name,section FROM classes WHERE instructor_id=? ORDER BY name,section'); $classesQ->execute([$uid]); $classes=$classesQ->fetchAll();
$subjectsQ=$pdo->prepare('SELECT id,code,name FROM subjects WHERE instructor_id=? ORDER BY code'); $subjectsQ->execute([$uid]); $subjects=$subjectsQ->fetchAll();
$s=$pdo->prepare("SELECT a.*,sb.name subject,c.name class_name,c.section,(SELECT COUNT(*) FROM submissions x WHERE x.assignment_id=a.id) subs,(SELECT COUNT(*) FROM tasks t WHERE t.assignment_id=a.id) total FROM assignments a LEFT JOIN subjects sb ON sb.id=a.subject_id LEFT JOIN classes c ON c.id=a.class_id WHERE a.instructor_id=? ORDER BY a.id DESC");
$s->execute([$uid]);
$rows=$s->fetchAll();
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-4"><div class="cardx"><h6><?= $ed?'Edit assignment':'New assignment' ?></h6><form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="<?= $ed?'edit':'add' ?>"><input type="hidden" name="id" value="<?= (int)($ed['id']??0) ?>">
<input class="form-control mb-2" name="title" placeholder="Title" value="<?= e($ed['title']??'') ?>" required><label class="form-label small fw-bold" for="assignment-subject">Subject</label><select id="assignment-subject" class="form-select mb-2" name="subject_id"><option value="0">No subject</option><?php foreach($subjects as $sub): ?><option value="<?= (int)$sub['id'] ?>" <?= (int)($ed['subject_id']??0)===(int)$sub['id']?'selected':'' ?>><?= e($sub['code'].' · '.$sub['name']) ?></option><?php endforeach; ?></select>
<textarea class="form-control mb-2" name="description" rows="4" placeholder="Instructions"><?= e($ed['description']??'') ?></textarea>
<select class="form-select mb-2" name="priority"><?php foreach(['Low','Medium','High'] as $o) echo "<option ".(($ed['priority']??'Medium')===$o?'selected':'').">$o</option>"; ?></select>
<input class="form-control mb-2" type="date" name="deadline" value="<?= e($ed['deadline']??'') ?>" required>
<label class="small fw-bold">Attach file (optional)</label><input class="form-control mb-3" type="file" name="file">
<?php if(!$ed): ?><div class="mb-2"><div class="form-check"><input class="form-check-input" type="radio" id="target-all" name="to" value="all" checked onchange="tfTargets()"><label class="form-check-label" for="target-all">All students in my classes</label></div><div class="form-check"><input class="form-check-input" type="radio" id="target-class" name="to" value="class" onchange="tfTargets()"><label class="form-check-label" for="target-class">One whole class</label></div><div class="form-check"><input class="form-check-input" type="radio" id="target-selected" name="to" value="sel" onchange="tfTargets()"><label class="form-check-label" for="target-selected">Selected students I manage</label></div></div><?php endif; ?>
<?php if($ed): ?><input type="hidden" name="class_id" value="<?= (int)($ed['class_id']??0) ?>"><?php if(!empty($ed['class_id'])): ?><div class="small text-muted mb-2">Class assignment: <?= e(($ed['class_name']??'').' · '.($ed['section']??'')) ?>. Its class roster stays unchanged when editing.</div><?php endif; ?><?php else: ?><div id="class-target" class="mb-2" style="display:none"><label class="form-label small fw-bold" for="assignment-class">Class / section</label><select id="assignment-class" class="form-select" name="class_id"><option value="0">Choose a class</option><?php foreach($classes as $cl): ?><option value="<?= (int)$cl['id'] ?>"><?= e($cl['name'].' · '.$cl['section']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<?php if(!$ed): ?><div id="student-target" style="display:none;max-height:160px;overflow:auto" class="border rounded p-2 mb-3"><?php foreach($studs as $st): ?><label class="d-block"><input type="checkbox" name="sel[]" value="<?= (int)$st['id'] ?>"> <?= e($st['full_name']) ?> <small class="text-muted"><?= e($st['student_no']) ?></small></label><?php endforeach; ?><?php if(!$studs): ?><small class="text-muted">Enroll students in Classes &amp; Subjects first.</small><?php endif; ?></div><script>function tfTargets(){const mode=document.querySelector('input[name=to]:checked')?.value;document.getElementById('class-target').style.display=mode==='class'?'':'none';document.getElementById('student-target').style.display=mode==='sel'?'':'none';}</script><?php endif; ?>
<button class="btn btn-tf w-100"><?= $ed?'Save changes':'Assign' ?></button><?php if($ed): ?><a class="btn btn-link w-100" href="assignments.php">Cancel</a><?php endif; ?></form></div></div>
<div class="col-lg-8"><div class="cardx"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Title</th><th>Subject / Class</th><th>Deadline</th><th>Submitted</th><th></th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= e($r['title']) ?><?php if($r['file_path']): ?> <a target="_blank" href="<?= BASE ?>/file.php?type=assignment&amp;id=<?= (int)$r['id'] ?>"><i class="fa fa-paperclip"></i></a><?php endif; ?></td><td><?= e($r['subject']?:'—') ?><?php if($r['class_name']): ?><small class="d-block text-muted"><?= e($r['class_name'].' · '.$r['section']) ?></small><?php endif; ?></td><td><?= e($r['deadline']) ?></td><td><?= $r['subs'] ?>/<?= $r['total'] ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="?edit=<?= $r['id'] ?>"><i class="fa fa-pen"></i></a>
<form method="post" class="d-inline" data-confirm="Delete this assignment for all students?"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button></form></td></tr>
<?php
endforeach;
if(!$rows) echo '<tr><td colspan="5" class="text-muted">No assignments yet.</td></tr>';
?></tbody></table></div></div></div></div>
<?php include '../includes/footer.php'; ?>
