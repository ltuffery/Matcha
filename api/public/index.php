<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/../src/bootstrap.php';

$_SERVER['SCRIPT_NAME'] = 'index.php';

Flight::start();