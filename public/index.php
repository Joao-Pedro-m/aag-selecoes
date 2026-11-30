<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Config/Bootstrap.php';

use App\Controllers\AppController;

$controller = new AppController();
$controller->handlePost();

$activeTab = $controller->resolveTab();
$data = $controller->buildViewData($activeTab);

extract($data, EXTR_SKIP);

$viewsDir = dirname(__DIR__) . '/views';

require $viewsDir . '/layout/header.php';

if (!$tabAccessAllowed) {
    require $viewsDir . '/layout/access_denied.php';
} else {
    $tabFile = $viewsDir . '/tabs/' . $activeTab . '.php';
    if (is_file($tabFile)) {
        require $tabFile;
    } else {
        require $viewsDir . '/tabs/dashboard.php';
    }
}

require $viewsDir . '/layout/footer.php';
