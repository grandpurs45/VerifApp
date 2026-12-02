<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\VerificationCoverage;
use App\Repositories\VerificationRepository;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Core/Autoloader.php'; Autoloader::register();
$check=static function(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); };
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->sqliteCreateFunction('HOUR',static fn(string $date): string=>substr($date,11,2),1);
$db->exec('CREATE TABLE vehicules (id INT, caserne_id INT, type_vehicule_id INT)');
$db->exec('CREATE TABLE postes (id INT, caserne_id INT, type_vehicule_id INT, code TEXT, archive INT DEFAULT 0)');
$db->exec('CREATE TABLE controles (id INT, caserne_id INT, vehicule_id INT, poste_id INT, actif INT DEFAULT 1)');
$db->exec('CREATE TABLE verifications (id INT, caserne_id INT, vehicule_id INT, poste_id INT, date_heure TEXT, statut_global TEXT, garde_duree_heures INT)');
$db->exec('CREATE TABLE verification_lignes (verification_id INT, controle_id INT)');
$db->exec('INSERT INTO vehicules VALUES (7,10,9),(8,20,9)');
$db->exec("INSERT INTO postes VALUES (4,10,8,'CA_VSAV',1),(5,10,8,'CD_VSAV',1),(6,10,8,'EQ_VSAV',1),(40,10,9,'P9_4',0),(50,10,9,'P9_5',0),(60,10,9,'P9_6',0),(99,20,8,'OTHER',1)");
$db->exec('INSERT INTO controles VALUES (1,10,7,40,1),(2,10,7,50,1),(3,10,7,50,1),(4,10,7,60,1),(90,20,8,50,1)');
$insert=static function(int $id,int $day,int $poste,array $controls,int $guard=12) use($db): void {
    $db->prepare('INSERT INTO verifications VALUES (?,10,7,?,?,?,?)')->execute([$id,$poste,sprintf('2026-12-%02d 10:00:00',$day),$id===2?'non_conforme':'conforme',$guard]);
    foreach($controls as $control) $db->prepare('INSERT INTO verification_lignes VALUES (?,?)')->execute([$id,$control]);
};
// The chef's historical materials now span two current postes: the old SQL discards its slot.
$insert(1,2,4,[1,2]); $insert(2,2,5,[3]); $insert(3,2,6,[4]);
// Moving all sampled materials must not reassign the historical chef to the conducteur.
$insert(4,3,4,[2],24); $insert(5,3,5,[3]); $insert(6,3,6,[4]);
// A current declared poste remains authoritative even if its sampled material moved later.
$insert(7,4,40,[2],24); $insert(8,4,50,[3]); $insert(9,4,60,[4]);
$property=new ReflectionProperty(Database::class,'connection'); $previous=$property->getValue(); $property->setValue(null,$db);
try {
    $repo=new VerificationRepository(); (new ReflectionProperty($repo,'guardDurationColumnExists'))->setValue($repo,true);
    $rows=$repo->findMonthlyDailyPosteStats(2026,12,10,7);
    $expected=[];
    foreach([40,50,60] as $poste) $expected['7|'.$poste]=['verification_frequency'=>'twice_daily'];
    $summary=VerificationCoverage::month(2026,12,$expected,$rows,new DateTimeImmutable('2026-12-04'));
    $day=$summary['dailyCoverage']['2026-12-02'];
    $check($day['total_verifs']===3 && $day['postes_verifies_count']===3 && $day['pourcentage']===50,'Three 12h forms must cover 3/6 slots after conversion/archive: '.json_encode($day));
    foreach([3,4] as $day) $check($summary['dailyCoverage']['2026-12-0'.$day]['postes_verifies_count']===4,'Historical or current declared poste was reassigned by moved material');
    $check($summary['totals']['total_verifs']===9 && $summary['totals']['non_conformes']===1,'Raw form counts changed');
    $check($repo->findAnnualDailyPosteStats(2026,10,7)===$rows,'Annual/monthly resolution differs');
    $check($repo->findMonthlyDailyPosteStats(2026,12,20,7)===[],'Station isolation failed');
    $before=$db->query('SELECT * FROM verifications ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $db->exec("INSERT INTO postes VALUES (400,10,12,'P12_40_1',0),(500,10,12,'P12_50',0),(600,10,12,'P12_60',0)");
    $db->exec('UPDATE vehicules SET type_vehicule_id=12 WHERE id=7');
    $db->exec('UPDATE controles SET poste_id=poste_id*10 WHERE caserne_id=10');
    $db->exec('UPDATE postes SET archive=1 WHERE id IN (40,50,60)');
    $nextExpected=[]; foreach([400,500,600] as $poste) $nextExpected['7|'.$poste]=['verification_frequency'=>'twice_daily'];
    $next=VerificationCoverage::month(2026,12,$nextExpected,$repo->findMonthlyDailyPosteStats(2026,12,10,7),new DateTimeImmutable('2026-12-04'));
    $check($next['totals']===$summary['totals'],'Chained conversion changed coverage');
    $check($db->query('SELECT * FROM verifications ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)===$before,'Historical rows were modified');
    $db->exec("INSERT INTO postes VALUES (700,10,12,'P12_99',0)");
    $db->exec('INSERT INTO controles VALUES (70,10,7,700,1)');
    $insert(10,5,99,[90]);
    $foreign=array_values(array_filter($repo->findMonthlyDailyPosteStats(2026,12,10,7),static fn(array $row): bool=>$row['jour']==='2026-12-05'));
    $check(count($foreign)===1 && $foreign[0]['poste_id']===99,'Copy code inferred a relationship to a foreign station');
    $db->exec("INSERT INTO postes VALUES (401,10,12,'P12_40_2',0)");
    $db->exec('INSERT INTO controles VALUES (71,10,7,401,1)');
    $ambiguous=array_values(array_filter($repo->findMonthlyDailyPosteStats(2026,12,10,7),static fn(array $row): bool=>$row['jour']==='2026-12-02'&&$row['poste_id']===4));
    $check(count($ambiguous)===1,'Ambiguous copy lineage guessed a target poste');
    echo "OK: three forms cover 3/6 slots, moved/split materials, current poste, 24h guards, chained/suffixed copies, ambiguity, annual parity and station isolation\n";
} finally { $property->setValue(null,$previous); }
