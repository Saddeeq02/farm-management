<?php

declare(strict_types=1);

ob_start();

if (session_status() === PHP_SESSION_NONE && !getenv('VERCEL')) {
    @session_start();
}

$basePath = dirname(__DIR__);

require_once $basePath . '/app/Core/BladeEngine.php';
require_once $basePath . '/app/Core/Database.php';
require_once $basePath . '/app/Core/VeterinaryKnowledgeBase.php';
require_once $basePath . '/app/Core/FarmService.php';
require_once $basePath . '/app/Core/AiCopilotService.php';

use App\Core\AiCopilotService;
use App\Core\BladeEngine;
use App\Core\Database;
use App\Core\FarmService;

$appSecret = (string) (getenv('APP_SECRET') ?: getenv('SUPABASE_SERVICE_ROLE_KEY') ?: 'blackswan_local_dev_secret_change_in_prod');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

$setSignedCookie = static function (string $name, array $payload, int $ttlSeconds = 604800) use ($appSecret, $isHttps): void {
    $data = base64_encode((string) json_encode(array_merge($payload, ['exp' => time() + $ttlSeconds])));
    $sig = hash_hmac('sha256', $data, $appSecret);
    setcookie($name, $data . '.' . $sig, [
        'expires' => time() + $ttlSeconds,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
};

$getSignedCookie = static function (string $name) use ($appSecret): ?array {
    $raw = (string) ($_COOKIE[$name] ?? '');
    if ($raw === '' || !str_contains($raw, '.')) {
        return null;
    }
    [$data, $sig] = explode('.', $raw, 2);
    if (!hash_equals(hash_hmac('sha256', $data, $appSecret), $sig)) {
        return null;
    }
    $decoded = json_decode((string) base64_decode($data, true), true);
    if (!is_array($decoded) || (int) ($decoded['exp'] ?? 0) < time()) {
        return null;
    }
    return $decoded;
};

$clearAppCookie = static function (string $name) use ($isHttps): void {
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[$name]);
};

$setFlash = static function (string $key, string $message) use ($setSignedCookie): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION[$key] = $message;
    }
    $setSignedCookie('bs_flash_' . $key, ['msg' => $message], 120);
};

$consumeFlash = static function (string $key) use ($getSignedCookie, $clearAppCookie): ?string {
    $val = null;
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION[$key])) {
        $val = (string) $_SESSION[$key];
        unset($_SESSION[$key]);
    }
    $cookieVal = $getSignedCookie('bs_flash_' . $key);
    if ($cookieVal !== null) {
        $val = $val ?? (string) ($cookieVal['msg'] ?? '');
        $clearAppCookie('bs_flash_' . $key);
    }
    return $val !== '' ? $val : null;
};

$viewsCachePath = $basePath . '/storage/views';
if (!is_dir($viewsCachePath)) {
    @mkdir($viewsCachePath, 0775, true);
}
if (!is_dir($viewsCachePath) || !is_writable($viewsCachePath)) {
    $viewsCachePath = rtrim(sys_get_temp_dir(), '/') . '/blackswan_views';
    if (!is_dir($viewsCachePath)) {
        @mkdir($viewsCachePath, 0775, true);
    }
}

$db = new Database(
    $basePath . '/storage/database',
    $basePath . '/database/schema.sql'
);
$farm = new FarmService($db);
$ai = new AiCopilotService($farm);
$blade = new BladeEngine(
    $basePath . '/resources/views',
    $viewsCachePath
);

$currentPage = $_GET['page'] ?? 'dashboard';
if ($currentPage === 'layers' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /?page=eggs');
    exit;
}
$allowedPages = ['dashboard', 'incubation', 'eggs', 'inventory', 'production', 'sales', 'finance', 'reports', 'ai'];
if (!in_array($currentPage, $allowedPages, true)) {
    $currentPage = 'dashboard';
}

