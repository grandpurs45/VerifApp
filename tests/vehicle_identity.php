<?php

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Database;
use App\Repositories\VehicleRepository;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/Core/Autoloader.php';
Autoloader::register();
$check = static function (bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
};
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE type_vehicules (id INT PRIMARY KEY, caserne_id INT, nom TEXT)');
$db->exec('CREATE TABLE vehicules (id INT PRIMARY KEY, caserne_id INT, nom TEXT, type_vehicule_id INT, actif INT, verification_active INT, verification_frequency TEXT, UNIQUE(caserne_id,type_vehicule_id,nom))');
$db->exec('CREATE TABLE postes (id INTEGER PRIMARY KEY AUTOINCREMENT, caserne_id INT, nom TEXT, code TEXT, type_vehicule_id INT, UNIQUE(caserne_id,code))');
$db->exec('CREATE TABLE controles (id INT PRIMARY KEY, caserne_id INT, vehicule_id INT, poste_id INT, zone_id INT, actif INT, type_saisie TEXT, seuil_min INT)');
$db->exec('CREATE TABLE zones (id INT, vehicule_id INT, nom TEXT)');
$db->exec('CREATE TABLE verifications (id INT, vehicule_id INT, poste_id INT)');
$db->exec('CREATE TABLE app_settings (cle TEXT, valeur TEXT)');
$db->exec("INSERT INTO type_vehicules VALUES (1,10,'VSAV'),(2,10,'FPT'),(3,20,'VSR')");
$db->exec("INSERT INTO vehicules VALUES (1,10,'VSAV 75',1,1,1,'twice_daily'),(2,10,'VSAV 76',1,0,0,'daily'),(3,20,'VSR 5',3,1,1,'daily'),(4,10,'FPT 9',2,1,1,'daily')");
$db->exec("INSERT INTO postes VALUES (1,10,'Conducteur','COND_VSAV',1),(2,10,'Equipier','EQ_VSAV',1),(3,10,'Conducteur','COND_FPT',2),(4,20,'Equipier','EQ_VSR',3),(5,10,'Autre','P2_2',1)");
$db->exec("INSERT INTO controles VALUES (1,10,1,1,1,1,'curseur',50),(2,10,1,2,1,0,'mesure',20),(3,10,2,1,2,1,'statut',NULL),(4,20,3,4,3,1,'statut',NULL)");
$db->exec("INSERT INTO zones VALUES (1,1,'Cellule'),(2,2,'Cabine'),(3,3,'Coffre')");
$db->exec('INSERT INTO verifications VALUES (1,1,1),(2,1,2)');
$db->exec("INSERT INTO app_settings VALUES ('qr_vehicle_10_1','unchanged-token')");
$property = new ReflectionProperty(Database::class, 'connection');
$previous = $property->getValue();
$property->setValue(null, $db);
try {
    $repo = new VehicleRepository();
    $snapshot = static function () use ($db): array {
        $data = [];
        foreach (['vehicules','postes','controles','zones','verifications','app_settings'] as $table) {
            $data[$table] = $db->query('SELECT * FROM ' . $table)->fetchAll(PDO::FETCH_ASSOC);
        }
        return $data;
    };
    $before = $snapshot();
    $check(!$repo->updateIdentity(1,'VSR 75',3,10),'Cross-station type accepted');
    $check(!$repo->updateIdentity(3,'FPT 75',2,10),'Cross-station vehicle accepted');
    $check(!$repo->updateIdentity(1,'FPT 9',2,10),'Duplicate identity accepted');
    $check(!$repo->updateIdentity(999,'FPT 75',2,10),'Unknown vehicle accepted');
    $check($snapshot() === $before,'Rejected change altered data');
    $db->exec("CREATE TRIGGER fail_identity BEFORE UPDATE ON vehicules WHEN NEW.id=1 BEGIN SELECT RAISE(ABORT,'simulated failure'); END");
    try {
        $repo->updateIdentity(1,'FPT 75',2,10);
        throw new RuntimeException('Expected SQL failure');
    } catch (PDOException) {
        $check(!$db->inTransaction() && $snapshot() === $before,'Failed change was not rolled back');
    }
    $db->exec('DROP TRIGGER fail_identity');
    $check($repo->updateIdentity(1,'FPT 75',2,10),'Identity update failed');
    $after = $snapshot();
    $check(count($after['vehicules']) === 4 && $after['vehicules'][0]['id'] === 1,'Vehicle duplicated');
    $check($after['vehicules'][0]['nom'] === 'FPT 75' && (int)$after['vehicules'][0]['type_vehicule_id'] === 2,'Wrong identity');
    foreach (['actif','verification_active','verification_frequency'] as $field) {
        $check($after['vehicules'][0][$field] === $before['vehicules'][0][$field],'Verification settings overwritten');
    }
    $check((int)$after['controles'][0]['poste_id'] === 3,'Existing target poste not reused');
    $newPoste = $db->query("SELECT * FROM postes WHERE type_vehicule_id=2 AND nom='Equipier'")->fetch(PDO::FETCH_ASSOC);
    $check($newPoste && (int)$newPoste['caserne_id'] === 10 && $newPoste['code'] === 'P2_2_1','Missing poste not safely copied');
    $check((int)$after['controles'][1]['poste_id'] === (int)$newPoste['id'],'Inactive control not remapped');
    foreach (['zones','verifications','app_settings'] as $table) $check($after[$table] === $before[$table],'History/QR/zones changed');
    foreach ([2,3] as $index) $check($after['controles'][$index] === $before['controles'][$index],'Another vehicle changed');
    foreach (['id','vehicule_id','zone_id','actif','type_saisie','seuil_min'] as $field) {
        $check($after['controles'][0][$field] === $before['controles'][0][$field],'Material configuration changed');
    }
    $posteCount = count($after['postes']);
    $check($repo->updateIdentity(1,'FPT 80',2,10),'Indicatif-only update failed');
    $check(count($snapshot()['postes']) === $posteCount,'Indicatif-only update created postes');
    $db->exec("INSERT INTO type_vehicules VALUES (4,10,'VSSUAP')");
    $db->exec("INSERT INTO vehicules VALUES (10,10,'VSAV 007',1,1,1,'daily'),(20,10,'VSSUAP 008',4,1,1,'daily'),(21,10,'VSSUAP 009',4,1,1,'daily')");
    $db->exec("INSERT INTO postes VALUES (10,10,'Chef d agres VSAV','CHEF_VSAV',1),(11,10,'Conducteur VSAV','CONDUCTEUR_VSAV',1),(12,10,'Equipier VSAV','EQUIPIER_VSAV',1),(13,10,'Chef d agres VSSUAP','CHEF_VSSUAP',4),(14,10,'Conducteur VSSUAP','CONDUCTEUR_VSSUAP',4),(20,10,'Conducteur VSAV','P4_11',4)");
    $db->exec("INSERT INTO controles VALUES (100,10,10,10,1,1,'statut',NULL),(101,10,10,11,1,1,'statut',NULL),(102,10,10,12,1,1,'statut',NULL),(200,10,20,20,1,1,'statut',NULL),(201,10,21,20,1,1,'statut',NULL)");
    $db->exec('INSERT INTO verifications VALUES (100,10,10),(200,20,20)');
    $check($repo->updateIdentity(10,'VSSUAP 007',4,10),'Typed-role change failed');
    $roles=$db->query('SELECT c.id,p.id AS poste_id,p.nom FROM controles c JOIN postes p ON p.id=c.poste_id WHERE c.vehicule_id=10 ORDER BY c.id')->fetchAll(PDO::FETCH_ASSOC);
    $check((int)$roles[0]['poste_id']===13 && (int)$roles[1]['poste_id']===14,'Existing VSSUAP roles were not reused');
    $check($roles[2]['nom']==='Equipier VSSUAP','Copied poste retained the VSAV suffix');
    $check($db->query('SELECT poste_id FROM verifications WHERE id=100')->fetchColumn()==10,'Historical role was rewritten');
    $check($repo->updateIdentity(20,'VSSUAP 008',4,10),'Already-converted vehicle repair failed');
    $check($db->query('SELECT poste_id FROM controles WHERE id=200')->fetchColumn()==14,'Legacy copied role was not repaired');
    $check($db->query('SELECT poste_id FROM controles WHERE id=201')->fetchColumn()==20,'Repair modified another vehicle');
    $check($db->query('SELECT poste_id FROM verifications WHERE id=200')->fetchColumn()==20,'Repair changed historical verifications');
    $check($db->query('SELECT nom FROM postes WHERE id=20')->fetchColumn()==='Conducteur VSAV','Repair renamed a shared or historical poste');
    $count=(int)$db->query('SELECT COUNT(*) FROM postes')->fetchColumn();
    $check($repo->updateIdentity(20,'VSSUAP 008',4,10),'Repair was not idempotent');
    $check((int)$db->query('SELECT COUNT(*) FROM postes')->fetchColumn()===$count,'Repeated repair created duplicate postes');
    // The general vehicle form must remap materials too, not just its dedicated identity form.
    $db->exec("INSERT INTO vehicules VALUES (30,10,'VSAV 030',1,1,1,'daily')");
    $db->exec("INSERT INTO controles VALUES (300,10,30,10,1,1,'statut',NULL),(301,10,30,11,1,0,'curseur',50),(302,10,30,12,1,1,'mesure',20)");
    $db->exec('INSERT INTO verifications VALUES (300,30,11)');
    $before=$snapshot();
    $check(!$repo->update(30,'VSR 030',3,false,10,false,'twice_daily'),'General update accepted a foreign type');
    $check(!$repo->update(3,'VSSUAP 030',4,false,10,false,'daily'),'General update accepted a foreign vehicle');
    $check($snapshot()===$before,'Rejected general update altered materials');
    $db->exec("CREATE TRIGGER fail_settings BEFORE UPDATE OF actif ON vehicules WHEN NEW.id=30 BEGIN SELECT RAISE(ABORT,'simulated settings failure'); END");
    try {
        $repo->update(30,'VSSUAP 030',4,false,10,false,'twice_daily');
        throw new RuntimeException('Expected general update failure');
    } catch (PDOException) {
        $check(!$db->inTransaction()&&$snapshot()===$before,'Settings failure did not roll back identity and materials');
    }
    $db->exec('DROP TRIGGER fail_settings');
    $check($repo->update(30,'VSSUAP 030',4,false,10,false,'twice_daily'),'General type update failed');
    $rows=$db->query('SELECT c.id,c.actif,c.type_saisie,c.seuil_min,p.nom,p.type_vehicule_id FROM controles c JOIN postes p ON p.id=c.poste_id WHERE c.vehicule_id=30 ORDER BY c.id')->fetchAll(PDO::FETCH_ASSOC);
    $check(count($rows)===3,'General update lost materials');
    foreach($rows as $row) $check((int)$row['type_vehicule_id']===4&&!str_contains($row['nom'],'VSAV'),'Inventory material retained its old role');
    $check((int)$rows[1]['actif']===0&&$rows[1]['type_saisie']==='curseur'&&(int)$rows[1]['seuil_min']===50,'General update changed material configuration');
    $vehicle=$db->query('SELECT * FROM vehicules WHERE id=30')->fetch(PDO::FETCH_ASSOC);
    $check((int)$vehicle['actif']===0&&(int)$vehicle['verification_active']===0&&$vehicle['verification_frequency']==='twice_daily','Vehicle settings not saved');
    $after=$snapshot();
    foreach(['zones','verifications','app_settings'] as $table) $check($after[$table]===$before[$table],'General update changed history, zones or QR');
    $check($db->query('SELECT poste_id FROM controles WHERE id=201')->fetchColumn()==20,'General update modified another vehicle');
    $check($repo->update(21,'VSSUAP 009',4,true,10,true,'daily'),'General form legacy repair failed');
    $check($db->query('SELECT poste_id FROM controles WHERE id=201')->fetchColumn()==14,'General form did not repair previously converted materials');
    $count=(int)$db->query('SELECT COUNT(*) FROM postes')->fetchColumn();
    $check($repo->update(21,'VSSUAP 009',4,true,10,true,'daily'),'General repair repeat failed');
    $check((int)$db->query('SELECT COUNT(*) FROM postes')->fetchColumn()===$count,'General repair duplicated roles');
    echo "OK: both vehicle forms remap materials, settings rollback, rename, legacy repair, idempotence, caserne scope, history and QR preservation\n";
} finally {
    $property->setValue(null, $previous);
}
