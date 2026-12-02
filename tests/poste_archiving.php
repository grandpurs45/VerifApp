<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Database;
use App\Repositories\PosteRepository;
use App\Repositories\VehicleRepository;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Core/Autoloader.php';
Autoloader::register();
$check = static function(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec('CREATE TABLE type_vehicules (id INT PRIMARY KEY, caserne_id INT, nom TEXT)');
$db->exec('CREATE TABLE vehicules (id INT PRIMARY KEY, caserne_id INT, nom TEXT, type_vehicule_id INT)');
$db->exec('CREATE TABLE postes (id INTEGER PRIMARY KEY AUTOINCREMENT, caserne_id INT, nom TEXT, code TEXT, type_vehicule_id INT, archive INT NOT NULL DEFAULT 0)');
$db->exec('CREATE TABLE controles (id INT, caserne_id INT, vehicule_id INT, poste_id INT REFERENCES postes(id), actif INT)');
$db->exec('CREATE TABLE verifications (id INT, caserne_id INT, vehicule_id INT, poste_id INT REFERENCES postes(id))');
$db->exec("INSERT INTO type_vehicules VALUES (9,10,'VSSUAP'),(10,20,'VSSUAP'),(11,10,'VSAV')");
$db->exec("INSERT INTO vehicules VALUES (1,10,'VSSUAP 007',9),(2,10,'VSSUAP 008',9),(3,20,'VSSUAP 009',10),(4,10,'VSAV 010',11)");
$db->exec("INSERT INTO postes (id,caserne_id,nom,code,type_vehicule_id) VALUES (1,10,'Chef VSAV','CA',9),(2,10,'Conducteur VSAV','CD',9),(3,10,'Equipier VSAV','EQ',9),(4,10,'Chef VSSUAP','P9_4',9),(5,10,'Conducteur VSSUAP','P9_5',9),(6,10,'Equipier VSSUAP','P9_6',9),(7,20,'Chef VSSUAP','CA',10),(8,10,'Chef VSAV','CA_VSAV',11)");
$db->exec('INSERT INTO controles VALUES (1,10,1,4,1),(2,10,1,5,0),(3,10,2,6,1),(4,20,3,7,1),(5,10,4,8,1)');
$db->exec('INSERT INTO verifications VALUES (1,10,1,1),(2,10,1,2),(3,10,1,3)');
$property = new ReflectionProperty(Database::class, 'connection');
$previous = $property->getValue(); $property->setValue(null, $db);
try {
    $repo = new PosteRepository();
    $check($repo->hasArchiveSchema(), 'Archive schema not detected');
    $history = $db->query('SELECT * FROM verifications')->fetchAll(PDO::FETCH_ASSOC);
    $controls = $db->query('SELECT * FROM controles')->fetchAll(PDO::FETCH_ASSOC);
    $check(count($repo->findByTypeIdDetailed(9,10)) === 6, 'Fixture must reproduce six postes');
    try { $repo->delete(1,10); throw new RuntimeException('Historical deletion allowed'); } catch (PDOException) {}
    foreach ([4,5,6,7,999] as $id) $check(!$repo->setArchived($id,10,true), 'Active, inactive, shared or foreign poste archived');
    foreach ([1,2,3] as $id) $check($repo->setArchived($id,10,true), 'History-only poste could not be archived');
    $ids = static fn(array $rows): array => array_map('intval',array_column($rows,'id'));
    $check($ids($repo->findByTypeIdDetailed(9,10)) === [4,5,6], 'Current type has archived postes');
    $check($ids($repo->findByVehicleId(1,10)) === [4,5,6], 'Vehicle selector has archived postes');
    $check(count($repo->findByTypeIdDetailed(9,10,true)) === 6, 'Archived records missing from management');
    $check(count($repo->findAll(10)) === 4 && count($repo->findAllDetailed(10)) === 4, 'Global selectors/counts include archived postes');
    $check(count($repo->findAll(10,true)) === 7, 'Historical filters lost archived postes');
    $check($repo->findByIdForVehicle(1,1,10) === null, 'Archived poste accessible from direct field URL');
    $check($repo->findById(1,10)['nom'] === 'Chef VSAV', 'Historical label lost');
    $check($repo->findById(1,20) === null, 'Foreign historical poste exposed');
    $check($history === $db->query('SELECT * FROM verifications')->fetchAll(PDO::FETCH_ASSOC), 'History rewritten');
    $check($controls === $db->query('SELECT * FROM controles')->fetchAll(PDO::FETCH_ASSOC), 'Materials rewritten');
    $check($repo->setArchived(1,10,true), 'Archiving not idempotent');
    $db->exec("CREATE TRIGGER fail_archive BEFORE UPDATE OF archive ON postes WHEN NEW.id=1 BEGIN SELECT RAISE(ABORT,'simulated failure'); END");
    try { $repo->setArchived(1,10,false); throw new RuntimeException('Expected SQL failure'); }
    catch (PDOException) { $check(!$db->inTransaction() && (int)$repo->findById(1,10)['archive'] === 1, 'Archive failure was not rolled back'); }
    $db->exec('DROP TRIGGER fail_archive');

    $renderPosteArchiveView = static function() use ($repo): string {
        $_SESSION=['manager_user'=>['role'=>'admin','caserne_id'=>10,'caserne_nom'=>'CENTRE TEST']];
        $_GET=['controller'=>'manager_assets','action'=>'type_detail'];
        $typeVehicule=['id'=>9,'nom'=>'VSSUAP'];
        $postes=$repo->findByTypeIdDetailed(9,10,true);
        $archivingAvailable=true;
        $flash=['success'=>'','error'=>''];
        ob_start(); require dirname(__DIR__).'/public/views/manager_type_detail.php'; return ob_get_clean();
    };
    $html=$renderPosteArchiveView();
    $check(substr_count($html,'data-poste-name=') === 3 && str_contains($html,'Postes archives (3)'), 'Management must separate three current and three archived postes');
    $check(str_contains($html,'name="archive" value="1"') && str_contains($html,'name="archive" value="0"'), 'Archive/restore controls missing');
    $check($repo->setArchived(1,10,false) && $repo->findByIdForVehicle(1,1,10) !== null, 'Restore failed');
    $check($repo->setArchived(1,10,true), 'Could not archive again');

    // A type change must not reuse a historical archived target with an identical name.
    $db->exec("INSERT INTO postes (id,caserne_id,nom,code,type_vehicule_id,archive) VALUES (9,10,'Chef VSSUAP','OLD_CA',9,1)");
    $check((new VehicleRepository())->updateIdentity(4,'VSSUAP 010',9,10), 'Conversion with archived candidates failed');
    $check((int)$db->query('SELECT poste_id FROM controles WHERE id=5')->fetchColumn() === 4, 'Conversion reused an archived target');

    $db->exec('ALTER TABLE postes DROP COLUMN archive');
    $legacy = new PosteRepository();
    $check(!$legacy->hasArchiveSchema() && !$legacy->setArchived(1,10,true), 'Missing migration was not handled safely');
    $check(count($legacy->findByTypeIdDetailed(9,10)) === 7, 'Legacy read failed before migration');
    echo "OK: 6 to 3 current postes, history preservation, inactive/shared material guard, isolation, restore, rollback, migration fallback and conversion targets\n";
} finally { $property->setValue(null, $previous); }
