<?php
declare(strict_types=1);
namespace App\Repositories {
    final class UserRepository {
        public function findAllActiveForCaserne($caserne): array {
            if ($caserne !== 10) throw new \RuntimeException('Unscoped assignee query');
            return [['id'=>7,'nom'=>'Agent test'],['id'=>8,'nom'=>'Autre responsable']];
        }
    }
    final class AnomalyRepository {
        public function findAll($filters,$caserne): array {
            if ($caserne !== 10) throw new \RuntimeException('Unscoped anomaly query');
            return ($filters['id'] ?? 0) === 12 ? [['id'=>12,'vehicule_nom'=>'VSSUAP 007','poste_nom'=>'Conducteur','controle_libelle'=>'Radio','controle_zone'=>'Cabine','assigne_nom'=>'Agent test']] : [];
        }
        public function updateStatus(...$args): bool { $GLOBALS['updates'][]=$args; return true; }
    }
    final class NotificationRepository {
        public function isAvailable(): bool { return false; }
        public function createForCaserneEvent(...$args): void { $GLOBALS['notifications'][]=$args; }
    }
    final class AppSettingRepository { public function isAvailable(): bool { return false; } }
    final class RoleRepository { public function isAvailable(): bool { return false; } }
    final class CaserneRepository { public function findByUserId($id): array { return []; } }
}
namespace {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
    require dirname(__DIR__).'/app/Core/Autoloader.php'; \App\Core\Autoloader::register();
    $check=static function(bool $ok,string $message): void { if (!$ok) throw new \RuntimeException($message); };
    if (!isset($argv[1])) {
        foreach (['resolve','missing_status','normal','assign_only','no_actor','no_station','invalid_actor','foreign_anomaly','invalid_priority'] as $case) {
            $process=proc_open([PHP_BINARY,__FILE__,$case],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); $code=proc_close($process);
            $check($code===0 && $err==='' && trim($out)==='OK '.$case, 'Controller regression: '.$case.' '.$out.$err);
        }
        $renderQuickResolveView=static function(bool $withHistory=false): string {
            $_SESSION=['manager_user'=>['id'=>7,'role'=>'admin','caserne_id'=>10,'caserne_nom'=>'CENTRE TEST']];
            $_GET=['controller'=>'anomalies','action'=>'index'];
            $anomaliesAvailable=true; $occurrencesByAnomaly=[]; $vehicles=[]; $postes=[];
            $treatmentHistoryAvailable=true;
            $treatmentsByAnomaly=$withHistory ? [14=>[
                ['actor_name'=>'Editeur','created_at'=>'2026-12-04 12:07:00','old_status'=>'resolue','new_status'=>'resolue','old_priority'=>'haute','new_priority'=>'haute','old_assignee_id'=>8,'new_assignee_id'=>8,'new_assignee_name'=>'Autre responsable','commentaire'=>'Commentaire corrige'],
                ['actor_name'=>'Agent <Audit>','created_at'=>'2026-12-04 12:03:04','old_status'=>'ouverte','new_status'=>'resolue','old_priority'=>'moyenne','new_priority'=>'haute','old_assignee_id'=>null,'new_assignee_id'=>8,'new_assignee_name'=>'Autre responsable','commentaire'=>'Remplace <test>'],
            ]] : [];
            $assignableUsers=[['id'=>7,'nom'=>'Agent test'],['id'=>8,'nom'=>'Autre responsable']];
            $returnQuery='controller=anomalies&action=index&statut=actives';
            $filters=array_fill_keys(['statut','priorite','vehicule_id','poste_id','date_from','date_to','assigne_a'],'');
            $anomalies=[];
            foreach (['ouverte','en_cours','resolue','cloturee'] as $index=>$status) $anomalies[]=[
                'id'=>12+$index,'verification_id'=>42,'vehicule_nom'=>'VSSUAP 007','poste_nom'=>'Conducteur',
                'controle_libelle'=>'Radio','controle_zone'=>'Cabine','statut'=>$status,'priorite'=>'moyenne',
                'assigne_a'=>$index===0?null:8,'assigne_nom'=>$index===0?null:'Autre responsable',
                'date_creation'=>'2026-12-04 08:00:00','commentaire'=>'Radio remplacee',
            ];
            ob_start(); require dirname(__DIR__).'/public/views/anomalies_compact.php'; return ob_get_clean();
        };
        set_error_handler(static function(int $severity,string $message,string $file,int $line): never { throw new \ErrorException($message,0,$severity,$file,$line); });
        $html=$renderQuickResolveView();
        $check(substr_count($html,'name="assign_and_resolve"')===2,'Shortcut must appear only for active anomalies');
        $check(str_contains($html,'Assigner et r&eacute;soudre') && str_contains($html,'name="commentaire"'),'Missing shortcut label or treatment comment');
        $historyHtml=$renderQuickResolveView(true);
        $check(str_contains($historyHtml,'par Agent &lt;Audit&gt;') && !str_contains($historyHtml,'par Editeur'),'Last editor confused with resolving actor');
        $check(str_contains($historyHtml,'04/12/2026 12:03:04') && str_contains($historyHtml,'Auteur non enregistre'),'Closure time or legacy fallback missing');
        $check(str_contains($historyHtml,'Remplace &lt;test&gt;') && !str_contains($historyHtml,'<Audit>'),'Unescaped audit data');
        restore_error_handler();
        echo "OK: assign-and-resolve controller, assignee/status overrides, comment/priority preservation, one notification, scope validation, normal actions and active-only view\n";
        exit;
    }
    $case=$argv[1]; $GLOBALS['updates']=[]; $GLOBALS['notifications']=[];
    $_SERVER['REQUEST_METHOD']='POST';
    $_SESSION=['manager_user'=>['id'=>$case==='no_actor'?0:($case==='invalid_actor'?77:7),'caserne_id'=>$case==='no_station'?0:10,'nom'=>'Agent test']];
    $_POST=['anomaly_id'=>$case==='foreign_anomaly'?99:12,'statut'=>'ouverte','priorite'=>$case==='invalid_priority'?'invalid':'haute','commentaire'=>'  Radio remplacee  ','assigne_a'=>'8','assign_and_resolve'=>'1','return_query'=>'controller=anomalies&action=index&statut=actives'];
    if ($case==='missing_status') unset($_POST['statut']);
    if (in_array($case,['normal','assign_only'],true)) unset($_POST['assign_and_resolve']);
    if ($case==='assign_only') $_POST['assign_to_me']='1';
    register_shutdown_function(static function() use($case,$check): void {
        $success=in_array($case,['resolve','missing_status','normal','assign_only'],true);
        $check(error_get_last()===null,'PHP error in controller');
        $check(count($GLOBALS['updates'])===($success?1:0) && count($GLOBALS['notifications'])===($success?1:0),'Unexpected update/notification count');
        if ($success) {
            $status=in_array($case,['resolve','missing_status'],true)?'resolue':'ouverte';
            $assignee=$case==='normal'?8:7;
            $check($GLOBALS['updates'][0]===[12,$status,'haute','Radio remplacee',$assignee,10,7,'Agent test'],'Incorrect update payload or missing audit actor');
            $notification=$GLOBALS['notifications'][0];
            $check($notification[0]===10 && $notification[1]==='anomaly.updated' && $notification[5]===7 && $notification[8]===[$assignee],'Notification scope/recipient changed');
            $check($notification[7]['status']===$status && $notification[7]['anomalies'][0]['comment']==='Radio remplacee','Notification lost resolution details');
        }
        echo 'OK '.$case.PHP_EOL;
    });
    (new \App\Controllers\AnomalyController())->update();
}
