<?php
declare(strict_types=1);
$appVersion = \App\Core\AppVersion::current();
$projectPageTitle = 'VerifApp - Verifications et pharmacie en caserne';
$projectDescription = 'VerifApp, le projet open source pour les verifications d engins, le suivi des anomalies et la pharmacie en caserne.';
require __DIR__.'/partials/project_header.php';
?>
<main id="main-content">
    <section class="project-hero" aria-labelledby="project-title">
        <div class="hero-scene" aria-hidden="true"><img src="/assets/showcase/hero.png" width="1200" height="900" fetchpriority="high" alt=""></div>
        <div class="hero-copy project-width">
            <p class="project-eyebrow">Pour les &eacute;quipes en caserne &middot; Open source</p>
            <h1 id="project-title">VerifApp</h1>
            <p class="hero-category">V&eacute;rifications et pharmacie en caserne.</p>
            <p class="hero-description">Du contr&ocirc;le du mat&eacute;riel au suivi des anomalies.<br>Une m&ecirc;me application, sur le terrain et au bureau.</p>
            <div class="project-actions">
                <a class="project-button primary" href="/index.php?controller=manager_auth&amp;action=login_form">Espace gestionnaire <img src="/assets/icons/arrow-right.svg" alt="" width="18" height="18"></a>
                <a class="project-button secondary" href="https://github.com/grandpurs45/VerifApp" target="_blank" rel="noopener noreferrer"><img src="/assets/icons/github.svg" alt="" width="18" height="18"><span class="desktop-label">Le projet sur GitHub</span><span class="mobile-label">GitHub</span></a>
            </div>
        </div>
        <p class="hero-caption">L&rsquo;interface VerifApp &middot; Donn&eacute;es de d&eacute;monstration</p>
    </section>
    <section id="fonctionnalites" class="project-section project-width">
        <div class="section-heading"><div><p class="project-eyebrow">Du terrain au suivi</p><h2>Un circuit complet pour le mat&eacute;riel.</h2></div><a class="project-text-link" href="/index.php?controller=home&amp;action=features">Tous les modules <img src="/assets/icons/arrow-right.svg" alt="" width="18" height="18"></a></div>
        <div class="module-grid">
            <?php foreach ([
                ['clipboard-check','terrain','V&eacute;rifier','Checklists par engin et par poste, mesures tactiles et acc&egrave;s par QR code.'],
                ['wrench','anomalies','Traiter','Signalements regroup&eacute;s, responsables, r&eacute;solutions et historique horodat&eacute;.'],
                ['pill','pharmacie','G&eacute;rer le stock','Sorties terrain, r&eacute;ceptions, seuils d&rsquo;alerte et inventaires.'],
                ['chart-no-axes-combined','suivi','Suivre la couverture','Planning quotidien, vue annuelle et lien de statistiques par caserne.'],
            ] as [$icon,$class,$title,$text]): ?>
                <article class="module-item <?= $class ?>"><span class="module-icon"><img src="/assets/icons/<?= $icon ?>.svg" width="23" height="23" alt=""></span><h3><?= $title ?></h3><p><?= $text ?></p></article>
            <?php endforeach; ?>
        </div>
    </section>
    <section id="captures" class="project-band">
        <div class="project-width project-section">
            <div class="section-heading"><div><p class="project-eyebrow">Dans l&rsquo;application</p><h2>Le suivi au quotidien, en images.</h2></div><p class="section-note">Interfaces r&eacute;elles.<br>Donn&eacute;es de d&eacute;monstration.</p></div>
            <div class="showcase-tabs" role="tablist" aria-label="Apercus de VerifApp">
                <button id="tab-coverage" role="tab" type="button" aria-selected="true" aria-controls="panel-coverage" data-showcase="coverage">V&eacute;rifications</button>
                <button id="tab-anomalies" role="tab" type="button" aria-selected="false" aria-controls="panel-anomalies" tabindex="-1" data-showcase="anomalies">Anomalies</button>
                <button id="tab-pharmacy" role="tab" type="button" aria-selected="false" aria-controls="panel-pharmacy" tabindex="-1" data-showcase="pharmacy">Pharmacie</button>
            </div>
            <?php foreach ([
                ['coverage','Couverture des v&eacute;rifications','Chaque poste et chaque cr&eacute;neau comptent. Les gardes de 24 h couvrent le matin et le soir.'],
                ['anomalies','Suivi des anomalies','Les remont&eacute;es terrain et l&rsquo;historique de traitement restent r&eacute;unis sur la fiche.'],
                ['pharmacy','Stock pharmacie','Le stock disponible, les articles &agrave; surveiller et les r&eacute;ceptions sont accessibles au m&ecirc;me endroit.'],
            ] as [$id,$title,$text]): ?>
                <div id="panel-<?= $id ?>" class="showcase-panel" role="tabpanel" aria-labelledby="tab-<?= $id ?>" <?= $id !== 'coverage' ? 'hidden' : '' ?>>
                    <figure><button type="button" class="showcase-image" data-preview="<?= $id ?>" aria-label="Agrandir : <?= $title ?>" title="Agrandir l apercu"><img src="/assets/showcase/<?= $id ?>.png" width="1200" height="900" alt="<?= $title ?> dans VerifApp, avec des donnees fictives" loading="lazy"><span class="image-expand"><img src="/assets/icons/maximize-2.svg" width="18" height="18" alt=""></span></button><figcaption><h3><?= $title ?></h3><p><?= $text ?></p></figcaption></figure>
                </div>
            <?php endforeach; ?>
            <noscript><p class="section-note">Aper&ccedil;us : <a href="/assets/showcase/coverage.png">V&eacute;rifications</a> &middot; <a href="/assets/showcase/anomalies.png">Anomalies</a> &middot; <a href="/assets/showcase/pharmacy.png">Pharmacie</a></p></noscript>
        </div>
    </section>
    <section id="projet" class="project-section project-width project-foundation">
        <div><p class="project-eyebrow">Un projet &agrave; h&eacute;berger chez vous</p><h2>Votre instance.<br>Vos casernes. Vos donn&eacute;es.</h2><p class="foundation-copy">VerifApp r&eacute;unit plusieurs casernes sur une m&ecirc;me instance, avec des r&ocirc;les, des droits et des param&egrave;tres propres &agrave; chacune.</p><a class="project-text-link" href="https://github.com/grandpurs45/VerifApp#readme" target="_blank" rel="noopener noreferrer">Consulter la documentation <img src="/assets/icons/arrow-up-right.svg" width="18" height="18" alt=""></a></div>
        <dl class="foundation-list"><div><dt>Terrain &amp; gestion</dt><dd>Une interface mobile pour les &eacute;quipes, un espace gestionnaire pour le suivi.</dd></div><div><dt>Droits &amp; tra&ccedil;abilit&eacute;</dt><dd>Permissions par caserne, journaux de connexion et ouvertures QR s&eacute;par&eacute;s.</dd></div><div><dt>Un socle accessible</dt><dd>PHP, MariaDB / MySQL et Docker. Sauvegardes, migrations et mise &agrave; jour document&eacute;es.</dd></div></dl>
    </section>
    <section id="roadmap" class="project-development">
        <div class="project-width project-section"><div class="section-heading"><div><p class="project-eyebrow">Le projet continue</p><h2>Construit &agrave; partir des retours du terrain.</h2></div><span class="project-version">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span></div><div class="development-grid"><p>Les &eacute;volutions portent sur la fiabilit&eacute; des saisies, la lisibilit&eacute; du suivi et la tra&ccedil;abilit&eacute; des actions. Les prochaines pistes sont suivies dans la roadmap du d&eacute;p&ocirc;t.</p><div class="project-actions"><a class="project-button primary" href="https://github.com/grandpurs45/VerifApp/blob/main/docs/ROADMAP.md" target="_blank" rel="noopener noreferrer">Voir la roadmap <img src="/assets/icons/arrow-up-right.svg" alt="" width="18" height="18"></a><a class="project-text-link" href="https://github.com/grandpurs45/VerifApp/releases" target="_blank" rel="noopener noreferrer">Notes de version</a></div></div></div>
    </section>
</main>
<dialog id="project-preview" aria-labelledby="preview-title"><div class="preview-toolbar"><h2 id="preview-title">Aper&ccedil;u VerifApp</h2><button type="button" class="project-icon-button" data-close-preview aria-label="Fermer l apercu" title="Fermer"><img src="/assets/icons/x.svg" width="22" height="22" alt=""></button></div><img id="preview-image" alt=""><p>Interface VerifApp &middot; Donn&eacute;es de d&eacute;monstration</p></dialog>
<?php require __DIR__.'/partials/project_footer.php'; ?>
