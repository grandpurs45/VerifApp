<?php
declare(strict_types=1);
$appVersion = \App\Core\AppVersion::current();
$projectPageTitle = 'Les modules VerifApp';
$projectDescription = 'Les modules de VerifApp : verifications terrain, anomalies, pharmacie et suivi multi-casernes.';
require __DIR__.'/partials/project_header.php';
?>
<main id="main-content" class="project-width">
    <header class="project-detail-heading"><p class="project-eyebrow">Le projet en d&eacute;tail</p><h1>Les modules VerifApp</h1><p>Un m&ecirc;me suivi pour le mat&eacute;riel des engins, les anomalies et les articles de pharmacie. Les acc&egrave;s et les donn&eacute;es sont organis&eacute;s par caserne.</p></header>
    <div class="project-detail-grid">
        <?php foreach ([
            ['clipboard-check','V&eacute;rifications terrain',[
                'Acc&egrave;s par QR caserne ou QR engin, checklists par poste et par zone.',
                'Identit&eacute; et garde de 24 h, 12 h jour ou 12 h nuit avant la saisie du mat&eacute;riel.',
                'Pr&eacute;sence, fonctionnement, mesures et curseurs tactiles avec seuils de conformit&eacute;.',
                'Progression, reprise de brouillon et protection contre les envois multiples.',
            ]],
            ['wrench','Anomalies et traitement',[
                'Cr&eacute;ation &agrave; partir des contr&ocirc;les non conformes et regroupement des nouvelles occurrences.',
                'Priorit&eacute;, responsable et commentaire de suivi.',
                'Historique des traitements avec auteur et horodatage, r&eacute;ouvertures conserv&eacute;es.',
                'Notifications cibl&eacute;es par engin, utilisateur ou groupe, avec rappels configurables.',
            ]],
            ['pill','Pharmacie',[
                'Stock disponible, seuils d&rsquo;alerte et articles &agrave; surveiller.',
                'Sorties terrain par QR, historique et acquittement.',
                'Page de r&eacute;ception des commandes et mise &agrave; jour du stock.',
                'Inventaires mobiles et statistiques de consommation.',
            ]],
            ['chart-no-axes-combined','Couverture et historique',[
                'Planning quotidien des postes et des cr&eacute;neaux couverts.',
                'Fr&eacute;quence quotidienne ou matin et soir par engin.',
                'Vue annuelle, comparaison d&rsquo;ann&eacute;es et d&eacute;tail mensuel.',
                'Lien de statistiques en lecture seule par caserne, r&eacute;g&eacute;n&eacute;rable et d&eacute;sactivable.',
            ]],
            ['truck','Parc et mat&eacute;riel',[
                'Types d&rsquo;engins, indicatifs, postes, zones et sous-zones.',
                'Mat&eacute;riel et seuils configurables par engin.',
                'Changement de type sans dupliquer l&rsquo;engin, archivage des anciens postes.',
                'Activation des v&eacute;rifications et ordre des zones par glisser-d&eacute;poser.',
            ]],
            ['shield-check','Administration et exploitation',[
                'R&ocirc;les et permissions par caserne, groupes de notifications distincts.',
                'Audit des connexions et journal des ouvertures QR.',
                'Installation Docker ou locale, migrations et mise &agrave; jour script&eacute;e.',
                'Sauvegardes, restauration et guides d&rsquo;exploitation dans le d&eacute;p&ocirc;t.',
            ]],
        ] as [$icon,$title,$items]): ?>
            <section class="project-detail-module"><span class="module-icon"><img src="/assets/icons/<?= $icon ?>.svg" width="23" height="23" alt=""></span><h2><?= $title ?></h2><ul><?php foreach ($items as $item): ?><li><?= $item ?></li><?php endforeach; ?></ul></section>
        <?php endforeach; ?>
    </div>
    <div class="project-actions project-detail-back"><a class="project-button primary" href="/index.php?controller=home&amp;action=index#captures">Voir les aper&ccedil;us <img src="/assets/icons/arrow-right.svg" width="18" height="18" alt=""></a><a class="project-button secondary" href="https://github.com/grandpurs45/VerifApp#readme" target="_blank" rel="noopener noreferrer">Documentation du projet <img src="/assets/icons/arrow-up-right.svg" width="18" height="18" alt=""></a></div>
</main>
<?php require __DIR__.'/partials/project_footer.php'; ?>
