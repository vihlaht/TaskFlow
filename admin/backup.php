<?php
require '../includes/auth.php'; require_role('admin'); $title='Database backups';
if(isset($_GET['download'])) {
    log_act($pdo,'Downloaded database backup');
    while(ob_get_level()) ob_end_clean();
    $tables=$pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
    $names=array_column($tables,0); $dependencies=[];
    $deps=$pdo->query('SELECT TABLE_NAME,REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')->fetchAll(PDO::FETCH_NUM);
    foreach($names as $name) $dependencies[$name]=[];
    foreach($deps as [$child,$parent]) if(isset($dependencies[$child],$dependencies[$parent])&&$child!==$parent) $dependencies[$child][]=$parent;
    $ordered=[]; $remaining=array_fill_keys($names,true);
    while($remaining) { $progress=false; foreach(array_keys($remaining) as $name) { $ready=true; foreach($dependencies[$name] as $parent) if(isset($remaining[$parent])) { $ready=false; break; } if($ready) { $ordered[]=$name; unset($remaining[$name]); $progress=true; } } if(!$progress) { foreach(array_keys($remaining) as $name) { $ordered[]=$name; unset($remaining[$name]); } } }
    header('Content-Type: application/sql; charset=utf-8'); header('Content-Disposition: attachment; filename="taskflow-backup-'.date('Y-m-d-His').'.sql"');
    echo "-- TaskFlow database backup generated ".date(DATE_ATOM)."\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach(array_reverse($ordered) as $name) { $quoted='`'.str_replace('`','``',$name).'`'; echo "DROP TABLE IF EXISTS $quoted;\n"; }
    foreach($ordered as $name) { $quoted='`'.str_replace('`','``',$name).'`'; $create=$pdo->query('SHOW CREATE TABLE '.$quoted)->fetch(PDO::FETCH_NUM); echo "\n".$create[1].";\n"; }
    foreach($ordered as $name) {
        $quoted='`'.str_replace('`','``',$name).'`'; $cols=$pdo->query('SHOW COLUMNS FROM '.$quoted)->fetchAll(PDO::FETCH_COLUMN); $colNames=implode(',',array_map(fn($c)=>'`'.str_replace('`','``',$c).'`',$cols));
        $rows=$pdo->query('SELECT * FROM '.$quoted); while($row=$rows->fetch(PDO::FETCH_NUM)) { $values=[]; foreach($row as $v) $values[]=$v===null?'NULL':$pdo->quote((string)$v); echo 'INSERT INTO '.$quoted.' ('.$colNames.') VALUES ('.implode(',',$values).");\n"; }
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n"; exit;
}
include '../includes/header.php';
?>
<div class="cardx"><h5>Database backup</h5><p>Download a complete SQL backup of TaskFlow’s tables and records. Store it somewhere outside this Laragon project folder.</p><a class="btn btn-tf" href="?download=1"><i class="fa fa-download me-1"></i> Download SQL backup</a><hr><h6>Restore from a backup</h6><ol class="mb-2"><li>Make a separate copy of your current database folder or export the current database first.</li><li>Open phpMyAdmin and select <strong>taskflow_db</strong>.</li><li>Use <strong>Import</strong> to upload the saved <code>.sql</code> backup.</li></ol><p class="small text-muted mb-0">The backup contains private student data. Keep it in a secure location.</p></div>
<?php include '../includes/footer.php'; ?>
