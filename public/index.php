<?php

declare(strict_types=1);

use App\Controllers\AnomalyController;
use App\Controllers\AuthController;
use App\Controllers\ControleController;
use App\Controllers\FieldAuthController;
use App\Controllers\FieldController;
use App\Controllers\HomeController;
use App\Controllers\ManagerAdminController;
use App\Controllers\ManagerAssetController;
use App\Controllers\ManagerController;
use App\Controllers\ManagerFuelController;
use App\Controllers\ManagerNotificationController;
use App\Controllers\ManagerPharmacyController;
use App\Controllers\ManagerRoleController;
use App\Controllers\ManagerUserController;
use App\Controllers\PharmacyController;
use App\Controllers\PosteController;
use App\Controllers\VehicleController;
use App\Controllers\VerificationController;
use App\Controllers\StatisticsShareController;
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Env;
use App\Core\ManagerAccess;
use App\Core\UrlHelper;
use App\Repositories\AppSettingRepository;

require_once dirname(__DIR__) . '/app/Core/Autoloader.php';

Autoloader::register();
Env::load(dirname(__DIR__) . '/.env');
UrlHelper::redirectToHttpsIfNeeded();

$bootstrapTimezone = trim((string) (Env::get('APP_TIMEZONE', 'Europe/Paris') ?? 'Europe/Paris'));
if ($bootstrapTimezone === '' || !in_array($bootstrapTimezone, timezone_identifiers_list(), true)) {
    $bootstrapTimezone = 'Europe/Paris';
}
date_default_timezone_set($bootstrapTimezone);

$isDebugMode = false;
try {
    $debugEnv = trim((string) (Env::get('APP_DEBUG', '0') ?? '0'));
    $isDebugMode = in_array(strtolower($debugEnv), ['1', 'true', 'yes', 'on'], true);

    $debugSettingRepository = new AppSettingRepository();
    if ($debugSettingRepository->isAvailable()) {
        $debugStored = $debugSettingRepository->get('app_debug_mode');
        if ($debugStored !== null && trim($debugStored) !== '') {
            $isDebugMode = trim($debugStored) === '1';
        }
    }
} catch (Throwable $throwable) {
    // Keep env-based mode if app_settings is unavailable.
}

if ($isDebugMode) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
}