// Vercel Cron & Automated 24-Hour Feed/Water Trigger (strictly idempotent: runs at most once per calendar day)
if (($_GET['action'] ?? '') === 'cron_autofeed') {
    $cronRes = $farm->runScheduledAutoFeedIfDue();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode([
        'ok' => true,
        'ran' => $cronRes !== null,
        'result' => $cronRes,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Handle Auth Actions (Logout & Login)
if (($_GET['action'] ?? '') === 'logout' || (($_POST['action'] ?? '') === 'logout')) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        unset($_SESSION['farm_manager_logged_in'], $_SESSION['farm_manager_name']);
    }
    $clearAppCookie('blackswan_auth');
    $setFlash('login_success', 'You have been signed out.');
    header('Location: /?page=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    if ($farm->verifyManagerLogin($username, $password)) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['farm_manager_logged_in'] = true;
        }
        $profile = $farm->getManagerProfile();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['farm_manager_name'] = $profile['name'];
        }
        $setSignedCookie('blackswan_auth', ['logged_in' => true, 'name' => $profile['name']], 604800);
        header('Location: /?page=dashboard');
        exit;
    }
    $setFlash('login_error', 'Invalid username or password.');
    header('Location: /?page=login');
    exit;
}

$authCookie = $getSignedCookie('blackswan_auth');
$isManagerAuthenticated = !empty($_SESSION['farm_manager_logged_in']) || !empty($authCookie['logged_in']);

// Require Farm Manager Authentication for all app pages, POST actions, and backups
if (!$isManagerAuthenticated) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' || ($_GET['action'] ?? '') === 'download_backup') {
        header('Location: /?page=login');
        exit;
    }
    $loginError = $consumeFlash('login_error');
    $loginSuccess = $consumeFlash('login_success');
    echo $blade->render('auth.login', [
        'loginError' => $loginError,
        'loginSuccess' => $loginSuccess,
    ]);
    exit;
}

