<?php

declare(strict_types=1);

$appVersion = \App\Core\AppVersion::current();
$managerUser = $_SESSION['manager_user'] ?? null;
$managerRole = is_array($managerUser) ? (string) ($managerUser['role'] ?? '') : '';
$managerUserId = is_array($managerUser) && isset($managerUser['id']) ? (int) $managerUser['id'] : 0;
$managerCaserneId = is_array($managerUser) && isset($managerUser['caserne_id']) ? (int) $managerUser['caserne_id'] : 0;
$managerCaserneNom = is_array($managerUser) ? (string) ($managerUser['caserne_nom'] ?? '') : '';
$notificationReturnUrl = (string) ($_SERVER['REQUEST_URI'] ?? '/index.php?controller=manager&action=dashboard');
if ($notificationReturnUrl === '' || !str_starts_with($notificationReturnUrl, '/')) {
    $notificationReturnUrl = '/index.php?controller=manager&action=dashboard';
}
$caserneOptions = [];
if ($managerUserId > 0) {
    $caserneRepository = new \App\Repositories\CaserneRepository();
    $caserneOptions = $caserneRepository->findByUserId($managerUserId);
}
$currentRoute = (string) ($_GET['controller'] ?? '') . '/' . (string) ($_GET['action'] ?? '');
$notificationRepository = new \App\Repositories\NotificationRepository();
$notificationsAvailable = $notificationRepository->isAvailable();
$notificationUnreadCount = ($notificationsAvailable && $managerUserId > 0)
    ? $notificationRepository->getUnreadCount($managerUserId, $managerCaserneId > 0 ? $managerCaserneId : null)
    : 0;
$notificationRecent = ($notificationsAvailable && $managerUserId > 0)
    ? $notificationRepository->findRecentForUser($managerUserId, $managerCaserneId > 0 ? $managerCaserneId : null, 6)
    : [];
$sessionSettingRepository = new \App\Repositories\AppSettingRepository();
$sessionTimeoutRaw = trim((string) (\App\Core\Env::get('MANAGER_SESSION_TTL_MINUTES', '120') ?? '120'));
if ($sessionSettingRepository->isAvailable()) {
    $storedSessionTimeout = null;
    if ($managerCaserneId > 0) {
        $storedSessionTimeout = $sessionSettingRepository->get('manager_session_ttl_minutes_caserne_' . $managerCaserneId);
    }
    if ($storedSessionTimeout === null || trim((string) $storedSessionTimeout) === '') {
        $storedSessionTimeout = $sessionSettingRepository->get('manager_session_ttl_minutes');
    }
    if ($storedSessionTimeout !== null && trim($storedSessionTimeout) !== '') {
        $sessionTimeoutRaw = trim($storedSessionTimeout);
    }
}
$managerSessionTimeoutMinutes = ctype_digit($sessionTimeoutRaw) ? (int) $sessionTimeoutRaw : 120;
if ($managerSessionTimeoutMinutes <= 0) {
    $managerSessionTimeoutMinutes = 120;
}
$managerSessionTimeoutSeconds = max(60, $managerSessionTimeoutMinutes * 60);