$renderUnhandledError = static function (string $code, string $publicTitle, string $publicMessage, ?Throwable $throwable = null) use ($isDebugMode): void {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($publicTitle, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($publicMessage, ENT_QUOTES, 'UTF-8');
    $debugDetails = '';
    if ($isDebugMode && $throwable !== null) {
        $debugDetails = '<pre style="margin-top:12px;white-space:pre-wrap;background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:10px;">'
            . htmlspecialchars(
                get_class($throwable) . ': ' . $throwable->getMessage()
                . ' in ' . $throwable->getFile() . ':' . $throwable->getLine()
                . "\n\n" . $throwable->getTraceAsString(),
                ENT_QUOTES,
                'UTF-8'
            )
            . '</pre>';
    }

    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Erreur VerifApp</title>'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#0f172a;">'
        . '<main style="max-width:760px;margin:48px auto;padding:0 16px;">'
        . '<section style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;">'
        . '<p style="margin:0 0 10px;color:#475569;font-size:12px;letter-spacing:.08em;text-transform:uppercase;">VerifApp</p>'
        . '<h1 style="margin:0 0 12px;font-size:28px;line-height:1.2;">' . $safeTitle . '</h1>'
        . '<p style="margin:0 0 16px;color:#334155;">' . $safeMessage . '</p>'
        . '<p style="margin:0;color:#64748b;font-size:13px;">Code incident: <strong>' . $safeCode . '</strong></p>'
        . '<div style="margin-top:16px;"><a href="/index.php?controller=manager_auth&action=login_form" '
        . 'style="display:inline-block;background:#0f172a;color:#fff;text-decoration:none;padding:10px 14px;border-radius:10px;font-weight:700;">Acces gestionnaire</a></div>'
        . $debugDetails
        . '</section></main></body></html>';
    exit;
};

set_exception_handler(static function (Throwable $throwable) use ($renderUnhandledError): void {
    $errorCode = 'ERR-' . date('Ymd-His') . '-' . substr(sha1(uniqid((string) mt_rand(), true)), 0, 6);
    error_log(sprintf(
        '[%s] Unhandled exception %s: %s in %s:%d',
        $errorCode,
        get_class($throwable),
        $throwable->getMessage(),
        $throwable->getFile(),
        $throwable->getLine()
    ));
    $renderUnhandledError($errorCode, 'Erreur interne', 'Une erreur inattendue est survenue. Merci de reessayer.', $throwable);
});

register_shutdown_function(static function () use ($renderUnhandledError): void {
    $error = error_get_last();
    if ($error === null) {
        return;
    }

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
    if (!in_array((int) $error['type'], $fatalTypes, true)) {
        return;
    }

    $errorCode = 'ERR-' . date('Ymd-His') . '-' . substr(sha1(uniqid((string) mt_rand(), true)), 0, 6);
    error_log(sprintf(
        '[%s] Fatal error type=%d message=%s in %s:%d',
        $errorCode,
        (int) $error['type'],
        (string) ($error['message'] ?? ''),
        (string) ($error['file'] ?? ''),
        (int) ($error['line'] ?? 0)
    ));

    $renderUnhandledError(
        $errorCode,
        'Erreur interne',
        'Une erreur critique est survenue. Merci de reessayer ou de contacter l administrateur.'
    );
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = (string) $_SESSION['csrf_token'];
$csrfInput = '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedCsrfToken = (string) ($_POST['_csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ($submittedCsrfToken === '' || !hash_equals($csrfToken, $submittedCsrfToken)) {
        if (!headers_sent()) {
            http_response_code(419);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Session expiree - VerifApp</title>'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
            . '<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#0f172a;">'
            . '<main style="max-width:720px;margin:48px auto;padding:0 16px;">'
            . '<section style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;">'
            . '<p style="margin:0 0 10px;color:#475569;font-size:12px;letter-spacing:.08em;text-transform:uppercase;">VerifApp</p>'
            . '<h1 style="margin:0 0 12px;font-size:28px;line-height:1.2;">Session expiree</h1>'
            . '<p style="margin:0 0 16px;color:#334155;">Recharge la page puis recommence l action.</p>'
            . '<a href="/index.php?controller=manager_auth&action=login_form" '
            . 'style="display:inline-block;background:#0f172a;color:#fff;text-decoration:none;padding:10px 14px;border-radius:10px;font-weight:700;">Retour connexion</a>'
            . '</section></main></body></html>';
        exit;
    }
}

ob_start(static function (string $buffer) use ($csrfInput, $csrfToken): string {
    if (stripos($buffer, '<form') === false && stripos($buffer, '</head>') === false) {
        return $buffer;
    }

    $buffer = preg_replace_callback(
        '/<form\b([^>]*)>/i',
        static function (array $matches) use ($csrfInput): string {
            $attributes = (string) ($matches[1] ?? '');
            if (!preg_match('/\bmethod\s*=\s*([\'"]?)post\1/i', $attributes)) {
                return $matches[0];
            }

            return '<form' . $attributes . '>' . $csrfInput;
        },
        $buffer
    ) ?? $buffer;

    $meta = '<meta name="csrf-token" content="' . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">';
    return preg_replace('/<\/head>/i', $meta . "\n</head>", $buffer, 1) ?? $buffer;
});

$controllerName = isset($_GET['controller']) ? (string) $_GET['controller'] : null;
$action = isset($_GET['action']) ? (string) $_GET['action'] : null;

$appSettings = new AppSettingRepository();
$readSetting = static function (string $settingKey, string $envKey, string $default = '') use ($appSettings): string {
    if ($appSettings->isAvailable()) {
        $value = $appSettings->get($settingKey);
        if ($value !== null && trim($value) !== '') {
            return trim($value);
        }
    }

    return trim((string) (Env::get($envKey, $default) ?? $default));
};
$isFeatureProtected = static function (string $settingPrefix, string $envKey) use ($appSettings): bool {
    if ($appSettings->isAvailable() && $appSettings->hasAnyWithPrefix($settingPrefix)) {
        return true;
    }

    $envValue = trim((string) (Env::get($envKey, '') ?? ''));
    return $envValue !== '';
};

$configuredTimezone = $readSetting('app_timezone', 'APP_TIMEZONE', $bootstrapTimezone);
if ($configuredTimezone === '' || !in_array($configuredTimezone, timezone_identifiers_list(), true)) {
    $configuredTimezone = $bootstrapTimezone;
}
date_default_timezone_set($configuredTimezone);
Database::setTimezone($configuredTimezone);

$isManagerAuthenticated = isset($_SESSION['manager_user']) && is_array($_SESSION['manager_user']);
$isFieldAuthenticated = isset($_SESSION['field_user']) && is_array($_SESSION['field_user']);
$fieldProtected = $isFeatureProtected('field_qr_token', 'FIELD_QR_TOKEN');
$hasFieldAccess = !$fieldProtected || (isset($_SESSION['field_access']) && $_SESSION['field_access'] === true);
$pharmacyProtected = $isFeatureProtected('pharmacy_qr_token', 'PHARMACY_QR_TOKEN')
    || $isFeatureProtected('inventory_qr_token', 'INVENTORY_QR_TOKEN');
$hasPharmacyAccess = !$pharmacyProtected || (isset($_SESSION['pharmacy_access']) && $_SESSION['pharmacy_access'] === true);

$managerRoutes = [
    'manager/dashboard',
    'manager/account',
    'manager/account_save',
    'manager/forbidden',
    'manager_notifications/index',
    'manager_notifications/mark_read',
    'manager_notifications/mark_all_read',
    'manager_notifications/settings',
    'manager_notifications/settings_save',
    'manager_notifications/group_save',
    'manager_notifications/group_delete',
    'manager_notifications/preferences_save',
    'manager_auth/switch_caserne',
    'manager_admin/menu',
    'manager_admin/settings',
    'manager_admin/verification_timing_save',
    'manager_admin/session_timeout_save',
    'manager_admin/notifications_email_save',
    'manager_admin/notifications_email_test',
    'manager_admin/app_timezone_save',
    'manager_admin/debug_mode_save',
    'manager_admin/password_policy_save',
    'manager_admin/terrain_ux_save',
    'manager_admin/dashboard_config_save',
    'manager_admin/qr_print_hints_save',
    'manager_admin/caserne_save',
    'manager_admin/regenerate_qr_token',
    'manager_admin/security_audit',
    'manager_admin/security_audit_export_csv',
    'verifications/history',
    'verifications/monthly',
    'verifications/yearly',
    'statistics_share/manage',
    'statistics_share/save',
    'verifications/show',
    'verifications/export',
    'verifications/delete',
    'anomalies/index',
    'anomalies/update',
    'manager_assets/index',
    'manager_assets/types',
    'manager_assets/type_detail',
    'manager_assets/vehicles',
    'manager_assets/vehicle_detail',
    'manager_assets/vehicle_zones',
    'manager_assets/type_save',
    'manager_assets/type_delete',
    'manager_assets/vehicle_save',
    'manager_assets/vehicle_identity_save',
    'manager_assets/vehicle_duplicate',
    'manager_assets/vehicle_qr_save',
    'manager_assets/vehicle_anomaly_routing_save',
    'manager_assets/vehicle_delete',
    'manager_assets/zone_save',
    'manager_assets/zone_order_save',
    'manager_assets/zone_delete',
    'manager_assets/poste_save',
    'manager_assets/poste_delete',
    'manager_assets/poste_archive',
    'manager_assets/controle_save',
    'manager_assets/controle_delete',
    'manager_pharmacy/index',
    'manager_pharmacy/outputs',
    'manager_pharmacy/reception',
    'manager_pharmacy/statistics',
    'manager_pharmacy/export_order_csv',
    'manager_pharmacy/order_print',
    'manager_pharmacy/inventories',
    'manager_pharmacy/inventory_show',
    'manager_pharmacy/article_save',
    'manager_pharmacy/article_status',
    'manager_pharmacy/article_delete',
    'manager_pharmacy/article_force_delete',
    'manager_pharmacy/output_acknowledge',
    'manager_pharmacy/output_cancel',
    'manager_pharmacy/order_mark',
    'manager_pharmacy/order_receive',
    'manager_pharmacy/inventory_save',
    'manager_pharmacy/inventory_apply',
    'manager_fuel/index',
    'manager_roles/index',
    'manager_roles/role_save',
    'manager_roles/role_delete',
    'manager_roles/permissions_save',
    'manager_users/index',
    'manager_users/show',
    'manager_users/save',
    'manager_users/bulk_status',
    'manager_users/bulk_password',
    'manager_users/delete',
];

$fieldRoutes = [
    'home/terrain',
    'postes/list',
    'controles/list',
    'verifications/store',
    'verifications/saved',
];

$pharmacyRoutes = [
    'pharmacy/form',
    'pharmacy/save',
    'pharmacy/inventory_form',
    'pharmacy/inventory_save',
];

$routeKey = ($controllerName ?? '') . '/' . ($action ?? '');
$managerSessionExpired = false;

$sessionCaserneId = isset($_SESSION['manager_user']['caserne_id']) ? (int) $_SESSION['manager_user']['caserne_id'] : 0;
$sessionTimeoutRaw = '';
if ($sessionCaserneId > 0) {
    $sessionTimeoutRaw = $readSetting('manager_session_ttl_minutes_caserne_' . $sessionCaserneId, 'MANAGER_SESSION_TTL_MINUTES', '');
}
if ($sessionTimeoutRaw === '') {
    $sessionTimeoutRaw = $readSetting('manager_session_ttl_minutes', 'MANAGER_SESSION_TTL_MINUTES', '120');
}
$sessionTimeoutMinutes = ctype_digit($sessionTimeoutRaw) ? (int) $sessionTimeoutRaw : 120;
if ($sessionTimeoutMinutes <= 0) {
    $sessionTimeoutMinutes = 120;
}

if ($isManagerAuthenticated) {
    $now = time();
    $lastActivity = isset($_SESSION['manager_last_activity']) ? (int) $_SESSION['manager_last_activity'] : $now;
    if (($now - $lastActivity) >= ($sessionTimeoutMinutes * 60)) {
        unset($_SESSION['manager_user'], $_SESSION['manager_password_reset_user'], $_SESSION['manager_last_activity']);
        $isManagerAuthenticated = false;
        $managerSessionExpired = true;
    } else {
        $_SESSION['manager_last_activity'] = $now;
    }
}

if (in_array($routeKey, $managerRoutes, true) && !$isManagerAuthenticated) {
    $redirect = '/index.php?controller=manager_auth&action=login_form';
    if ($managerSessionExpired) {
        $redirect .= '&error=session_expired';
    }
    header('Location: ' . $redirect);
    exit;
}

$managerRoutePermissions = [
    'manager/dashboard' => 'dashboard.view',
    'manager/account' => 'dashboard.view',
    'manager/account_save' => 'dashboard.view',
    'manager_notifications/index' => 'dashboard.view',
    'manager_notifications/mark_read' => 'dashboard.view',
    'manager_notifications/mark_all_read' => 'dashboard.view',
    'manager_notifications/preferences_save' => 'dashboard.view',
    'manager_notifications/settings' => 'users.manage',
    'manager_notifications/settings_save' => 'users.manage',
    'manager_notifications/group_save' => 'users.manage',
    'manager_notifications/group_delete' => 'users.manage',
    'manager_auth/switch_caserne' => 'dashboard.view',
    'manager_admin/menu' => 'users.manage',
    'manager_admin/settings' => 'users.manage',
    'manager_admin/verification_timing_save' => 'users.manage',
    'manager_admin/session_timeout_save' => 'users.manage',
    'manager_admin/notifications_email_save' => 'users.manage',
    'manager_admin/notifications_email_test' => 'users.manage',
    'manager_admin/app_timezone_save' => 'users.manage',
    'manager_admin/debug_mode_save' => 'users.manage',
    'manager_admin/password_policy_save' => 'users.manage',
    'manager_admin/terrain_ux_save' => 'users.manage',
    'manager_admin/dashboard_config_save' => 'users.manage',
    'manager_admin/qr_print_hints_save' => 'users.manage',
    'manager_admin/caserne_save' => 'users.manage',
    'manager_admin/regenerate_qr_token' => 'users.manage',
    'manager_admin/security_audit' => 'users.manage',
    'manager_admin/security_audit_export_csv' => 'users.manage',
    'verifications/history' => 'verifications.history',
    'verifications/monthly' => 'verifications.history',
    'verifications/yearly' => 'verifications.history',
    'statistics_share/manage' => 'users.manage',
    'statistics_share/save' => 'users.manage',
    'verifications/show' => 'verifications.history',
    'verifications/export' => 'verifications.history',
    'verifications/delete' => 'verifications.history',
    'anomalies/index' => 'anomalies.manage',
    'anomalies/update' => 'anomalies.manage',
    'manager_assets/index' => 'assets.manage',
    'manager_assets/types' => 'assets.manage',
    'manager_assets/type_detail' => 'assets.manage',
    'manager_assets/vehicles' => 'assets.manage',
    'manager_assets/vehicle_detail' => 'assets.manage',
    'manager_assets/vehicle_zones' => 'assets.manage',
    'manager_assets/type_save' => 'assets.manage',
    'manager_assets/type_delete' => 'assets.manage',
    'manager_assets/vehicle_save' => 'assets.manage',
    'manager_assets/vehicle_identity_save' => 'assets.manage',
    'manager_assets/vehicle_duplicate' => 'assets.manage',
    'manager_assets/vehicle_qr_save' => 'assets.manage',
    'manager_assets/vehicle_anomaly_routing_save' => 'assets.manage',
    'manager_assets/vehicle_delete' => 'assets.manage',
    'manager_assets/zone_save' => 'assets.manage',
    'manager_assets/zone_order_save' => 'assets.manage',
    'manager_assets/zone_delete' => 'assets.manage',
    'manager_assets/poste_save' => 'assets.manage',
    'manager_assets/poste_delete' => 'assets.manage',
    'manager_assets/poste_archive' => 'assets.manage',
    'manager_assets/controle_save' => 'assets.manage',
    'manager_assets/controle_delete' => 'assets.manage',
    'manager_pharmacy/index' => 'pharmacy.manage',
    'manager_pharmacy/outputs' => 'pharmacy.manage',
    'manager_pharmacy/reception' => 'pharmacy.manage',
    'manager_pharmacy/statistics' => 'pharmacy.manage',
    'manager_pharmacy/export_order_csv' => 'pharmacy.manage',
    'manager_pharmacy/order_print' => 'pharmacy.manage',
    'manager_pharmacy/inventories' => 'pharmacy.manage',
    'manager_pharmacy/inventory_show' => 'pharmacy.manage',
    'manager_pharmacy/article_save' => 'pharmacy.manage',
    'manager_pharmacy/article_status' => 'pharmacy.manage',
    'manager_pharmacy/article_delete' => 'pharmacy.manage',
    'manager_pharmacy/article_force_delete' => 'pharmacy.manage',
    'manager_pharmacy/output_acknowledge' => 'pharmacy.manage',
    'manager_pharmacy/output_cancel' => 'pharmacy.manage',
    'manager_pharmacy/order_mark' => 'pharmacy.manage',
    'manager_pharmacy/order_receive' => 'pharmacy.manage',
    'manager_pharmacy/inventory_save' => 'pharmacy.manage',
    'manager_pharmacy/inventory_apply' => 'pharmacy.manage',
    'manager_fuel/index' => 'fuel.manage',
    'manager_roles/index' => 'users.manage',
    'manager_roles/role_save' => 'users.manage',
    'manager_roles/role_delete' => 'users.manage',
    'manager_roles/permissions_save' => 'users.manage',
    'manager_users/index' => 'users.manage',
    'manager_users/show' => 'users.manage',
    'manager_users/save' => 'users.manage',
    'manager_users/bulk_status' => 'users.manage',
    'manager_users/bulk_password' => 'users.manage',
    'manager_users/delete' => 'users.manage',
];

if (isset($managerRoutePermissions[$routeKey]) && $isManagerAuthenticated) {
    $managerRole = (string) ($_SESSION['manager_user']['role'] ?? '');
    $permission = $managerRoutePermissions[$routeKey];
    if (!ManagerAccess::hasPermission($managerRole, $permission)) {
        header('Location: /index.php?controller=manager&action=forbidden');
        exit;
    }
}

if (in_array($routeKey, $fieldRoutes, true) && !$hasFieldAccess) {
    header('Location: /index.php?controller=field&action=denied');
    exit;
}

if (in_array($routeKey, $pharmacyRoutes, true) && !$hasPharmacyAccess) {
    header('Location: /index.php?controller=pharmacy&action=denied');
    exit;
}

if ($controllerName !== null) {
    if ($controllerName === 'statistics_share' && $action === 'view') {
        (new StatisticsShareController())->view();
        return;
    }
    if ($controllerName === 'statistics_share' && $action === 'manage') {
        (new StatisticsShareController())->manage();
        return;
    }
    if ($controllerName === 'statistics_share' && $action === 'save') {
        (new StatisticsShareController())->save();
        return;
    }
    if ($controllerName === 'manager_auth' && $action === 'login_form') {
        $controller = new AuthController();
        $controller->loginForm();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'login') {
        $controller = new AuthController();
        $controller->login();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'select_caserne_form') {
        $controller = new AuthController();
        $controller->selectCaserneForm();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'select_caserne') {
        $controller = new AuthController();
        $controller->selectCaserne();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'change_password_form') {
        $controller = new AuthController();
        $controller->changePasswordForm();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'change_password') {
        $controller = new AuthController();
        $controller->changePassword();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'logout') {
        $controller = new AuthController();
        $controller->logout();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'switch_caserne') {
        $controller = new AuthController();
        $controller->switchCaserne();
        return;
    }

    if ($controllerName === 'manager_auth' && $action === 'ping') {
        $controller = new AuthController();
        $controller->ping();
        return;
    }

    if ($controllerName === 'field_auth' && $action === 'login_form') {
        if (!$hasFieldAccess) {
            header('Location: /index.php?controller=field&action=denied');
            exit;
        }
        $controller = new FieldAuthController();
        $controller->loginForm();
        return;
    }

    if ($controllerName === 'field_auth' && $action === 'login') {
        if (!$hasFieldAccess) {
            header('Location: /index.php?controller=field&action=denied');
            exit;
        }
        $controller = new FieldAuthController();
        $controller->login();
        return;
    }

    if ($controllerName === 'field_auth' && $action === 'logout') {
        $controller = new FieldAuthController();
        $controller->logout();
        return;
    }

    if ($controllerName === 'manager' && $action === 'dashboard') {
        $controller = new ManagerController();
        $controller->dashboard();
        return;
    }

    if ($controllerName === 'manager' && $action === 'account') {
        $controller = new ManagerController();
        $controller->account();
        return;
    }

    if ($controllerName === 'manager' && $action === 'account_save') {
        $controller = new ManagerController();
        $controller->accountSave();
        return;
    }

    if ($controllerName === 'manager' && $action === 'forbidden') {
        $controller = new ManagerController();
        $controller->forbidden();
        return;
    }

    if ($controllerName === 'manager_notifications' && $action === 'index') {
        $controller = new ManagerNotificationController();
        $controller->index();
        return;
    }

    if ($controllerName === 'manager_notifications' && $action === 'mark_read') {
        $controller = new ManagerNotificationController();
        $controller->markRead();
        return;
    }

    if ($controllerName === 'manager_notifications' && $action === 'mark_all_read') {
        $controller = new ManagerNotificationController();
        $controller->markAllRead();
        return;
    }

    if ($controllerName === 'manager_notifications' && $action === 'settings') {
        $controller = new ManagerNotificationController();
        $controller->settings();
        return;
    }

    if ($controllerName === 'manager_notifications' && $action === 'settings_save') {
        $controller = new ManagerNotificationController();
        $controller->settingsSave();
        return;
    }

    if ($controllerName === 'manager_notifications' && $action === 'group_save') {
        $controller = new \App\Controllers\ManagerNotificationController();
        $controller->groupSave();
        exit;
    }

    if ($controllerName === 'manager_notifications' && $action === 'group_delete') {
        $controller = new \App\Controllers\ManagerNotificationController();
        $controller->groupDelete();
        exit;
    }

    if ($controllerName === 'manager_notifications' && $action === 'preferences_save') {
        $controller = new ManagerNotificationController();
        $controller->preferencesSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'menu') {
        $controller = new ManagerAdminController();
        $controller->menu();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'settings') {
        $controller = new ManagerAdminController();
        $controller->settings();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'regenerate_qr_token') {
        $controller = new ManagerAdminController();
        $controller->regenerateQrToken();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'caserne_save') {
        $controller = new ManagerAdminController();
        $controller->caserneSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'verification_timing_save') {
        $controller = new ManagerAdminController();
        $controller->verificationTimingSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'session_timeout_save') {
        $controller = new ManagerAdminController();
        $controller->sessionTimeoutSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'notifications_email_save') {
        $controller = new ManagerAdminController();
        $controller->notificationsEmailSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'notifications_email_test') {
        $controller = new ManagerAdminController();
        $controller->notificationsEmailTest();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'app_timezone_save') {
        $controller = new ManagerAdminController();
        $controller->appTimezoneSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'debug_mode_save') {
        $controller = new ManagerAdminController();
        $controller->debugModeSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'password_policy_save') {
        $controller = new ManagerAdminController();
        $controller->passwordPolicySave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'terrain_ux_save') {
        $controller = new ManagerAdminController();
        $controller->terrainUxSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'dashboard_config_save') {
        $controller = new ManagerAdminController();
        $controller->dashboardConfigSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'qr_print_hints_save') {
        $controller = new ManagerAdminController();
        $controller->qrPrintHintsSave();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'security_audit') {
        $controller = new ManagerAdminController();
        $controller->securityAudit();
        return;
    }

    if ($controllerName === 'manager_admin' && $action === 'security_audit_export_csv') {
        $controller = new ManagerAdminController();
        $controller->securityAuditExportCsv();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'index') {
        $controller = new ManagerAssetController();
        $controller->index();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'types') {
        $controller = new ManagerAssetController();
        $controller->types();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'type_detail' && isset($_GET['type_id'])) {
        $controller = new ManagerAssetController();
        $controller->typeDetail((int) $_GET['type_id']);
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicles') {
        $controller = new ManagerAssetController();
        $controller->vehicles();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_detail' && isset($_GET['id'])) {
        $controller = new ManagerAssetController();
        $controller->vehicleDetail((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_zones' && isset($_GET['id'])) {
        $controller = new ManagerAssetController();
        $controller->vehicleZones((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'type_save') {
        $controller = new ManagerAssetController();
        $controller->typeSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'type_delete') {
        $controller = new ManagerAssetController();
        $controller->typeDelete();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_save') {
        $controller = new ManagerAssetController();
        $controller->vehicleSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_identity_save') {
        $controller = new ManagerAssetController();
        $controller->vehicleIdentitySave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_duplicate') {
        $controller = new ManagerAssetController();
        $controller->vehicleDuplicate();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_qr_save') {
        $controller = new ManagerAssetController();
        $controller->vehicleQrSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_anomaly_routing_save') {
        $controller = new ManagerAssetController();
        $controller->vehicleAnomalyRoutingSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'vehicle_delete') {
        $controller = new ManagerAssetController();
        $controller->vehicleDelete();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'zone_save') {
        $controller = new ManagerAssetController();
        $controller->zoneSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'zone_order_save') {
        $controller = new \App\Controllers\ManagerAssetController();
        $controller->zoneOrderSave();
        exit;
    }

    if ($controllerName === 'manager_assets' && $action === 'zone_delete') {
        $controller = new ManagerAssetController();
        $controller->zoneDelete();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'poste_save') {
        $controller = new ManagerAssetController();
        $controller->posteSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'poste_archive') {
        (new ManagerAssetController())->posteArchive();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'poste_delete') {
        $controller = new ManagerAssetController();
        $controller->posteDelete();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'controle_save') {
        $controller = new ManagerAssetController();
        $controller->controleSave();
        return;
    }

    if ($controllerName === 'manager_assets' && $action === 'controle_delete') {
        $controller = new ManagerAssetController();
        $controller->controleDelete();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'index') {
        $controller = new ManagerPharmacyController();
        $controller->index();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'outputs') {
        $controller = new ManagerPharmacyController();
        $controller->outputs();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'reception') {
        $controller = new ManagerPharmacyController();
        $controller->reception();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'statistics') {
        $controller = new ManagerPharmacyController();
        $controller->statistics();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'inventories') {
        $controller = new ManagerPharmacyController();
        $controller->inventories();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'inventory_show' && isset($_GET['id'])) {
        $controller = new ManagerPharmacyController();
        $controller->inventoryShow((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'export_order_csv') {
        $controller = new ManagerPharmacyController();
        $controller->exportOrderCsv();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'order_print') {
        $controller = new ManagerPharmacyController();
        $controller->orderPrint();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'article_save') {
        $controller = new ManagerPharmacyController();
        $controller->articleSave();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'article_status') {
        $controller = new ManagerPharmacyController();
        $controller->articleStatus();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'article_delete') {
        $controller = new ManagerPharmacyController();
        $controller->articleDelete();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'article_force_delete') {
        $controller = new ManagerPharmacyController();
        $controller->articleForceDelete();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'output_acknowledge') {
        $controller = new ManagerPharmacyController();
        $controller->outputAcknowledge();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'output_cancel') {
        $controller = new ManagerPharmacyController();
        $controller->outputCancel();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'order_mark') {
        $controller = new ManagerPharmacyController();
        $controller->markOrder();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'order_receive') {
        $controller = new ManagerPharmacyController();
        $controller->receiveOrder();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'inventory_save') {
        $controller = new ManagerPharmacyController();
        $controller->inventorySave();
        return;
    }

    if ($controllerName === 'manager_pharmacy' && $action === 'inventory_apply') {
        $controller = new ManagerPharmacyController();
        $controller->inventoryApply();
        return;
    }

    if ($controllerName === 'manager_fuel' && $action === 'index') {
        $controller = new ManagerFuelController();
        $controller->index();
        return;
    }

    if ($controllerName === 'manager_roles' && $action === 'index') {
        $controller = new ManagerRoleController();
        $controller->index();
        return;
    }

    if ($controllerName === 'manager_roles' && $action === 'role_save') {
        $controller = new ManagerRoleController();
        $controller->roleSave();
        return;
    }

    if ($controllerName === 'manager_roles' && $action === 'role_delete') {
        $controller = new ManagerRoleController();
        $controller->roleDelete();
        return;
    }

    if ($controllerName === 'manager_roles' && $action === 'permissions_save') {
        $controller = new ManagerRoleController();
        $controller->permissionsSave();
        return;
    }

    if ($controllerName === 'manager_users' && $action === 'index') {
        $controller = new ManagerUserController();
        $controller->index();
        return;
    }

    if ($controllerName === 'manager_users' && $action === 'show' && isset($_GET['id'])) {
        $controller = new ManagerUserController();
        $controller->show((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'manager_users' && $action === 'save') {
        $controller = new ManagerUserController();
        $controller->save();
        return;
    }

    if ($controllerName === 'manager_users' && $action === 'bulk_status') {
        $controller = new ManagerUserController();
        $controller->bulkStatus();
        return;
    }

    if ($controllerName === 'manager_users' && $action === 'bulk_password') {
        $controller = new ManagerUserController();
        $controller->bulkPassword();
        return;
    }

    if ($controllerName === 'manager_users' && $action === 'delete') {
        $controller = new ManagerUserController();
        $controller->delete();
        return;
    }

    if ($controllerName === 'field' && $action === 'access') {
        $controller = new FieldController();
        $controller->access();
        return;
    }

    if ($controllerName === 'field' && $action === 'denied') {
        $controller = new FieldController();
        $controller->denied();
        return;
    }

    if ($controllerName === 'pharmacy' && $action === 'access') {
        $controller = new PharmacyController();
        $controller->access();
        return;
    }

    if ($controllerName === 'pharmacy' && $action === 'form') {
        $controller = new PharmacyController();
        $controller->form();
        return;
    }

    if ($controllerName === 'pharmacy' && $action === 'save') {
        $controller = new PharmacyController();
        $controller->save();
        return;
    }

    if ($controllerName === 'pharmacy' && $action === 'inventory_form') {
        $controller = new PharmacyController();
        $controller->inventoryForm();
        return;
    }

    if ($controllerName === 'pharmacy' && $action === 'inventory_save') {
        $controller = new PharmacyController();
        $controller->inventorySave();
        return;
    }

    if ($controllerName === 'pharmacy' && $action === 'denied') {
        $controller = new PharmacyController();
        $controller->denied();
        return;
    }

    if ($controllerName === 'home' && ($action === null || $action === 'index')) {
        $controller = new HomeController();
        $controller->index();
        return;
    }

    if ($controllerName === 'home' && $action === 'terrain') {
        $controller = new HomeController();
        $controller->terrain();
        return;
    }

    if ($controllerName === 'home' && $action === 'features') {
        $controller = new HomeController();
        $controller->features();
        return;
    }

    if ($controllerName === 'vehicles' && $action === 'show' && isset($_GET['id'])) {
        $controller = new VehicleController();
        $controller->show((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'postes' && $action === 'list' && isset($_GET['vehicle_id'])) {
        $controller = new PosteController();
        $controller->list((int) $_GET['vehicle_id']);
        return;
    }

    if ($controllerName === 'controles' && $action === 'list' && isset($_GET['vehicle_id'], $_GET['poste_id'])) {
        $controller = new ControleController();
        $controller->list((int) $_GET['vehicle_id'], (int) $_GET['poste_id']);
        return;
    }

    if ($controllerName === 'verifications' && $action === 'store') {
        $controller = new VerificationController();
        $controller->store();
        return;
    }

    if ($controllerName === 'verifications' && $action === 'saved' && isset($_GET['id'])) {
        $controller = new VerificationController();
        $controller->saved((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'verifications' && $action === 'history') {
        $controller = new VerificationController();
        $controller->history();
        return;
    }

    if ($controllerName === 'verifications' && $action === 'monthly') {
        $controller = new VerificationController();
        $controller->monthly();
        return;
    }

    if ($controllerName === 'verifications' && $action === 'yearly') {
        $controller = new VerificationController();
        $controller->yearly();
        return;
    }

    if ($controllerName === 'verifications' && $action === 'show' && isset($_GET['id'])) {
        $controller = new VerificationController();
        $controller->show((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'verifications' && $action === 'export' && isset($_GET['id'])) {
        $controller = new VerificationController();
        $controller->export((int) $_GET['id']);
        return;
    }

    if ($controllerName === 'verifications' && $action === 'delete') {
        $controller = new VerificationController();
        $controller->delete();
        return;
    }

    if ($controllerName === 'anomalies' && $action === 'index') {
        $controller = new AnomalyController();
        $controller->index();
        return;
    }

    if ($controllerName === 'anomalies' && $action === 'update') {
        $controller = new AnomalyController();
        $controller->update();
        return;
    }
}

$page = isset($_GET['page']) ? (string) $_GET['page'] : 'home';

if (!$hasFieldAccess && in_array($page, ['postes', 'controles'], true)) {
    header('Location: /index.php?controller=field&action=denied');
    exit;
}

if ($page === 'vehicle' && isset($_GET['id'])) {
    $controller = new VehicleController();
    $controller->show((int) $_GET['id']);
    return;
}

if ($page === 'postes' && isset($_GET['vehicle_id'])) {
    $controller = new PosteController();
    $controller->list((int) $_GET['vehicle_id']);
    return;
}

if ($page === 'controles' && isset($_GET['vehicle_id'], $_GET['poste_id'])) {
    $controller = new ControleController();
    $controller->list((int) $_GET['vehicle_id'], (int) $_GET['poste_id']);
    return;
}

$controller = new HomeController();
$controller->index();
