<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/Core/Autoloader.php';\App\Core\Autoloader::register();
$renderTwoStep=static function(bool $authenticated=false,bool $draft=true,bool $sticky=true):string{
 $_SESSION=$authenticated?['field_user'=>['id'=>7,'nom'=>'Agent Test']]:[];$_GET=[];
 $vehicle=['id'=>1,'nom'=>'VSSUAP 007'];$poste=['id'=>2,'nom'=>'Conducteur'];$caserneId=10;
 $terrainStickyProgressEnabled=$sticky;$terrainDraftEnabled=$draft;$terrainMobileDensity='normal';$fromVehicleQr=true;
 $controles=[
  ['id'=>1,'zone'=>'Cabine','libelle'=>'Radio','type_saisie'=>'statut'],
  ['id'=>2,'zone'=>'Cabine','libelle'=>'Gants','type_saisie'=>'quantite','valeur_attendue'=>3],
  ['id'=>3,'zone'=>'Cellule','libelle'=>'Niveau','type_saisie'=>'mesure','unite'=>'L','seuil_min'=>5,'seuil_max'=>20],
  ['id'=>4,'zone'=>'Cellule','libelle'=>'Bouteille O2','type_saisie'=>'curseur','unite'=>'bars','seuil_min'=>50,'seuil_max'=>200,'curseur_min'=>0,'curseur_max'=>300,'curseur_pas'=>10],
 ];
 ob_start();require dirname(__DIR__).'/public/views/controles.php';return ob_get_clean();
};
set_error_handler(static function(int $severity,string $message,string $file,int $line):never{throw new ErrorException($message,0,$severity,$file,$line);});
foreach([false,true] as $authenticated){
 $html=$renderTwoStep($authenticated);$dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$dom->loadHTML($html);libxml_clear_errors();libxml_use_internal_errors($previous);$xpath=new DOMXPath($dom);
 if($xpath->query('//*[@id="checklistStep" and @disabled and @hidden]')->length!==1)throw new RuntimeException('Checklist initially accessible');
 if($xpath->query('//input[@name="garde_type"]')->length!==3||$xpath->query('//input[@name="garde_type" and @checked]')->length!==0)throw new RuntimeException('Missing guard choices or implicit default');
 if($xpath->query('//button[@id="startChecklist" and @type="button"]')->length!==1)throw new RuntimeException('Continue submits the final form');
 $keys=$xpath->query('//input[@name="_submission_key"]');if($keys->length!==1||!preg_match('/^[a-f0-9]{64}$/D',$keys->item(0)->getAttribute('value')))throw new RuntimeException('Submission token missing or duplicated');
 if(($xpath->query('//input[@name="agent" and @required]')->length===1)===$authenticated)throw new RuntimeException('Existing authenticated identity handling changed');
}
restore_error_handler();
echo "OK: identity first, explicit 24h/day/night guard choices, disabled checklist, non-submitting Continue, single anti-replay key and authenticated identity\n";
