<?php
declare(strict_types=1);
namespace App\Repositories {
 final class VehicleRepository {public function findById(...$args):array{return ['id'=>1,'actif'=>1,'verification_active'=>1];}}
 final class PosteRepository {public function findByIdForVehicle(...$args):array{return ['id'=>2];}}
 final class ControleRepository {public function findByVehicleAndPosteId(...$args):array{return [['id'=>1,'type_saisie'=>'statut']];}}
 final class VerificationRepository {
  public function createWithLines(...$args):int{$GLOBALS['capturedGuard']=$args;return 42;}
  public function wasSubmissionReplayed():bool{return true;}
  public function getLastAnomalyReports():array{throw new \RuntimeException('Replay sent notifications');}
 }
}
namespace {
 if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
 require dirname(__DIR__).'/app/Core/Autoloader.php';\App\Core\Autoloader::register();
 $cases=['24h','12h_jour','12h_nuit','missing','invalid','blank_agent'];
 if(!isset($argv[1])){
  foreach($cases as $case){$p=proc_open([PHP_BINARY,__FILE__,$case],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($p);if($code!==0||$err!==''||trim($out)!=='OK '.$case){fwrite(STDERR,$out.$err);exit(1);}}
  echo "OK: guard choice required on server, explicit day/night, 24h, spoofed duration ignored, identity required and replay short circuit\n";exit;
 }
 $case=$argv[1];$capturedGuard=null;$_SESSION=['field_caserne_id'=>10];$_SERVER['REQUEST_METHOD']='POST';
 $_POST=['vehicle_id'=>1,'poste_id'=>2,'agent'=>$case==='blank_agent'?'  ':'Agent test','garde_type'=>$case,'garde_duree_heures'=>'24','resultats'=>['1'=>'ok'],'_submission_key'=>str_repeat('a',64)];
 if($case==='missing')unset($_POST['garde_type']);
 register_shutdown_function(static function()use($case):void{
  $args=$GLOBALS['capturedGuard'];$valid=in_array($case,['24h','12h_jour','12h_nuit'],true);
  if(($args!==null)!==$valid||error_get_last()!==null){fwrite(STDERR,'Unexpected accepted guard/identity');exit(1);}
  if($valid&&($args[5]!==($case==='24h'?24:12)||$args[9]!==(['12h_jour'=>'jour','12h_nuit'=>'nuit'][$case]??null))){fwrite(STDERR,'Wrong stored guard');exit(1);}
  echo 'OK '.$case.PHP_EOL;
 });
 (new \App\Controllers\VerificationController())->store();
}
