<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\VerificationCoverage;
use App\Repositories\VerificationRepository;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Core/Autoloader.php';
Autoloader::register();
$check = static function(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->sqliteCreateFunction('HOUR', static fn(string $date): string => substr($date,11,2), 1);
$db->exec('CREATE TABLE type_vehicules (id INT, caserne_id INT, nom TEXT)');
$db->exec('CREATE TABLE vehicules (id INT, caserne_id INT, type_vehicule_id INT)');
$db->exec('CREATE TABLE postes (id INT, caserne_id INT, type_vehicule_id INT, code TEXT, nom TEXT, archive INT DEFAULT 0)');
$db->exec('CREATE TABLE controles (id INT, caserne_id INT, vehicule_id INT, poste_id INT, actif INT DEFAULT 1)');
$db->exec('CREATE TABLE verifications (id INT, caserne_id INT, vehicule_id INT, poste_id INT, date_heure TEXT, statut_global TEXT, garde_duree_heures INT, garde_creneau TEXT NULL)');
$db->exec('CREATE TABLE verification_lignes (verification_id INT, controle_id INT)');
$db->exec("INSERT INTO type_vehicules VALUES (8,10,'VSAV'),(9,10,'VSSUAP'),(80,20,'VSAV')");
$db->exec('INSERT INTO vehicules VALUES (7,10,9),(8,20,9)');
$db->exec("INSERT INTO postes VALUES (4,10,8,'CA_VSAV','Chef d agres VSAV',1),(5,10,8,'CD_VSAV','Conducteur VSAV',1),(6,10,8,'EQ_VSAV','Equipier VSAV',1),(40,10,9,'CA_NEW','Chef d agres VSSUAP',0),(50,10,9,'CD_NEW','Conducteur VSSUAP',0),(60,10,9,'EQ_NEW','Equipier VSSUAP',0),(99,20,80,'CD','Conducteur VSAV',1)");
$db->exec('INSERT INTO controles VALUES (1,10,7,40,1),(2,10,7,50,1),(3,10,7,60,1),(90,20,8,50,1)');
// Legacy duplicates: samples have since moved across two postes, so material alone cannot resolve them.
foreach ([1,2,3,4] as $id) {
    $db->exec("INSERT INTO verifications VALUES ($id,10,7,5,'2026-11-22 11:36:0$id','non_conforme',24,NULL)");
    $db->exec("INSERT INTO verification_lignes VALUES ($id,1),($id,2)");
}
// Current explicit shifts and legacy hour-based shifts must keep their existing coverage.
$db->exec("INSERT INTO verifications VALUES (10,10,7,40,'2026-11-23 22:00:00','conforme',12,'jour'),(11,10,7,60,'2026-11-23 08:00:00','conforme',12,'nuit'),(12,10,7,50,'2026-11-23 09:00:00','conforme',12,NULL),(13,10,7,50,'2026-11-23 19:00:00','conforme',12,NULL),(14,10,7,6,'2026-11-24 09:00:00','conforme',12,NULL),(15,10,7,99,'2026-11-25 09:00:00','conforme',24,NULL)");
$property = new ReflectionProperty(Database::class,'connection');
$previous = $property->getValue(); $property->setValue(null,$db);
try {
    $repo = new VerificationRepository();
    (new ReflectionProperty($repo,'guardDurationColumnExists'))->setValue($repo,true);
    $read = static fn(): array => $repo->findMonthlyDailyPosteStats(2026,11,10,7);
    $expected = [];
    foreach ([40,50,60] as $poste) $expected['7|'.$poste] = ['verification_frequency'=>'twice_daily'];
    $summary = static fn(array $rows): array => VerificationCoverage::month(2026,11,$expected,$rows,new DateTimeImmutable('2026-12-13'));
    $before = $db->query('SELECT * FROM verifications ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $rows = $read(); $days = $summary($rows)['dailyCoverage'];
    $check($days['2026-11-22']['postes_verifies_count']===2 && $days['2026-11-22']['pourcentage']===33, 'Four legacy 24h duplicates must cover one poste / two slots');
    $check($days['2026-11-22']['total_verifs']===4 && $days['2026-11-22']['non_conformes']===4, 'Raw history totals must remain unchanged');
    $check($days['2026-11-23']['postes_verifies_count']===4, 'Current explicit and legacy time-based slots changed');
    $check($days['2026-11-24']['postes_verifies_count']===1, 'Legacy poste with no remaining material must resolve');
    foreach ([10,25,28] as $day) $check($days[sprintf('2026-11-%02d',$day)]['postes_verifies_count']===0, 'Empty day or foreign station gained coverage');
    $check($repo->findAnnualDailyPosteStats(2026,10,7)===$rows, 'Annual and monthly mappings differ');
    $check($repo->findMonthlyDailyPosteStats(2026,11,20,7)===[], 'Station isolation bypassed');
    $check($db->query('SELECT * FROM verifications ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)===$before, 'Historical records were modified');
    // Old copied labels may still carry VSAV even when their type was already changed to VSSUAP.
    $db->exec('UPDATE postes SET type_vehicule_id=9 WHERE id=5');
    $check($read()===$rows, 'Legacy label still carrying an old type suffix did not resolve');
    $db->exec('UPDATE postes SET type_vehicule_id=8 WHERE id=5');
    $db->exec('UPDATE controles SET actif=0 WHERE id=2');
    $check($summary($read())['dailyCoverage']['2026-11-22']['postes_verifies_count']===0, 'Inactive target gained coverage');
    $db->exec('UPDATE controles SET actif=1 WHERE id=2');
    // Two current conducteurs are ambiguous: never choose arbitrarily.
    $db->exec("INSERT INTO postes VALUES (51,10,9,'CD_2','Conducteur VSSUAP',0)");
    $db->exec('INSERT INTO controles VALUES (4,10,7,51,1)');
    $check($summary($read())['dailyCoverage']['2026-11-22']['postes_verifies_count']===0, 'Ambiguous role guessed');
    // Existing copy-lineage ambiguity must not be bypassed by the name fallback.
    $db->exec("UPDATE postes SET code='P9_5' WHERE id=50");
    $db->exec("UPDATE postes SET code='P9_5_1', nom='Autre poste' WHERE id=51");
    $check($summary($read())['dailyCoverage']['2026-11-22']['postes_verifies_count']===0, 'Ambiguous lineage bypassed by role name');
    echo "OK: legacy 24h duplicates cover 2/6, raw counts unchanged, current guards preserved, empty days, unique names only, ambiguous lineage, station isolation and annual parity\n";
} finally { $property->setValue(null,$previous); }