if (($_GET['action'] ?? '') === 'download_backup') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="aurapoultry_backup_' . date('Y-m-d_His') . '.json"');
    echo json_encode($farm->exportFullBackup(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$isPartialRequest = (($_GET['_partial'] ?? '') === '1') || (($_SERVER['HTTP_X_BLACKSWAN_PARTIAL'] ?? '') === '1');
$isPrefetchRequest = $isPartialRequest && (($_GET['_prefetch'] ?? '') === '1');

// One-shot fresh DB cookie: clear immediately on the post-redirect GET so subsequent loads use fast /tmp cache
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$isPartialRequest && (($_COOKIE['bs_fresh_db'] ?? '') === '1')) {
    $clearAppCookie('bs_fresh_db');
}

// Automatically log daily age-rate feed & water once every 24 hours (skip on partial AJAX nav)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$isPartialRequest && ($_GET['action'] ?? '') === '') {
    if ($farm->runScheduledAutoFeedIfDue() !== null) {
        $db->flush();
    }
}

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirectAfterSave = static function (string $url, ?string $msg = null) use ($db, $setFlash, $isHttps): never {
        $db->flush();
        setcookie('bs_fresh_db', '1', [
            'expires' => time() + 15,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if ($msg !== null && $msg !== '') {
            $setFlash('flash_success', $msg);
        }
        $sep = str_contains($url, '?') ? '&' : '?';
        header('Location: ' . $url . $sep . '_fresh=1');
        exit;
    };

    try {
        switch ($action) {
            case 'create_incubation_batch':
                $farm->createIncubationBatch($_POST);
                $redirectAfterSave('/?page=incubation', 'New incubation batch loaded into setter successfully.');

            case 'add_incubation_expense':
                $farm->addIncubationExpense($_POST);
                $isSharedIncExp = strtoupper(trim((string) ($_POST['incubation_batch_id'] ?? ''))) === 'ALL_ACTIVE';
                $redirectAfterSave('/?page=incubation', $isSharedIncExp
                    ? 'General incubator gas/expense split proportionally across all active batches.'
                    : 'Batch-linked operational expense recorded and added to chick cost base.');

            case 'add_candling_log':
                $farm->addCandlingLog($_POST);
                $redirectAfterSave('/?page=incubation', 'Candling inspection logged and fertility metrics updated.');

            case 'update_candling_log':
                $farm->updateCandlingLog((int) ($_POST['candling_log_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=incubation', 'Candling inspection updated and viable egg counts recalculated.');

            case 'delete_candling_log':
                $farm->deleteCandlingLog((int) ($_POST['candling_log_id'] ?? 0));
                $redirectAfterSave('/?page=incubation', 'Candling inspection deleted and viable egg counts restored.');

            case 'record_hatch_breakout':
                $farm->recordHatchBreakout($_POST);
                $redirectAfterSave('/?page=incubation', 'Final hatch breakout recorded. Fertility %, Hatchability %, and Initial Cost per Chick computed.');

            case 'push_to_production':
                $incId = (int) ($_POST['incubation_batch_id'] ?? 0);
                $farm->pushIncubationToProduction($incId, $_POST);
                $redirectAfterSave('/?page=production', 'Incubation batch transitioned to Flock Production! Live hatchlings and accumulated incubation cost carried over.');

            case 'record_incubation_payment':
                $farm->recordIncubationPayment(
                    (int) ($_POST['incubation_batch_id'] ?? 0),
                    (float) ($_POST['payment_amount'] ?? 0)
                );
                $redirectAfterSave('/?page=incubation', 'Client hatching service payment recorded.');

            case 'mark_incubation_collected':
                $farm->markIncubationCollected((int) ($_POST['incubation_batch_id'] ?? 0));
                $redirectAfterSave('/?page=incubation', 'Client chicks marked as collected and batch archived.');

            case 'add_inventory_item':
                $farm->addInventoryItem($_POST);
                $redirectAfterSave('/?page=inventory', 'Bulk purchase converted to base units (g/ml) and unit cost computed.');

            case 'update_annual_farm_rent':
                $farm->setAnnualFarmRent((float) ($_POST['annual_farm_rent'] ?? 0));
                $redirectAfterSave('/?page=inventory', 'General farm annual rent updated. Daily live-bird rent share recalculated across all active flocks.');

            case 'add_general_expense':
                $farm->addGeneralFarmExpense($_POST);
                $redirectAfterSave('/?page=inventory', 'General farm overhead expense logged and shared across active live chickens.');

            case 'create_production_batch':
                $farm->createProductionBatch($_POST);
                $redirectAfterSave('/?page=production', 'New commercial production batch created.');

            case 'update_batch_overhead':
                $batchId = (int) ($_POST['production_batch_id'] ?? 0);
                $farm->updateProductionBatchConfig($batchId, $_POST);
                $redirectAfterSave('/?page=production', 'Fixed batch house rent overhead updated and amortized across surviving birds.');

            case 'add_production_daily_log':
                $farm->addProductionDailyLog($_POST);
                $redirectAfterSave('/?page=production', 'Daily telemetry recorded: mortality deducted, feed/meds deducted from inventory, and Live Cost per Bird updated.');

            case 'update_target_margin':
                $batchId = (int) ($_POST['production_batch_id'] ?? 0);
                $farm->updateProductionBatchConfig($batchId, $_POST);
                $redirectAfterSave('/?page=sales', 'Target profit margin updated and Recommended Selling Price per Bird recalculated.');

            case 'record_batch_sale':
                $farm->recordBatchSale($_POST);
                $redirectAfterSave('/?page=sales', 'Commercial bird sale recorded: live flock count deducted and realized revenue updated.');

            case 'record_sale_payment':
                $saleId = (int) ($_POST['sale_id'] ?? 0);
                $paymentAmount = (float) ($_POST['payment_amount'] ?? 0);
                $farm->recordSalePayment($saleId, $paymentAmount);
                $redirectAfterSave('/?page=sales', 'Customer balance payment recorded and receivables updated.');

            case 'ask_ai_ajax':
                header('Content-Type: application/json');
                $reply = $ai->ask((string) ($_POST['question'] ?? ''));
                $db->flush();
                echo json_encode($reply);
                exit;

            case 'mark_reminder_read':
                header('Content-Type: application/json');
                $res = $farm->markReminderAsRead((string) ($_POST['reminder_id'] ?? ''));
                $db->flush();
                echo json_encode($res);
                exit;

            case 'mark_all_reminders_read':
                header('Content-Type: application/json');
                $res = $farm->markAllRemindersRead();
                $db->flush();
                echo json_encode($res);
                exit;

            case 'ask_ai_question':
                $ai->ask((string) ($_POST['question'] ?? ''));
                $redirectAfterSave('/?page=ai');

            case 'clear_ai_chat':
                $ai->clearChatHistory();
                $redirectAfterSave('/?page=ai', 'Farm AI conversation history reset.');

            case 'save_ai_settings':
                $db->setSetting('gemini_api_key', trim((string) ($_POST['gemini_api_key'] ?? '')));
                $savedModel = trim((string) ($_POST['gemini_model'] ?? 'gemini-2.5-flash'));
                if ($savedModel === '' || $savedModel === 'gemini-3.8-flash') {
                    $savedModel = 'gemini-2.5-flash';
                }
                $db->setSetting('gemini_model', $savedModel);
                $redirectAfterSave('/?page=ai', 'Google Gemini AI settings saved successfully.');

            case 'add_ai_memory':
                $fact = trim((string) ($_POST['fact'] ?? ''));
                if ($fact !== '') {
                    $farm->addAiMemory($fact, 'user_instruction');
                    $redirectAfterSave('/?page=ai', 'New farm house rule learned and saved to AI memory.');
                }
                $redirectAfterSave('/?page=ai');

            case 'delete_ai_memory':
                $memId = (int) ($_POST['memory_id'] ?? 0);
                if ($memId > 0) {
                    $farm->deleteAiMemory($memId);
                    $redirectAfterSave('/?page=ai', 'Learned farm rule removed.');
                }
                $redirectAfterSave('/?page=ai');

            case 'add_fixed_asset':
                $farm->addFixedAsset($_POST);
                $redirectAfterSave('/?page=finance', 'Fixed farm asset added to capital register.');

            case 'delete_fixed_asset':
                $assetId = (int) ($_POST['asset_id'] ?? 0);
                if ($assetId > 0) {
                    $farm->deleteFixedAsset($assetId);
                    $redirectAfterSave('/?page=finance', 'Fixed asset removed from register.');
                }
                $redirectAfterSave('/?page=finance');

            case 'clear_all_farm_data':
                $confirmText = strtoupper(trim((string) ($_POST['confirm_clear'] ?? '')));
                if ($confirmText !== 'CLEAR') {
                    throw new InvalidArgumentException('Type CLEAR to confirm wiping all farm data.');
                }
                $farm->clearAllFarmData();
                $redirectAfterSave('/?page=dashboard', 'All farm data cleared. You are starting with a clean database.');

            case 'change_manager_password':
                $currentPwd = (string) ($_POST['current_password'] ?? '');
                $newPwd = (string) ($_POST['new_password'] ?? '');
                $confirmPwd = (string) ($_POST['confirm_password'] ?? '');
                if ($newPwd !== $confirmPwd) {
                    throw new InvalidArgumentException('New password and confirmation do not match.');
                }
                $farm->updateManagerPassword($currentPwd, $newPwd);
                $redirectAfterSave('/?page=' . urlencode($currentPage), 'Farm Manager password updated successfully.');

            case 'create_layer_flock':
                $farm->createLayerFlock($_POST);
                $redirectAfterSave('/?page=eggs', 'New layer flock added and ready for daily egg collection.');

            case 'retire_layer_flock':
                $farm->retireLayerFlock((int) ($_POST['layer_flock_id'] ?? 0));
                $redirectAfterSave('/?page=eggs', 'Layer flock marked as retired.');

            case 'record_layer_daily_log':
                $farm->recordLayerDailyLog($_POST);
                $redirectAfterSave('/?page=eggs', 'Daily egg collection and layer care logged to Egg Stockroom.');

            case 'transfer_eggs_to_incubator':
                $farm->transferEggsToIncubator($_POST);
                $redirectAfterSave('/?page=eggs', 'Eggs transferred from stockroom and loaded as an active Incubator batch.');

            case 'record_egg_sale':
                $farm->recordEggSale($_POST);
                $redirectAfterSave('/?page=eggs', 'Egg sale recorded and deducted from Egg Stockroom.');

            case 'record_egg_sale_payment':
                $farm->recordEggSalePayment(
                    (int) ($_POST['egg_sale_id'] ?? 0),
                    (float) ($_POST['payment_amount'] ?? 0)
                );
                $redirectAfterSave('/?page=eggs', 'Egg sale balance payment recorded.');

            case 'update_production_batch':
                $farm->updateProductionBatch((int) ($_POST['production_batch_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=production', 'Production batch updated successfully.');

            case 'merge_production_batches':
                $mRes = $farm->mergeProductionBatches(
                    (int) ($_POST['target_batch_id'] ?? 0),
                    (int) ($_POST['source_batch_id'] ?? 0),
                    $_POST
                );
                $redirectAfterSave('/?page=production', "Merged {$mRes['source_code']} into {$mRes['target_code']} (age gap: {$mRes['age_diff_days']}d). Combined live flock: " . number_format((int) $mRes['combined_live_birds']) . ' birds.');

            case 'update_production_daily_log':
                $farm->updateProductionDailyLog((int) ($_POST['log_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=production', 'Daily production log updated and inventory/bird counts resynced.');

            case 'update_layer_daily_log':
                $farm->updateLayerDailyLog((int) ($_POST['log_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=eggs', 'Daily layer egg log updated and store/flock counts resynced.');

            case 'update_incubation_batch':
                $farm->updateIncubationBatch((int) ($_POST['incubation_batch_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=incubation', 'Incubation batch updated successfully.');

            case 'update_inventory_item':
                $farm->updateInventoryItem((int) ($_POST['inventory_item_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=inventory', 'Inventory item updated and exact base-unit cost recalculated.');

            case 'restock_inventory_item':
                $farm->restockInventoryItem((int) ($_POST['inventory_item_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=inventory', 'Stock restocked successfully and weighted-average unit cost updated.');

            case 'add_inventory_waste':
                $farm->addInventoryWaste($_POST);
                $redirectAfterSave('/?page=inventory', 'Damaged / wasted stock subtracted from inventory and logged under General Overhead.');

            case 'auto_log_daily_feed':
                $res = $farm->autoLogDailyFeedForActiveFlocks($_POST['log_date'] ?? null);
                $autoMsg = $res['logged'] > 0
                    ? "Auto-logged daily age-rate feed & water for {$res['logged']} active flock(s) (" . implode(', ', $res['batches']) . ")" . ($res['skipped'] > 0 ? "; skipped {$res['skipped']} already logged/paused." : '.')
                    : ($res['skipped'] > 0 ? "All {$res['skipped']} active flock(s) already have telemetry logged (or paused) for {$res['date']}." : 'No active flocks available to auto-log.');
                $redirectAfterSave('/?page=production', $autoMsg);

            case 'save_auto_feed_settings':
                $farm->saveAutoFeedSettings($_POST);
                $redirectAfterSave('/?page=production', '24-hour automatic feed & water settings saved. Future daily auto-logs will use your updated settings.');

            case 'distribute_shared_water':
                $wRes = $farm->distributeSharedWaterToFlocks($_POST);
                $costPart = $wRes['total_cost'] > 0 ? (' (₦' . number_format($wRes['total_cost'], 2) . ')') : '';
                $redirectAfterSave('/?page=production', $wRes['shared']
                    ? "Disbursed {$wRes['total_liters']} L water{$costPart} proportionally across {$wRes['flocks_count']} active flock(s) by live bird count."
                    : "Logged {$wRes['total_liters']} L water{$costPart} to selected flock.");

            case 'upload_library_pdf':
                $farm->addResearchLibraryItem($_POST, $_FILES['pdf_file'] ?? null);
                $redirectAfterSave('/?page=reports&tab=library', 'PDF added to your Research & Veterinary Library.');

            case 'delete_library_pdf':
                $farm->deleteResearchLibraryItem((int) ($_POST['library_id'] ?? 0));
                $redirectAfterSave('/?page=reports&tab=library', 'Custom PDF removed from your Research Library.');

            case 'update_inventory_waste':
                $farm->updateInventoryWaste((int) ($_POST['waste_id'] ?? 0), $_POST);
                $redirectAfterSave('/?page=inventory', 'Stock waste record updated and inventory balance resynced.');

            case 'delete_inventory_waste':
                $farm->deleteInventoryWaste((int) ($_POST['waste_id'] ?? 0));
                $redirectAfterSave('/?page=inventory', 'Stock waste record deleted and quantity refunded back to store inventory.');
        }
    } catch (Throwable $e) {
        $setFlash('flash_error', $e->getMessage());
        header('Location: /?page=' . urlencode($currentPage));
        exit;
    }
}

$flashSuccess = $isPrefetchRequest ? null : $consumeFlash('flash_success');
$flashError = $isPrefetchRequest ? null : $consumeFlash('flash_error');

$viewMap = [
    'dashboard' => 'dashboard.index',
    'incubation' => 'incubation.index',
    'layers' => 'layers.index',
    'eggs' => 'eggs.index',
    'inventory' => 'inventory.index',
    'production' => 'production.index',
    'sales' => 'sales.index',
    'finance' => 'finance.index',
    'reports' => 'reports.index',
    'ai' => 'ai.index',
];

if ($isPartialRequest) {
    $partialData = [
        'currentPage' => $currentPage,
        'summary' => in_array($currentPage, ['dashboard', 'sales', 'reports'], true) ? $farm->getExecutiveSummary() : [],
        'incubationBatches' => in_array($currentPage, ['dashboard', 'incubation', 'reports'], true) ? $farm->getIncubationBatchesEnriched() : [],
        'inventoryItems' => in_array($currentPage, ['dashboard', 'inventory', 'layers', 'production', 'reports', 'ai'], true) ? $farm->getInventoryItemsEnriched() : [],
        'productionBatches' => in_array($currentPage, ['dashboard', 'production', 'sales', 'reports'], true) ? $farm->getProductionBatchesEnriched() : [],
        'layersOverview' => in_array($currentPage, ['layers', 'eggs', 'reports'], true) ? $farm->getLayersOverview() : [],
        'generalRent' => in_array($currentPage, ['inventory', 'production', 'reports'], true) ? $farm->getGeneralRentMetrics() : [],
        'autoFeedSettings' => $currentPage === 'production' ? $farm->getAutoFeedSettings() : [],
        'generalExpenses' => in_array($currentPage, ['inventory', 'reports'], true) ? $farm->getGeneralFarmExpenses() : [],
        'inventoryWasteLogs' => in_array($currentPage, ['inventory', 'reports'], true) ? $farm->getInventoryWasteLogs() : [],
        'wholeFarmFinancials' => in_array($currentPage, ['finance', 'reports'], true) ? $farm->getWholeFarmFinancials() : [],
        'libraryItems' => $currentPage === 'reports' ? $farm->getResearchLibraryItems() : [],
        'salesRecords' => $currentPage === 'reports' ? $db->getTable('batch_sales') : [],
        'reminders' => [],
        'aiChatHistory' => $currentPage === 'ai' ? $ai->getChatHistory() : [],
        'aiMemories' => $currentPage === 'ai' ? $farm->getAiMemories() : [],
        'geminiApiKey' => (string) $db->getSetting('gemini_api_key', ''),
        'geminiModel' => ((string) $db->getSetting('gemini_model', 'gemini-2.5-flash') === 'gemini-3.8-flash') ? 'gemini-2.5-flash' : (string) $db->getSetting('gemini_model', 'gemini-2.5-flash'),
        'flashSuccess' => $flashSuccess,
        'flashError' => $flashError,
    ];
    $partial = $blade->renderPartial($viewMap[$currentPage], $partialData);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    echo json_encode([
        'ok' => true,
        'page' => $currentPage,
        'title' => $partial['title'],
        'html' => $partial['content'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$viewData = [
    'currentPage' => $currentPage,
    'summary' => $farm->getExecutiveSummary(),
    'incubationBatches' => $farm->getIncubationBatchesEnriched(),
    'inventoryItems' => $farm->getInventoryItemsEnriched(),
    'productionBatches' => $farm->getProductionBatchesEnriched(),
    'layersOverview' => in_array($currentPage, ['layers', 'eggs', 'finance', 'reports'], true) ? $farm->getLayersOverview() : [],
    'generalRent' => in_array($currentPage, ['inventory', 'production', 'finance', 'reports'], true) ? $farm->getGeneralRentMetrics() : [],
    'autoFeedSettings' => $currentPage === 'production' ? $farm->getAutoFeedSettings() : [],
    'generalExpenses' => in_array($currentPage, ['inventory', 'finance', 'reports'], true) ? $farm->getGeneralFarmExpenses() : [],
    'inventoryWasteLogs' => in_array($currentPage, ['inventory', 'reports'], true) ? $farm->getInventoryWasteLogs() : [],
    'wholeFarmFinancials' => in_array($currentPage, ['finance', 'reports'], true) ? $farm->getWholeFarmFinancials() : [],
    'libraryItems' => $currentPage === 'reports' ? $farm->getResearchLibraryItems() : [],
    'salesRecords' => $currentPage === 'reports' ? $db->getTable('batch_sales') : [],
    'reminders' => $farm->getActiveReminders(),
    'aiChatHistory' => $currentPage === 'ai' ? $ai->getChatHistory() : [],
    'aiMemories' => $currentPage === 'ai' ? $farm->getAiMemories() : [],
    'geminiApiKey' => (string) $db->getSetting('gemini_api_key', ''),
    'geminiModel' => ((string) $db->getSetting('gemini_model', 'gemini-2.5-flash') === 'gemini-3.8-flash') ? 'gemini-2.5-flash' : (string) $db->getSetting('gemini_model', 'gemini-2.5-flash'),
    'flashSuccess' => $flashSuccess,
    'flashError' => $flashError,
];

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
echo $blade->render($viewMap[$currentPage], $viewData);
