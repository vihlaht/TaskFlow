<?php
// Open http://localhost/taskflow/check.php to see if the database is up to date
require 'includes/auth.php';
$need=['users'=>['id'],'tasks'=>['assignment_id'],'submissions'=>['file_path'],'assignments'=>['audience','file_path'],'settings'=>['k','v'],'notifications'=>['is_read']];
foreach($need as $t=>$cols) foreach($cols as $c) {
    try {
        $pdo->query("SELECT `$c` FROM `$t` LIMIT 0");
        echo "OK $t.$c<br>";
    } catch(PDOException $e) {
        echo "<b>MISSING $t.$c</b><br>";
    }
}
echo '<p>If nothing says MISSING, the database is ready.</p>';
