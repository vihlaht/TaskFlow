<?php
require '../includes/auth.php';
require_role('student');
$title='Welcome, '.$_SESSION['name'];
$listTitle='Upcoming deadlines';
$reminders=$pdo->prepare("INSERT INTO notifications(user_id,message,category,link) SELECT t.student_id,CONCAT('Reminder: ',t.title,' is due ',DATE_FORMAT(t.due_date,'%Y-%m-%d')),'deadline',CASE WHEN t.assignment_id IS NULL THEN CONCAT('student/tasks.php#task-',t.id) ELSE CONCAT('student/assignments.php?assignment=',t.assignment_id,'#assignment-',t.assignment_id) END FROM tasks t WHERE t.student_id=? AND t.status<>'Completed' AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY) AND NOT EXISTS(SELECT 1 FROM notifications n WHERE n.user_id=t.student_id AND n.category='deadline' AND n.message=CONCAT('Reminder: ',t.title,' is due ',DATE_FORMAT(t.due_date,'%Y-%m-%d')) AND DATE(n.created_at)=CURDATE()) AND NOT EXISTS(SELECT 1 FROM submissions sub WHERE sub.assignment_id=t.assignment_id AND sub.student_id=t.student_id AND sub.status IN ('Submitted','Accepted'))");
$reminders->execute([$_SESSION['uid']]);
$c=counts($pdo,"t.student_id=?",[$_SESSION['uid']]);
$extra=[];
$soon=$pdo->prepare("SELECT COUNT(*) FROM tasks WHERE student_id=? AND status<>'Completed' AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)");
$soon->execute([$_SESSION['uid']]);
$overdue=$pdo->prepare("SELECT COUNT(*) FROM tasks WHERE student_id=? AND status<>'Completed' AND due_date<CURDATE()");
$overdue->execute([$_SESSION['uid']]);
$extra=[['Due Soon',(int)$soon->fetchColumn()],['Needs Attention',(int)$overdue->fetchColumn()]];
$heroBtn='<a class="btn btn-light" href="tasks.php"><i class="fa fa-list-check me-1"></i> Open my tasks</a>';
$q=$pdo->prepare("SELECT title a, due_date b FROM tasks WHERE student_id=? AND status<>'Completed' AND due_date>=CURDATE() ORDER BY due_date LIMIT 8");
$q->execute([$_SESSION['uid']]);
$rows=$q->fetchAll();
include '../includes/dash_view.php';