$configurationTypesActive = in_array((string) ($_GET['action'] ?? ''), ['types', 'type_detail', 'type_save', 'type_delete', 'poste_save', 'poste_delete', 'poste_archive'], true);
$configurationLinks = [
    ['label' => 'Types & postes', 'route' => '/index.php?controller=manager_assets&action=types', 'active' => $configurationTypesActive],
    ['label' => 'Vehicules & materiel', 'route' => '/index.php?controller=manager_assets&action=vehicles', 'active' => !$configurationTypesActive],
];
$allModules = [
    [
        'label' => 'Dashboard',
        'route' => '/index.php?controller=manager&action=dashboard',
        'route_key' => 'manager/dashboard',
        'permission' => 'dashboard.view',
    ],
    [
        'label' => 'Anomalies',
        'route' => '/index.php?controller=anomalies&action=index',
        'route_key' => 'anomalies/index',
        'permission' => 'anomalies.manage',
        'group' => 'verifications',
    ],
    [
        'label' => 'Historique',
        'route' => '/index.php?controller=verifications&action=history',
        'route_key' => 'verifications/history',
        'permission' => 'verifications.history',
        'group' => 'verifications',
    ],
    [
        'label' => 'Configuration',
        'route' => '/index.php?controller=manager_assets&action=vehicles',
        'route_key' => 'manager_assets/vehicles',
        'permission' => 'assets.manage',
        'group' => 'verifications',
        'configuration_links' => $configurationLinks,
    ],
    [
        'label' => 'Pharmacie',
        'route' => '/index.php?controller=manager_pharmacy&action=index',
        'route_key' => 'manager_pharmacy/index',
        'permission' => 'pharmacy.manage',
    ],
    [
        'label' => 'Carburant',
        'route' => '/index.php?controller=manager_fuel&action=index',
        'route_key' => 'manager_fuel/index',
        'permission' => 'fuel.manage',
        'preview' => true,
    ],
    [
        'label' => 'Administration',
        'route' => '/index.php?controller=manager_admin&action=menu',
        'route_key' => 'manager_admin/menu',
        'permission' => 'users.manage',
    ],
];

$visibleModules = [];
foreach ($allModules as $module) {
    if (\App\Core\ManagerAccess::hasPermission($managerRole, (string) $module['permission'])) {
        $visibleModules[] = $module;
    }
}

$verificationModules = array_values(array_filter(
    $visibleModules,
    static fn (array $module): bool => (string) ($module['group'] ?? '') === 'verifications'
));
$sidebarModules = array_values(array_filter(
    $visibleModules,
    static fn (array $module): bool => (string) ($module['group'] ?? '') !== 'verifications'
));
$verificationModuleActive = str_starts_with($currentRoute, 'anomalies/')
    || str_starts_with($currentRoute, 'verifications/')
    || str_starts_with($currentRoute, 'manager_assets/');
if ($verificationModules !== []) {
    $verificationNavigation = [
        'label' => 'Verifications',
        'route' => (string) $verificationModules[0]['route'],
        'route_key' => 'verifications/module',
        'children' => $verificationModules,
    ];
    $verificationInsertAt = 0;
    foreach ($sidebarModules as $index => $sidebarModule) {
        if ((string) ($sidebarModule['route_key'] ?? '') === 'manager/dashboard') {
            $verificationInsertAt = $index + 1;
            break;
        }
    }
    array_splice($sidebarModules, $verificationInsertAt, 0, [$verificationNavigation]);
}

