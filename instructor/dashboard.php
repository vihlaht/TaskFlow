<?php
require '../includes/auth.php';
require_role('instructor');
$title='Instructor Dashboard';
$listTitle='Recent student activities';
$c=counts($pdo,"t.assignment_id IN (SELECT id FROM assignments WHERE instructor_id=?)",[$_SESSION['uid']]);
$extra=[];
$pending=$pdo->prepare("SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE a.instructor_id=? AND s.status IN ('Submitted','Needs Revision')");
$pending->execute([$_SESSION['uid']]);
$students=$pdo->prepare("SELECT COUNT(DISTINCT t.student_id) FROM tasks t JOIN assignments a ON a.id=t.assignment_id WHERE a.instructor_id=?");
$students->execute([$_SESSION['uid']]);
$extra=[['Pending Reviews',(int)$pending->fetchColumn()],['Students',(int)$students->fetchColumn()]];
$heroBtn='<a class="btn btn-light" href="submissions.php?status=Submitted"><i class="fa fa-inbox me-1"></i> Review submissions</a>';
$q=$pdo->prepare("SELECT CONCAT(u.full_name,' submitted ',a.title) a, s.submitted_at b FROM submissions s JOIN assignments a ON a.id=s.assignment_id JOIN users u ON u.id=s.student_id WHERE a.instructor_id=? ORDER BY s.id DESC LIMIT 8");
$q->execute([$_SESSION['uid']]);
$rows=$q->fetchAll();
include '../includes/dash_view.php';
