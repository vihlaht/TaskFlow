<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='Announcements';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $nt=$pdo->prepare('INSERT INTO notifications(user_id,message,category,link) VALUES(?,?,?,?)');
    if(($_POST['action']??'')==='announce') {
        $m=trim($_POST['message']);
        $h=trim($_POST['heading']);
        if($m==='') flash('error','Write a message first.');
        else {
            $msg=mb_substr('Announcement from '.$_SESSION['name'].' - '.($h?"$h: ":'').$m,0,255);
            $audience=($_POST['audience']??'all')==='mine'?'mine':'all';
            if($audience==='mine') {
                $recipients=$pdo->prepare("SELECT u.id FROM instructor_students ix JOIN users u ON u.id=ix.student_id WHERE ix.instructor_id=? AND u.role='student' AND u.status='active' AND (EXISTS(SELECT 1 FROM class_students cs JOIN classes c ON c.id=cs.class_id WHERE cs.student_id=u.id AND c.instructor_id=ix.instructor_id) OR EXISTS(SELECT 1 FROM tasks t JOIN assignments a ON a.id=t.assignment_id WHERE t.student_id=u.id AND a.instructor_id=ix.instructor_id)) ORDER BY u.full_name");
                $recipients->execute([$uid]);
                $ids=$recipients->fetchAll(PDO::FETCH_COLUMN);
            } else $ids=$pdo->query("SELECT id FROM users WHERE role='student' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach($ids as $sid) $nt->execute([(int)$sid,$msg,'announcement',null]);
            $n=count($ids);
            if($n) {
                log_act($pdo,'Announcement: '.mb_substr(($h?"$h: ":'').$m,0,200));
                flash('success',"Sent to $n ".($audience==='mine'?'assigned':'active').' student(s).');
            } else flash('info',$audience==='mine'?'No active students have an assignment from you yet.':'There are no active student accounts to notify.');
        }
    } else {
        $q=$pdo->prepare("SELECT t.student_id,t.assignment_id,t.title,t.due_date FROM tasks t JOIN assignments a ON a.id=t.assignment_id LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=t.student_id WHERE a.instructor_id=? AND t.status<>'Completed' AND (s.status IS NULL OR s.status='Needs Revision') AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)");
        $q->execute([$uid]);
        $n=0;
        foreach($q->fetchAll() as $r) {
            $nt->execute([$r['student_id'],mb_substr('Reminder: '.$r['title'].' is due '.$r['due_date'],0,255),'deadline','student/assignments.php?assignment='.$r['assignment_id'].'#assignment-'.$r['assignment_id']]);
            $n++;
        }
        flash($n?'success':'info',$n?"Sent $n reminder(s).":'No unfinished work is due in the next 3 days.');
    }
    header('Location: announcements.php');
    exit;
}
$h=$pdo->prepare("SELECT action,created_at FROM activity_logs WHERE user_id=? AND action LIKE 'Announcement:%' ORDER BY id DESC LIMIT 10");
$h->execute([$uid]);
$hist=$h->fetchAll();
$nall=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'")->fetchColumn();
$nmine=$pdo->prepare("SELECT COUNT(*) FROM instructor_students ix JOIN users u ON u.id=ix.student_id WHERE ix.instructor_id=? AND u.role='student' AND u.status='active' AND (EXISTS(SELECT 1 FROM class_students cs JOIN classes c ON c.id=cs.class_id WHERE cs.student_id=u.id AND c.instructor_id=ix.instructor_id) OR EXISTS(SELECT 1 FROM tasks t JOIN assignments a ON a.id=t.assignment_id WHERE t.student_id=u.id AND a.instructor_id=ix.instructor_id))");
$nmine->execute([$uid]); $nMine=(int)$nmine->fetchColumn();
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-5"><div class="cardx"><h6>New announcement</h6><form method="post"><input type="hidden" name="action" value="announce">
<label class="form-label small fw-bold" for="announce-audience">Recipients</label><select class="form-select mb-2" id="announce-audience" name="audience"><option value="all">All active students (<?= $nall ?>)</option><option value="mine">Students with my assignments (<?= $nMine ?>)</option></select><input class="form-control mb-2" name="heading" placeholder="Heading (optional)"><textarea class="form-control mb-3" name="message" rows="4" placeholder="Message to selected students" required></textarea><button class="btn btn-tf w-100">Send announcement</button></form></div>
<div class="cardx mt-3"><h6>Deadline reminders</h6><p class="small text-muted">Notify students who still have unfinished work due in the next 3 days.</p><form method="post"><input type="hidden" name="action" value="remind"><button class="btn btn-outline-secondary w-100">Send reminders</button></form></div></div>
<div class="col-lg-7"><div class="cardx"><h6>Recent announcements</h6><?php foreach($hist as $r): ?><div class="border-bottom py-2"><?= e(substr($r['action'],13)) ?> <small class="text-muted float-end"><?= e($r['created_at']) ?></small></div><?php
endforeach;
if(!$hist) echo '<p class="text-muted mb-0">Nothing sent yet.</p>';
?></div></div></div>
<?php include '../includes/footer.php'; ?>
