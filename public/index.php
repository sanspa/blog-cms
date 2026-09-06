<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Database;
use App\Core\ErrorHandler;
use App\Core\SessionHelper;

//Autoload
require_once __DIR__. '/../vendor/autoload.php';

$appConfig = require __DIR__ . '/../config/config.php';
$debug = filter_var(
    $appConfig['app_debug'],
    FILTER_VALIDATE_BOOLEAN
);

$errorHandler = new ErrorHandler(
    $debug,
    __DIR__ . '/../logs/app.log'
);

$errorHandler->register();
//Start session dengan konfigurasi aman
SessionHelper::start();

//load config
$config = require __DIR__. '/../config/database.php';

//Initialize core components
$db = new Database([
    'host' => $config['host'],
    'port' => $config['port'],
    'name' => $config['name'],
    'user' => $config['user'],
    'pass' => $config['pass'],
    'charset' => $config['charset'],
]);

$router = new App();

require __DIR__. '/../routes/web.php';

//Handle request
$router->run();