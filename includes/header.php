<?php
/**
 * @var PDO $pdo
 * @var string $title
 */
$_navs=[
'admin'=>['dashboard.php'=>['Dashboard','fa-gauge'],'users.php?role=student'=>['Manage Students','fa-user-graduate'],'users.php?role=instructor'=>['Manage Instructors','fa-chalkboard-user'],'instructor_access.php'=>['Instructor Access','fa-user-shield'],'tasks.php'=>['Manage Tasks','fa-list-check'],'reports.php'=>['Reports & Analytics','fa-chart-pie'],'backup.php'=>['Database Backup','fa-database'],'logs.php'=>['Activity Logs','fa-clock-rotate-left'],'settings.php'=>['Settings','fa-gear'],'profile.php'=>['My Profile','fa-user']],
'instructor'=>['dashboard.php'=>['Dashboard','fa-gauge'],'classes.php'=>['Classes & Subjects','fa-chalkboard'],'students.php'=>['My Students','fa-user-graduate'],'assignments.php'=>['Assignments','fa-file-pen'],'submissions.php'=>['Submissions','fa-inbox'],'progress.php'=>['Progress Monitoring','fa-chart-line'],'announcements.php'=>['Announcements','fa-bullhorn'],'reports.php'=>['Reports','fa-file-lines'],'notifications.php'=>['Notifications','fa-bell'],'profile.php'=>['My Profile','fa-user']],
'student'=>['dashboard.php'=>['Dashboard','fa-gauge'],'tasks.php'=>['My Tasks','fa-list-check'],'assignments.php'=>['Assignments','fa-book'],'calendar.php'=>['Calendar','fa-calendar-days'],'notifications.php'=>['Notifications','fa-bell'],'progress.php'=>['My Progress','fa-chart-line'],'profile.php'=>['My Profile','fa-user']]];
$_nav=$_navs[$_SESSION['role']];
$_cur=basename($_SERVER['SCRIPT_NAME']);
$_st=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
$_st->execute([$_SESSION['uid']]);
$_un=(int)$_st->fetchColumn();
$_subs=['admin'=>['dashboard.php'=>'System overview and recent activity.','users.php'=>'Create, edit and manage accounts.','instructor_access.php'=>'Grant student records to instructors.','tasks.php'=>'Every task across the system.','reports.php'=>'Statistics and reports you can save as PDF.','backup.php'=>'Download and restore database backups.','logs.php'=>'Everything that happened in the system.','settings.php'=>'System information and access.','profile.php'=>'Manage your account and other admins.'],
'instructor'=>['dashboard.php'=>'Here is what is happening with your students.','classes.php'=>'Manage your classes, sections, subjects, and enrollments.','students.php'=>'See students enrolled in your classes or assigned work.','assignments.php'=>'Create, edit and track assignments.','submissions.php'=>'Review work and give feedback.','progress.php'=>'Monitor how students are doing.','announcements.php'=>'Send messages and reminders to students.','reports.php'=>'Summaries you can print or save as PDF.','notifications.php'=>'Updates from your students.','profile.php'=>'Manage your account and photo.'],
'student'=>['dashboard.php'=>'Here is what is due and what is done.','tasks.php'=>'Add, track and finish your tasks.','assignments.php'=>'Work from instructors and what you hand in.','calendar.php'=>'Your deadlines by date.','notifications.php'=>'Updates, reminders and feedback.','progress.php'=>'See how much you have finished.','profile.php'=>'Manage your account and photo.']];
$_sub=$heroSub??($_subs[$_SESSION['role']][$_cur]??'');
$_av=avatar($_SESSION['uid']);
$_ini=e(mb_strtoupper(mb_substr($_SESSION['name'],0,1)));
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | TaskFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Fraunces:opsz,wght@9..144,600&display=swap" rel="stylesheet">
<link href="<?= BASE ?>/assets/css/style.css" rel="stylesheet"></head>
<body class="role-<?= e($_SESSION['role']) ?>">
<aside class="sidebar" id="sb"><div class="brand"><i class="fa-solid fa-check-double"></i> <?= e(setting('system_name','TaskFlow')) ?><small>Student Task &amp; Deadline Tracker</small></div>
<nav><?php foreach($_nav as $_f=>[$_l,$_i]): ?><a href="<?= BASE.'/'.$_SESSION['role'].'/'.$_f ?>" class="<?= $_f===$_cur.(isset($_GET['role'])?'?role='.$_GET['role']:'')?'active':'' ?>"><i class="fa <?= $_i ?>"></i> <?= e($_l) ?><?php if($_f==='notifications.php'&&$_un): ?><span class="nb"><?= $_un ?></span><?php endif; ?></a><?php endforeach; ?>
<a href="<?= BASE ?>/logout.php"><i class="fa fa-right-from-bracket"></i> Logout</a></nav>
<div class="me" title="Build v4"><?php if($_av): ?><img class="av" src="<?= e($_av) ?>" alt=""><?php else: ?><span class="av"><?= $_ini ?></span><?php endif; ?><div><b><?= e($_SESSION['name']) ?></b><small><?= e(ucfirst($_SESSION['role'])) ?> · v4</small></div></div></aside>
<main class="content"><div class="topbar"><button class="btn d-md-none" onclick="document.getElementById('sb').classList.toggle('open')"><i class="fa fa-bars"></i></button>
<span class="text-muted d-none d-md-inline"><i class="fa-regular fa-calendar me-1"></i><?= date('l, F j, Y') ?></span>
<span class="ms-auto d-flex align-items-center gap-3"><?php if($_SESSION['role']!=='admin'): ?><a class="bell" href="<?= BASE.'/'.$_SESSION['role'] ?>/notifications.php" aria-label="Notifications"><i class="fa fa-bell"></i><?php if($_un): ?><span class="nb"><?= $_un ?></span><?php endif; ?></a><?php endif; ?>
<span class="badge-role"><?= e(ucfirst($_SESSION['role'])) ?></span></span></div>
<div class="hero"><div><h3><?= e($title) ?></h3><?php if($_sub): ?><p><?= e($_sub) ?></p><?php endif; ?></div><?= $heroBtn??'' ?></div>
