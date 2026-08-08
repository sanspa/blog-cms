<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Database;

//Start session untuk flash messages
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

//Autoload
require_once __DIR__. '/../vendor/autoload.php';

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