$mobileModules = array_slice($visibleModules, 0, 5);
$pageTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== '' ? $pageTitle : 'Backoffice - VerifApp';
$pageHeading = isset($pageHeading) && is_string($pageHeading) ? $pageHeading : '';
$pageSubtitle = isset($pageSubtitle) && is_string($pageSubtitle) ? $pageSubtitle : '';
$pageBackUrl = isset($pageBackUrl) && is_string($pageBackUrl) ? $pageBackUrl : '';
$pageBackLabel = isset($pageBackLabel) && is_string($pageBackLabel) && $pageBackLabel !== '' ? $pageBackLabel : 'Retour';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen text-slate-900">
    <div class="mx-auto max-w-[1400px] px-3 py-3 md:px-4 md:py-4">
        <div class="grid grid-cols-1 lg:grid-cols-[250px_minmax(0,1fr)] gap-4">
            <aside class="hidden lg:flex lg:flex-col rounded-3xl bg-gradient-to-b from-slate-900 to-slate-800 text-white p-4 shadow sticky top-4 h-[calc(100vh-2rem)]">
                <p class="text-xs uppercase tracking-[0.18em] text-slate-300">VerifApp</p>
                <p class="text-xl font-extrabold mt-2">Backoffice</p>
                <p class="text-xs text-slate-300 mt-1">
                    <?= htmlspecialchars((string) ($managerUser['nom'] ?? 'Gestionnaire'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php if ($managerCaserneNom !== ''): ?>
                    <div class="mt-2 rounded-xl border border-amber-300/40 bg-amber-300/10 px-3 py-2">
                        <p class="text-[10px] uppercase tracking-[0.16em] text-amber-100/90 font-semibold">Caserne active</p>
                        <p class="mt-1 text-base font-extrabold text-amber-200 leading-tight">
                            <?= htmlspecialchars($managerCaserneNom, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                <?php endif; ?>
                <?php if (count($caserneOptions) > 1): ?>
                    <form method="post" action="/index.php?controller=manager_auth&action=switch_caserne" class="mt-2">
                        <select name="caserne_id" onchange="this.form.submit()" class="w-full rounded-lg border border-white/30 bg-white/10 px-2 py-2 text-sm font-semibold text-white">
                            <?php foreach ($caserneOptions as $caserne): ?>
                                <option
                                    value="<?= (int) ($caserne['id'] ?? 0) ?>"
                                    <?= $managerCaserneId === (int) ($caserne['id'] ?? 0) ? 'selected' : '' ?>
                                    style="color:#0f172a;background:#ffffff;"
                                >
                                    <?= htmlspecialchars((string) ($caserne['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
                <nav aria-label="Navigation principale" class="mt-5 min-h-0 overflow-y-auto space-y-2">
                    <?php foreach ($sidebarModules as $module): ?>
                        <?php
                        $active = $currentRoute === $module['route_key'];
                        if ($module['route_key'] === 'verifications/module') {
                            $active = $verificationModuleActive;
                        }
                        if (!$active && $module['route_key'] === 'verifications/history' && str_starts_with($currentRoute, 'verifications/')) {
                            $active = true;
                        }
                        if (!$active && $module['route_key'] === 'manager_pharmacy/index' && str_starts_with($currentRoute, 'manager_pharmacy/')) {
                            $active = true;
                        }
                        ?>
                        <a
                            href="<?= htmlspecialchars($module['route'], ENT_QUOTES, 'UTF-8') ?>"
                            class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm font-semibold <?= $active ? 'bg-white text-slate-900' : (!empty($module['preview']) ? 'text-slate-400 hover:bg-white/10 hover:text-slate-200' : 'text-slate-100 hover:bg-white/10') ?>"
                        >
                            <span><?= htmlspecialchars($module['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($module['preview'])): ?>
                                <span class="rounded-full border border-amber-300/40 bg-amber-300/10 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-200">
                                    Prevision
                                </span>
                            <?php endif; ?>
                        </a>
                        <?php if ($module['route_key'] === 'verifications/module' && $verificationModuleActive): ?>
                                <div class="ml-3 mt-1 space-y-1 border-l border-white/20 pl-2">
                                    <?php foreach ($module['children'] as $verificationModule): ?>
                                        <?php
                                        $verificationActive = $currentRoute === (string) $verificationModule['route_key'];
                                        if (!$verificationActive && $verificationModule['route_key'] === 'verifications/history' && str_starts_with($currentRoute, 'verifications/')) {
                                            $verificationActive = true;
                                        }
                                        if (!$verificationActive && $verificationModule['route_key'] === 'manager_assets/vehicles' && str_starts_with($currentRoute, 'manager_assets/')) {
                                            $verificationActive = true;
                                        }
                                        ?>
                                        <?php if (isset($verificationModule['configuration_links'])): ?>
                                            <div class="pt-1" data-verification-configuration>
                                                <p class="px-2 py-1.5 text-xs font-semibold <?= $verificationActive ? 'text-white' : 'text-slate-300' ?>">Configuration</p>
                                                <div class="ml-2 space-y-1 border-l border-white/20 pl-2">
                                                    <?php foreach ($verificationModule['configuration_links'] as $configurationLink): ?>
                                                        <?php $configurationActive = str_starts_with($currentRoute, 'manager_assets/') && $configurationLink['active']; ?>
                                                        <a href="<?= htmlspecialchars($configurationLink['route'], ENT_QUOTES, 'UTF-8') ?>" <?= $configurationActive ? 'aria-current="page"' : '' ?> class="block rounded-lg px-2 py-1.5 text-xs font-semibold <?= $configurationActive ? 'bg-white text-slate-900' : 'text-slate-200 hover:bg-white/10' ?>"><?= htmlspecialchars($configurationLink['label'], ENT_QUOTES, 'UTF-8') ?></a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                        <a
                                            href="<?= htmlspecialchars((string) $verificationModule['route'], ENT_QUOTES, 'UTF-8') ?>"
                                            class="block rounded-lg px-2 py-1.5 text-xs font-semibold <?= $verificationActive ? 'bg-white text-slate-900' : 'text-slate-200 hover:bg-white/10' ?>"
                                        >
                                            <?= htmlspecialchars((string) $verificationModule['label'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                        <?php endif; ?>
                        <?php if ($module['route_key'] === 'manager_pharmacy/index' && str_starts_with($currentRoute, 'manager_pharmacy/')): ?>
                            <?php
                            $pharmacySubmenu = [
                                [
                                    'label' => 'Stock',
                                    'route' => '/index.php?controller=manager_pharmacy&action=index',
                                    'active' => $currentRoute === 'manager_pharmacy/index',
                                ],
                                [
                                    'label' => 'Sorties',
                                    'route' => '/index.php?controller=manager_pharmacy&action=outputs',
                                    'active' => $currentRoute === 'manager_pharmacy/outputs',
                                ],
                                [
                                    'label' => 'Reception',
                                    'route' => '/index.php?controller=manager_pharmacy&action=reception',
                                    'active' => in_array($currentRoute, ['manager_pharmacy/reception', 'manager_pharmacy/order_receive'], true),
                                ],
                                [
                                    'label' => 'Statistiques',
                                    'route' => '/index.php?controller=manager_pharmacy&action=statistics',
                                    'active' => $currentRoute === 'manager_pharmacy/statistics',
                                ],
                                [
                                    'label' => 'Inventaires',
                                    'route' => '/index.php?controller=manager_pharmacy&action=inventories',
                                    'active' => $currentRoute === 'manager_pharmacy/inventories',
                                ],
                            ];
                            ?>
                            <div class="ml-3 mt-1 space-y-1 border-l border-white/20 pl-2">
                                <?php foreach ($pharmacySubmenu as $item): ?>
                                    <a
                                        href="<?= htmlspecialchars($item['route'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="block rounded-lg px-2 py-1.5 text-xs font-semibold <?= $item['active'] ? 'bg-white text-slate-900' : 'text-slate-200 hover:bg-white/10' ?>"
                                    >
                                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="mt-auto pt-4">
                    <div class="space-y-2">
                        <span class="inline-flex rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="grid grid-cols-2 gap-2">
                            <a href="/index.php?controller=manager&action=account" class="rounded-xl border border-white/30 px-2 py-2 text-center text-xs font-semibold text-white whitespace-nowrap">
                                Compte
                            </a>
                            <a href="/index.php?controller=manager_auth&action=logout" class="rounded-xl bg-white text-slate-900 px-2 py-2 text-center text-xs font-semibold whitespace-nowrap">
                                Deconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 pb-24 lg:pb-0">
                <header class="rounded-3xl bg-gradient-to-r from-slate-900 to-slate-700 text-white p-4 md:p-5 shadow">
                    <div class="flex flex-col items-start gap-3 sm:flex-row sm:justify-between">
                        <div class="min-w-0">
                            <?php if ($pageBackUrl !== ''): ?>
                                <a
                                    href="<?= htmlspecialchars($pageBackUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="inline-flex items-center gap-1 rounded-xl border border-white/35 bg-white/10 px-3 py-2 text-sm font-semibold text-white hover:bg-white/20"
                                >
                                    <span aria-hidden="true">&larr;</span>
                                    <?= htmlspecialchars($pageBackLabel, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($pageHeading !== ''): ?>
                                <h1 class="text-2xl md:text-3xl font-extrabold mt-1"><?= htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></h1>
                            <?php endif; ?>
                            <?php if ($pageSubtitle !== ''): ?>
                                <p class="text-slate-200 mt-1 text-sm md:text-base"><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="flex max-w-full flex-wrap items-center gap-2 sm:justify-end">
                            <?php if ($notificationsAvailable): ?>
                                <div class="relative">
                                    <button
                                        type="button"
                                        data-notification-toggle
                                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/30 bg-white/10 text-white hover:bg-white/20"
                                        title="Notifications"
                                    >
                                        <span aria-hidden="true">🔔</span>
                                        <?php if ($notificationUnreadCount > 0): ?>
                                            <span class="absolute -top-1 -right-1 min-w-[18px] rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                                                <?= $notificationUnreadCount > 99 ? '99+' : (int) $notificationUnreadCount ?>
                                            </span>
                                        <?php endif; ?>
                                    </button>
                                    <div data-notification-menu class="hidden absolute right-0 z-50 mt-2 w-[340px] max-w-[85vw] rounded-2xl border border-slate-200 bg-white p-3 text-slate-900 shadow-2xl">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm font-bold">Notifications recentes</p>
                                            <a href="/index.php?controller=manager_notifications&action=index" class="text-xs font-semibold text-sky-700">Voir tout</a>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-500">Non lues: <?= (int) $notificationUnreadCount ?></p>
                                        <div class="mt-2 space-y-2 max-h-80 overflow-y-auto">
                                            <?php if ($notificationRecent === []): ?>
                                                <p class="rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-500">Aucune notification.</p>
                                            <?php else: ?>
                                                <?php foreach ($notificationRecent as $notificationItem): ?>
                                                    <?php $notifUnread = (int) ($notificationItem['lu'] ?? 0) !== 1; ?>
                                                    <article class="rounded-xl border px-3 py-2 <?= $notifUnread ? 'border-sky-200 bg-sky-50' : 'border-slate-200 bg-slate-50' ?>">
                                                        <p class="text-sm font-semibold"><?= htmlspecialchars((string) ($notificationItem['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                                        <p class="mt-1 text-xs text-slate-700"><?= htmlspecialchars((string) ($notificationItem['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                                        <div class="mt-1 flex items-center justify-between gap-2">
                                                            <span class="text-[11px] text-slate-500"><?= htmlspecialchars((string) ($notificationItem['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                                            <?php if ((string) ($notificationItem['lien'] ?? '') !== ''): ?>
                                                                <a
                                                                    href="<?= htmlspecialchars((string) $notificationItem['lien'], ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-notification-open
                                                                    data-notification-id="<?= (int) ($notificationItem['id'] ?? 0) ?>"
                                                                    class="text-[11px] font-semibold text-sky-700"
                                                                >Ouvrir</a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </article>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                        <form method="post" action="/index.php?controller=manager_notifications&action=mark_all_read" class="mt-2" data-notification-mark-all-form>
                                            <input type="hidden" name="return_url" value="<?= htmlspecialchars($notificationReturnUrl, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
                                                Tout marquer lu
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <span class="inline-flex rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="/index.php?controller=manager&action=account" class="rounded-xl border border-white/30 px-3 py-2 text-xs font-semibold text-white whitespace-nowrap lg:hidden">
                                Compte
                            </a>
                            <a href="/index.php?controller=manager_auth&action=logout" class="rounded-xl bg-white text-slate-900 px-3 py-2 text-xs font-semibold whitespace-nowrap lg:hidden">
                                Deconnexion
                            </a>
                        </div>
                    </div>
                </header>

                <script>
                    (function () {
                        const sessionTimeoutSeconds = <?= (int) $managerSessionTimeoutSeconds ?>;
                        const loginRedirectUrl = '/index.php?controller=manager_auth&action=login_form&error=session_expired';
                        const pingUrl = '/index.php?controller=manager_auth&action=ping';
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        let lastPingAt = Date.now();
                        let lastActivityProbeAt = 0;
                        let warningTimer = null;
                        let expiryTimer = null;
                        let pingInFlight = false;

                        function redirectToLogin() {
                            window.location.href = loginRedirectUrl;
                        }

                        function clearTimers() {
                            if (warningTimer) {
                                clearTimeout(warningTimer);
                                warningTimer = null;
                            }
                            if (expiryTimer) {
                                clearTimeout(expiryTimer);
                                expiryTimer = null;
                            }
                        }

                        function showSessionWarning() {
                            const existing = document.getElementById('session-expiry-warning');
                            if (existing) {
                                return;
                            }
                            const node = document.createElement('div');
                            node.id = 'session-expiry-warning';
                            node.className = 'fixed left-1/2 top-4 z-[120] w-[min(680px,calc(100%-1.5rem))] -translate-x-1/2 rounded-2xl border-2 border-red-300 bg-red-50 px-4 py-3 text-red-900 shadow-2xl';
                            node.innerHTML = ''
                                + '<div class="flex items-center justify-between gap-3">'
                                + '  <div class="flex items-start gap-3">'
                                + '    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-red-600 text-lg text-white font-bold" aria-hidden="true">!</span>'
                                + '    <div>'
                                + '      <p class="text-sm md:text-base font-extrabold leading-tight">Session bientot expiree</p>'
                                + '      <p class="mt-0.5 text-xs md:text-sm font-semibold">Sauvegarde maintenant pour eviter de perdre tes modifications.</p>'
                                + '    </div>'
                                + '  </div>'
                                + '  <div class="flex items-center gap-2">'
                                + '    <button type="button" data-session-warning-close class="rounded-xl border border-red-300 bg-white px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">Fermer</button>'
                                + '    <button type="button" data-session-warning-login class="rounded-xl bg-red-700 px-3 py-2 text-xs font-bold text-white hover:bg-red-800">Se reconnecter</button>'
                                + '  </div>'
                                + '</div>';
                            document.body.appendChild(node);

                            const closeButton = node.querySelector('[data-session-warning-close]');
                            if (closeButton) {
                                closeButton.addEventListener('click', hideSessionWarning);
                            }
                            const loginButton = node.querySelector('[data-session-warning-login]');
                            if (loginButton) {
                                loginButton.addEventListener('click', redirectToLogin);
                            }
                        }

                        function hideSessionWarning() {
                            const existing = document.getElementById('session-expiry-warning');
                            if (existing) {
                                existing.remove();
                            }
                        }

                        function scheduleSessionTimers() {
                            clearTimers();
                            hideSessionWarning();

                            const warningOffset = Math.min(120, Math.max(15, Math.floor(sessionTimeoutSeconds * 0.2)));
                            const warningInMs = Math.max(1000, (sessionTimeoutSeconds - warningOffset) * 1000);
                            warningTimer = setTimeout(showSessionWarning, warningInMs);
                            expiryTimer = setTimeout(redirectToLogin, sessionTimeoutSeconds * 1000);
                        }

                        function pingSession() {
                            if (pingInFlight) {
                                return;
                            }
                            const now = Date.now();
                            if ((now - lastPingAt) < 60000) {
                                return;
                            }

                            pingInFlight = true;
                            fetch(pingUrl, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-Token': csrfToken
                                }
                            })
                            .then(function (response) {
                                if (!response.ok) {
                                    throw new Error('session expired');
                                }
                                return response.json();
                            })
                            .then(function (payload) {
                                if (!payload || payload.ok !== true) {
                                    throw new Error('session expired');
                                }
                                lastPingAt = Date.now();
                                scheduleSessionTimers();
                            })
                            .catch(function () {
                                redirectToLogin();
                            })
                            .finally(function () {
                                pingInFlight = false;
                            });
                        }

                        function onUserActivity() {
                            const now = Date.now();
                            if ((now - lastActivityProbeAt) < 4000) {
                                return;
                            }
                            lastActivityProbeAt = now;
                            pingSession();
                        }

                        const toggle = document.querySelector('[data-notification-toggle]');
                        const menu = document.querySelector('[data-notification-menu]');
                        if (toggle && menu) {
                            toggle.addEventListener('click', function (event) {
                                event.stopPropagation();
                                menu.classList.toggle('hidden');
                            });

                            menu.addEventListener('click', function (event) {
                                event.stopPropagation();
                            });

                            document.addEventListener('click', function () {
                                menu.classList.add('hidden');
                            });
                        }

                        function postNotificationAction(url, data) {
                            const formData = new FormData();
                            Object.keys(data || {}).forEach(function (key) {
                                formData.append(key, data[key]);
                            });
                            formData.append('_csrf_token', csrfToken);
                            return fetch(url, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-Token': csrfToken
                                },
                                body: formData
                            }).then(function (response) {
                                if (!response.ok) {
                                    throw new Error('notification update failed');
                                }
                                return response.json();
                            });
                        }

                        document.querySelectorAll('[data-notification-open]').forEach(function (link) {
                            link.addEventListener('click', function (event) {
                                const notificationId = link.getAttribute('data-notification-id') || '';
                                if (notificationId === '' || notificationId === '0') {
                                    return;
                                }
                                event.preventDefault();
                                postNotificationAction('/index.php?controller=manager_notifications&action=mark_read', {
                                    notification_id: notificationId
                                }).finally(function () {
                                    window.location.href = link.href;
                                });
                            });
                        });

                        const markAllForm = document.querySelector('[data-notification-mark-all-form]');
                        if (markAllForm) {
                            markAllForm.addEventListener('submit', function (event) {
                                event.preventDefault();
                                const button = markAllForm.querySelector('button[type="submit"]');
                                if (button) {
                                    button.disabled = true;
                                    button.textContent = 'Traitement...';
                                }
                                postNotificationAction(markAllForm.action, {
                                    return_url: <?= json_encode($notificationReturnUrl, JSON_THROW_ON_ERROR) ?>
                                }).then(function () {
                                    window.location.reload();
                                }).catch(function () {
                                    markAllForm.submit();
                                });
                            });
                        }

                        scheduleSessionTimers();
                        ['click', 'keydown', 'input', 'touchstart', 'scroll'].forEach(function (eventName) {
                            document.addEventListener(eventName, onUserActivity, {passive: true});
                        });
                    })();
                </script>

                <section class="mt-4 space-y-4">
                    <?php if (str_starts_with($currentRoute, 'manager_assets/') && \App\Core\ManagerAccess::hasPermission($managerRole, 'assets.manage')): ?>
                        <nav aria-label="Configuration des verifications" class="flex flex-wrap items-center gap-2 border-b border-slate-300 pb-3 lg:hidden">
                            <span class="mr-1 text-sm font-semibold text-slate-600">Configuration</span>
                            <?php foreach ($configurationLinks as $configurationLink): ?>
                                <a href="<?= htmlspecialchars($configurationLink['route'], ENT_QUOTES, 'UTF-8') ?>" <?= $configurationLink['active'] ? 'aria-current="page"' : '' ?> class="rounded-lg px-3 py-2 text-sm font-semibold <?= $configurationLink['active'] ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-200' ?>"><?= htmlspecialchars($configurationLink['label'], ENT_QUOTES, 'UTF-8') ?></a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
