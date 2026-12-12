<?php
/** Data helpers for the instructor pages (students and assignment progress). */

/** Every student with how many of the tasks of this instructor they finished. */
function instructor_students(PDO $pdo, int $uid, string $search = '', array $filters = []): array
{
    $where=['u.role=\'student\'','u.status=\'active\'','u.full_name LIKE ?','EXISTS(SELECT 1 FROM instructor_students ix WHERE ix.student_id=u.id AND ix.instructor_id=?)'];
    $params=['%'.trim($search).'%',$uid];
    foreach(['subject'=>'a.subject_id','class'=>'a.class_id'] as $key=>$column) if(!empty($filters[$key])) { $where[]="$column=?"; $params[]=(int)$filters[$key]; }
    if(!empty($filters['from'])) { $where[]='a.deadline>=?'; $params[]=$filters['from']; }
    if(!empty($filters['to'])) { $where[]='a.deadline<=?'; $params[]=$filters['to']; }
    $sql="SELECT u.id,u.full_name,s.student_no,s.program,s.year_level,s.section,COUNT(DISTINCT t.id) total,COALESCE(SUM(t.status='Completed'),0) done,COALESCE(SUM(t.status<>'Completed' AND t.due_date<CURDATE()),0) overdue,COUNT(DISTINCT sub.id) submitted,COALESCE(SUM(hist.on_time),0) on_time,COALESCE(SUM(hist.late),0) late FROM users u JOIN students s ON s.user_id=u.id LEFT JOIN tasks t ON t.student_id=u.id AND t.assignment_id IN (SELECT id FROM assignments WHERE instructor_id=?) LEFT JOIN assignments a ON a.id=t.assignment_id LEFT JOIN submissions sub ON sub.assignment_id=a.id AND sub.student_id=u.id LEFT JOIN (SELECT x.id submission_id,SUM(h.submitted_late=0) on_time,SUM(h.submitted_late=1) late FROM submissions x JOIN submission_attempts h ON h.submission_id=x.id GROUP BY x.id) hist ON hist.submission_id=sub.id WHERE ".implode(' AND ',$where)." GROUP BY u.id,u.full_name,s.student_no,s.program,s.year_level,s.section ORDER BY u.full_name";
    $q=$pdo->prepare($sql);
    $q->execute([$uid,...$params]);
    return $q->fetchAll();
}

/** Every assignment of this instructor with submission and completion counts. */
function instructor_assignments(PDO $pdo, int $uid, array $filters = []): array
{
    $where=['a.instructor_id=?']; $params=[$uid];
    foreach(['subject'=>'a.subject_id','class'=>'a.class_id'] as $key=>$column) if(!empty($filters[$key])) { $where[]="$column=?"; $params[]=(int)$filters[$key]; }
    if(!empty($filters['from'])) { $where[]='a.deadline>=?'; $params[]=$filters['from']; }
    if(!empty($filters['to'])) { $where[]='a.deadline<=?'; $params[]=$filters['to']; }
    $sql="SELECT a.id,a.title,a.deadline,a.subject_id,sb.code subject_code,sb.name subject_name,c.name class_name,c.section,COUNT(DISTINCT t.id) total,COALESCE(SUM(t.status='Completed'),0) done,COALESCE(SUM(t.status<>'Completed' AND t.due_date<CURDATE()),0) overdue,(SELECT COUNT(*) FROM submissions x WHERE x.assignment_id=a.id) subs,(SELECT COUNT(*) FROM submission_attempts h JOIN submissions x ON x.id=h.submission_id WHERE x.assignment_id=a.id AND h.submitted_late=0) on_time,(SELECT COUNT(*) FROM submission_attempts h JOIN submissions x ON x.id=h.submission_id WHERE x.assignment_id=a.id AND h.submitted_late=1) late,(SELECT COUNT(*) FROM submissions x WHERE x.assignment_id=a.id AND x.status='Accepted') accepted FROM assignments a LEFT JOIN subjects sb ON sb.id=a.subject_id LEFT JOIN classes c ON c.id=a.class_id LEFT JOIN tasks t ON t.assignment_id=a.id WHERE ".implode(' AND ',$where)." GROUP BY a.id,a.title,a.deadline,a.subject_id,sb.code,sb.name,c.name,c.section ORDER BY a.deadline DESC";
    $q=$pdo->prepare($sql);
    $q->execute($params);
    return $q->fetchAll();
}
