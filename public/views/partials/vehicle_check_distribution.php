<?php
declare(strict_types=1);
$checkDistribution = \App\Core\VehicleCheckDistribution::build($postes, $controles, $vehicleId, $caserneId);
?>
<section class="bg-white rounded-lg shadow p-4 md:p-6" aria-labelledby="vehicle-check-distribution-title">
    <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
        <h2 id="vehicle-check-distribution-title" class="text-lg font-bold text-slate-900">R&eacute;partition des mat&eacute;riels par poste</h2>
        <span class="text-sm text-slate-600"><?= $checkDistribution['active'] ?> mat&eacute;riel(s) &agrave; v&eacute;rifier</span>
    </div>
    <?php if ($checkDistribution['rows'] === []): ?>
        <p class="text-sm text-slate-500">Aucun poste configur&eacute; pour cet engin.</p>
    <?php else: ?>
        <table class="w-full text-sm" data-check-distribution>
            <thead class="border-b border-slate-200 text-slate-500">
                <tr><th scope="col" class="text-left py-2 pr-3 font-medium">Poste</th><th scope="col" class="text-right py-2 px-2 font-medium">&Agrave; v&eacute;rifier</th><th scope="col" class="text-right py-2 pl-2 font-medium">Inactifs</th></tr>
            </thead>
            <tbody>
                <?php foreach ($checkDistribution['rows'] as $distributionRow): ?>
                    <tr class="border-b border-slate-100 <?= $distributionRow['outside'] ? 'bg-amber-50' : '' ?>">
                        <th scope="row" class="text-left py-3 pr-3 font-medium text-slate-800" style="overflow-wrap:anywhere"><?= htmlspecialchars($distributionRow['name'], ENT_QUOTES, 'UTF-8') ?></th>
                        <td class="text-right py-3 px-2 font-bold text-slate-900"><?= $distributionRow['active'] ?></td>
                        <td class="text-right py-3 pl-2 text-slate-500"><?= $distributionRow['inactive'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th scope="row" class="text-left pt-3 pr-3">Total</th><td class="text-right pt-3 px-2 font-bold"><?= $checkDistribution['active'] ?></td><td class="text-right pt-3 pl-2 text-slate-500"><?= $checkDistribution['inactive'] ?></td></tr></tfoot>
        </table>
    <?php endif; ?>
    <p class="mt-3 text-xs text-slate-500">Une ligne de mat&eacute;riel = un contr&ocirc;le, sans cumul des quantit&eacute;s attendues.</p>
</section>
