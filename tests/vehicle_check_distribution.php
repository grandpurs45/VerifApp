<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Core/Autoloader.php';
\App\Core\Autoloader::register();
$check = static function(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$vehicleId = 7; $caserneId = 10;
$postes = [
    ['id'=>1,'caserne_id'=>10,'nom'=>'Chef <test>'],
    ['id'=>2,'caserne_id'=>10,'nom'=>'Conducteur'],
    ['id'=>3,'caserne_id'=>10,'nom'=>'Equipier'],
    ['id'=>4,'caserne_id'=>10,'nom'=>'Ancien poste','archive'=>1],
    ['id'=>5,'caserne_id'=>20,'nom'=>'Autre caserne'],
];
$controles = [
    ['id'=>1,'vehicule_id'=>7,'caserne_id'=>10,'poste_id'=>1,'actif'=>1,'valeur_attendue'=>10,'type_saisie'=>'quantite'],
    ['id'=>2,'vehicule_id'=>7,'caserne_id'=>10,'poste_id'=>1,'actif'=>1,'type_saisie'=>'curseur'],
    ['id'=>3,'vehicule_id'=>7,'caserne_id'=>10,'poste_id'=>1,'actif'=>0],
    ['id'=>4,'vehicule_id'=>7,'caserne_id'=>10,'poste_id'=>2,'actif'=>1],
    ['id'=>5,'vehicule_id'=>7,'caserne_id'=>10,'poste_id'=>4,'actif'=>1],
    ['id'=>6,'vehicule_id'=>7,'caserne_id'=>10,'poste_id'=>0,'actif'=>1],
    ['id'=>7,'vehicule_id'=>8,'caserne_id'=>10,'poste_id'=>1,'actif'=>1],
    ['id'=>8,'vehicule_id'=>7,'caserne_id'=>20,'poste_id'=>1,'actif'=>1],
];
$controles[] = $controles[0];
$snapshot = [$postes,$controles];
$distribution = \App\Core\VehicleCheckDistribution::build($postes,$controles,$vehicleId,$caserneId);
$check($distribution['active']===5 && $distribution['inactive']===1, 'Wrong totals, physical quantity counted or duplicate counted');
$check($distribution['rows'][0]['active']===2 && $distribution['rows'][0]['inactive']===1, 'Wrong per-poste counts');
$check($distribution['rows'][2]['active']===0, 'Empty poste omitted');
$check($distribution['rows'][3]['outside'] && $distribution['rows'][4]['outside'], 'Invalid or archived assignments hidden');
$check(!in_array('Autre caserne',array_column($distribution['rows'],'name'),true), 'Foreign poste leaked');
$check([$postes,$controles]===$snapshot, 'Inputs changed');
ob_start(); require dirname(__DIR__).'/public/views/partials/vehicle_check_distribution.php'; $html = ob_get_clean();
$check(str_contains($html,'Chef &lt;test&gt;') && !str_contains($html,'Chef <test>'), 'Poste name not escaped');
$check(!str_contains($html,'<form') && !str_contains($html,'<input'), 'Read-only summary contains mutating controls');
$postes=[]; $controles=[];
$check(\App\Core\VehicleCheckDistribution::build([],[],7,10)===['rows'=>[],'active'=>0,'inactive'=>0], 'Empty distribution broken');
ob_start(); require dirname(__DIR__).'/public/views/partials/vehicle_check_distribution.php'; $emptyHtml=ob_get_clean();
$check(str_contains($emptyHtml,'Aucun poste'), 'Empty state missing');
foreach (['manager_vehicle_summary.php','manager_vehicle_detail.php'] as $view) $check(str_contains(file_get_contents(dirname(__DIR__).'/public/views/'.$view), "'/partials/vehicle_check_distribution.php'"), 'Distribution missing from vehicle view');
echo "OK: per-poste active/inactive lines, quantities not summed, zero postes, scope, duplicates, invalid assignments, escaping and read-only views\n";
