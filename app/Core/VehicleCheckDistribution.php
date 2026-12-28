<?php
declare(strict_types=1);

namespace App\Core;

final class VehicleCheckDistribution
{
    public static function build(array $postes, array $controls, int $vehicleId, int $caserneId): array
    {
        $rows = [];
        foreach ($postes as $poste) {
            $id = (int) ($poste['id'] ?? 0);
            if ($id <= 0 || (int) ($poste['caserne_id'] ?? 0) !== $caserneId || !empty($poste['archive'])) continue;
            $rows[$id] = ['name'=>(string) ($poste['nom'] ?? ''), 'active'=>0, 'inactive'=>0, 'outside'=>false];
        }
        $seen = [];
        foreach ($controls as $control) {
            $id = (int) ($control['id'] ?? 0);
            if ($id <= 0 || isset($seen[$id]) || (int) ($control['vehicule_id'] ?? 0) !== $vehicleId
                || (int) ($control['caserne_id'] ?? 0) !== $caserneId) continue;
            $seen[$id] = true;
            $posteId = (int) ($control['poste_id'] ?? 0);
            if (!isset($rows[$posteId])) {
                $rows[$posteId] = ['name'=>'Poste hors configuration'.($posteId > 0 ? ' (#'.$posteId.')' : ''),
                    'active'=>0, 'inactive'=>0, 'outside'=>true];
            }
            // Count checklist lines, not the expected quantity of physical items.
            $field = (int) ($control['actif'] ?? 0) === 1 ? 'active' : 'inactive';
            $rows[$posteId][$field]++;
        }
        return ['rows'=>array_values($rows), 'active'=>array_sum(array_column($rows, 'active')),
            'inactive'=>array_sum(array_column($rows, 'inactive'))];
    }
}
