<?php
// Ponto de entrada. Todo o código está em app/ e todos os dados em dados/.
if (PHP_VERSION_ID < 70400) {
    http_response_code(500);
    exit('O CRM precisa do PHP 7.4 ou superior. Este servidor tem a versao ' . PHP_VERSION . '.');
}
require __DIR__ . '/app/arranque.php';
