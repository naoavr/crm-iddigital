<?php
// Prepara o pedido e escolhe a página.
define('RAIZ', dirname(__DIR__));
define('DADOS', RAIZ . '/dados');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('serialize_precision', '-1');
if (!extension_loaded('mbstring')) {
    http_response_code(500);
    exit('O CRM precisa da extensao mbstring do PHP. Peca ao seu alojamento para a ativar.');
}
mb_internal_encoding('UTF-8');

require __DIR__ . '/base.php';
require __DIR__ . '/sessao.php';
require __DIR__ . '/paginas.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$rota = isset($_GET['r']) && is_string($_GET['r']) ? $_GET['r'] : '';

try {
    if (!instalado()) {
        require __DIR__ . '/instalar.php';
        exit;
    }
    repor_senha_por_ficheiro();
    switch ($rota) {
        case 'entrar':
            pagina_entrar();
            break;
        case 'sair':
            pagina_sair();
            break;
        case 'api':
            require __DIR__ . '/api.php';
            break;
        case 'definicoes':
            require __DIR__ . '/definicoes.php';
            break;
        case '':
            pagina_crm();
            break;
        default:
            http_response_code(404);
            pagina('Página não encontrada', '<p><a href="./">Voltar ao CRM</a></p>');
    }
} catch (Throwable $e) {
    error_log('CRM: ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if ($rota === 'api') {
        header('Content-Type: application/json; charset=utf-8');
        echo '{"erro":"interno"}';
    } else {
        $m = $e instanceof ErroVisivel ? $e->getMessage() : 'Ocorreu um erro no servidor. O detalhe ficou no registo de erros do PHP.';
        pagina('Não foi possível abrir o CRM', '<p>' . h($m) . '</p>');
    }
}
