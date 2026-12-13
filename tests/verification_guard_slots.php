<?php
declare(strict_types=1);
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\VerificationGuard;
use App\Repositories\VerificationRepository;
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/Core/Autoloader.php'; Autoloader::register();
$check=static function(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);};
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->sqliteCreateFunction('HOUR',static fn(string $date):string=>substr($date,11,2),1);
$db->exec('CREATE TABLE vehicules (id INT,caserne_id INT,type_vehicule_id INT)');
$db->exec('CREATE TABLE postes (id INT,caserne_id INT,type_vehicule_id INT,code TEXT)');
$db->exec('CREATE TABLE controles (id INT,caserne_id INT,vehicule_id INT,poste_id INT,actif INT)');
$db->exec('CREATE TABLE verifications (id INT,caserne_id INT,vehicule_id INT,poste_id INT,date_heure TEXT,statut_global TEXT,garde_duree_heures INT,garde_creneau TEXT NULL)');
$db->exec('CREATE TABLE verification_lignes (verification_id INT,controle_id INT)');
$db->exec('INSERT INTO vehicules VALUES (1,10,1),(2,20,1)');
$db->exec("INSERT INTO postes VALUES (1,10,1,'CA'),(2,10,1,'CD'),(3,10,1,'EQ')");
$db->exec('INSERT INTO controles VALUES (1,10,1,1,1),(2,10,1,2,1),(3,10,1,3,1)');
$db->exec("INSERT INTO verifications VALUES (1,10,1,1,'2026-12-01 22:00:00','conforme',12,'jour'),(2,10,1,2,'2026-12-01 10:00:00','conforme',12,'nuit'),(3,10,1,3,'2026-12-01 10:00:00','conforme',24,NULL),(4,10,1,1,'2026-12-02 10:00:00','conforme',12,NULL),(5,10,1,2,'2026-12-02 22:00:00','conforme',12,NULL),(6,10,1,1,'2026-12-03 02:00:00','conforme',12,'nuit')");
$db->exec('INSERT INTO verification_lignes VALUES (1,1),(2,2),(3,3),(4,1),(5,2),(6,1)');
$property=new ReflectionProperty(Database::class,'connection');$previous=$property->getValue();$property->setValue(null,$db);
try{
 $repo=new VerificationRepository();(new ReflectionProperty($repo,'guardDurationColumnExists'))->setValue($repo,true);
 $rows=$repo->findMonthlyDailyPosteStats(2026,12,10,1);
 $first=array_values(array_filter($rows,static fn(array $r):bool=>$r['jour']==='2026-12-01'));
 $check(count($first)===3 && $first[0]['morning_covered']===1 && $first[0]['evening_covered']===0,'Day choice was replaced by submission time');
 $check($first[1]['morning_covered']===0 && $first[1]['evening_covered']===1,'Night choice was replaced by submission time');
 $check($first[2]['morning_covered']===1 && $first[2]['evening_covered']===1,'24h no longer covers both slots');
 $legacy=array_values(array_filter($rows,static fn(array $r):bool=>$r['jour']==='2026-12-02'));
 $check($legacy[0]['morning_covered']===1 && $legacy[1]['evening_covered']===1,'Legacy hour-based coverage changed');
 $late=array_values(array_filter($rows,static fn(array $r):bool=>$r['jour']==='2026-12-03'));
 $check($late[0]['evening_covered']===1 && $late[0]['morning_covered']===0,'Night selection ignored after midnight');
 $check($repo->findAnnualDailyPosteStats(2026,10,1)===$rows,'Annual coverage differs');
 $check($repo->findMonthlyDailyPosteStats(2026,12,20,1)===[],'Station scope bypassed');
 $slots=$repo->findMonthlyDaySlotStats(2026,12,18,10,1);
 $daySlots=array_values(array_filter($slots,static fn(array $r):bool=>$r['jour']==='2026-12-01'));
 $check(count($daySlots)===2 && (int)$daySlots[0]['total_verifs']===2 && (int)$daySlots[1]['total_verifs']===2,'Slot statistics ignored explicit choices');
 foreach([['garde_duree_heures'=>24],['garde_duree_heures'=>12,'garde_creneau'=>'jour'],['garde_duree_heures'=>12,'garde_creneau'=>'nuit'],[]] as $index=>$v) $check(VerificationGuard::label($v)===['24 h','12 h jour','12 h nuit','12 h'][$index],'Wrong guard label');
 echo "OK: explicit day/night override clock, legacy hour fallback, 24h coverage, monthly/annual/slot parity, station scope and labels\n";
}finally{$property->setValue(null,$previous);}
