<?php
declare(strict_types=1);
use App\Core\Autoloader;
use App\Core\Database;
use App\Repositories\AnomalyRepository;
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Core/Autoloader.php'; Autoloader::register();
$check=static function(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); };
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$clock='2026-12-04 10:11:12'; $db->sqliteCreateFunction('NOW',static function() use (&$clock): string { return $clock; });
$db->exec('CREATE TABLE utilisateurs (id INT PRIMARY KEY, nom TEXT, email TEXT)');
$db->exec('CREATE TABLE verifications (id INT PRIMARY KEY, caserne_id INT)');
$db->exec('CREATE TABLE verification_lignes (id INT PRIMARY KEY, verification_id INT)');
$db->exec('CREATE TABLE anomalies (id INT PRIMARY KEY, verification_ligne_id INT, statut TEXT, priorite TEXT, assigne_a INT, commentaire TEXT, date_resolution TEXT)');
$db->exec('CREATE TABLE anomaly_treatment_history (id INTEGER PRIMARY KEY AUTOINCREMENT, anomalie_id INT REFERENCES anomalies(id) ON DELETE CASCADE,
    caserne_id INT, actor_user_id INT REFERENCES utilisateurs(id) ON DELETE SET NULL, actor_name TEXT, old_status TEXT, new_status TEXT,
    old_priority TEXT, new_priority TEXT, old_assignee_id INT, new_assignee_id INT, new_assignee_name TEXT, commentaire TEXT, created_at TEXT)');
$db->exec("INSERT INTO utilisateurs VALUES (7,'Auteur initial','a@example.invalid'),(8,'Responsable distinct','b@example.invalid')");
$db->exec('INSERT INTO verifications VALUES (1,10),(2,20)'); $db->exec('INSERT INTO verification_lignes VALUES (1,1),(2,2)');
$db->exec("INSERT INTO anomalies VALUES (1,1,'ouverte','moyenne',NULL,NULL,NULL),(2,2,'ouverte','moyenne',NULL,NULL,NULL)");
$property=new ReflectionProperty(Database::class,'connection'); $previous=$property->getValue(); $property->setValue(null,$db);
try {
    $repo=new AnomalyRepository();
    (new ReflectionProperty($repo,'tableExists'))->setValue($repo,true);
    (new ReflectionProperty($repo,'assigneeColumnExists'))->setValue($repo,true);
    $check($repo->isTreatmentHistoryAvailable(),'History schema not detected');
    $read=static fn(): array=>$repo->findTreatmentHistoryByAnomalyIds([1,2],10)[1]??[];
    $anomaly=static fn(): array=>$db->query('SELECT * FROM anomalies WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    $initial=$anomaly();
    foreach ([[2,10,7],[999,10,7],[1,0,7],[1,10,0]] as [$id,$caserne,$actor]) {
        $check(!$repo->updateStatus($id,'resolue','haute','Refuse',8,$caserne,$actor,'Auteur'),'Invalid/scopeless update accepted');
    }
    $check($anomaly()===$initial && $read()===[],'Rejected update changed data');
    $check($repo->updateStatus(1,'resolue','haute','Radio remplacee',8,10,7,'Auteur initial'),'Resolution failed');
    $history=$read();
    $check(count($history)===1 && (int)$history[0]['actor_user_id']===7 && $history[0]['actor_name']==='Auteur initial','Actor missing');
    $check((int)$history[0]['new_assignee_id']===8 && $history[0]['new_assignee_name']==='Responsable distinct','Assignee confused with resolver');
    $check($history[0]['created_at']===$clock && $anomaly()['date_resolution']===$clock,'Resolution timestamp mismatch');
    $resolvedAt=$clock; $clock='2026-12-04 10:15:00';
    $check($repo->updateStatus(1,'resolue','haute','Radio remplacee',8,10,7,'Auteur initial') && count($read())===1,'No-op created duplicate history');
    $check($repo->updateStatus(1,'resolue','haute','Commentaire corrige',8,10,8,'Editeur'),'Resolved comment update failed');
    $check(count($read())===2 && $anomaly()['date_resolution']===$resolvedAt,'Editing resolved anomaly overwrote closure time');
    $clock='2026-12-04 11:00:00';
    $check($repo->updateStatus(1,'en_cours','haute','Reouverte',8,10,8,'Responsable distinct'),'Reopening failed');
    $check($anomaly()['date_resolution']===null && count($read())===3,'Reopening lost history or retained current closure date');
    $clock='2026-12-04 12:01:02';
    $check($repo->updateStatus(1,'resolue','moyenne','Seconde resolution',8,10,8,'Responsable distinct'),'Second resolution failed');
    $check($read()[0]['created_at']===$clock && $anomaly()['date_resolution']===$clock && count($read())===4,'Latest resolution missing');
    $check($read()[3]['created_at']===$resolvedAt,'Original closure timestamp was lost');
    $check($repo->findTreatmentHistoryByAnomalyIds([1],20)===[] && $repo->findTreatmentHistoryByAnomalyIds([1],0)===[],'History scope leaked');
    $before=$anomaly(); $beforeHistory=$read();
    $db->exec("CREATE TRIGGER fail_history BEFORE INSERT ON anomaly_treatment_history BEGIN SELECT RAISE(ABORT,'audit failure'); END");
    try { $repo->updateStatus(1,'ouverte','basse','Fail',null,10,8,'Responsable distinct'); throw new RuntimeException('Expected audit failure'); }
    catch (PDOException) { $check(!$db->inTransaction() && $anomaly()===$before && $read()===$beforeHistory,'Audit failure did not roll back treatment'); }
    $db->exec('DROP TRIGGER fail_history');
    $db->exec("UPDATE utilisateurs SET nom='Nom modifie' WHERE id=7");
    $db->exec('DELETE FROM utilisateurs WHERE id=7');
    $check($read()[3]['actor_user_id']===null && $read()[3]['actor_name']==='Auteur initial','User deletion/rename lost actor snapshot');
    $db->exec('DROP TABLE anomaly_treatment_history');
    $legacy=new AnomalyRepository(); (new ReflectionProperty($legacy,'tableExists'))->setValue($legacy,true);
    $check(!$legacy->updateStatus(1,'ouverte','basse','No audit',null,10,8,'Responsable distinct') && $anomaly()===$before,'Missing migration allowed unaudited treatment');
    echo "OK: durable actor/time snapshots, assignee distinction, reopen/reclose, no-op, transactional audit rollback, station scope, deleted actor and missing migration\n";
} finally { $property->setValue(null,$previous); }
