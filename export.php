<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/classes/StockManager.php';

exigerConnexion();

$stockManager = new StockManager();
$stockManager->exporterStockCSV();
exit;
