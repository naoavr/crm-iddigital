<?php
// Leitura e escrita dos registos, em JSON.

function responder(array $r, int $estado = 200): void
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
}

(function () {
    $u = utilizador();
    if (!$u) {
        responder(['erro' => 'sessao'], 401);
        return;
    }
    // Outro site não consegue enviar este cabeçalho em nome do utilizador.
    if (($_SERVER['HTTP_X_CRM'] ?? '') !== '1') {
        responder(['erro' => 'pedido'], 400);
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['atualizacao'])) {
            require __DIR__ . '/atualizar.php';
            responder(['nova' => $u['admin'] ? versao_nova_em_cache() : null]);
            return;
        }
        if (isset($_GET['demo'])) {
            require __DIR__ . '/demo.php';
            responder(['registos' => dados_demo()]);
            return;
        }
        $desde = max(0, (int) ($_GET['desde'] ?? 0));
        $L = linhas('SELECT colecao, id, dados, apagado, rev FROM registos WHERE rev > ? ORDER BY rev', [$desde]);
        $rev = $L ? end($L)['rev'] : $desde;
        $saida = array_map(function ($x) {
            return [$x['colecao'], $x['id'], $x['rev'], $x['apagado'] ? null : json_decode($x['dados'])];
        }, $L);
        responder(['rev' => $rev, 'versao' => versao_local()['versao'], 'registos' => $saida]);
        return;
    }

    $corpo = (string) file_get_contents('php://input');
    $p = strlen($corpo) <= 1000000 ? json_decode($corpo) : null;
    if (!$p instanceof stdClass) {
        responder(['erro' => 'pedido'], 400);
        return;
    }
    $op = $p->op ?? '';

    if ($op === 'email') {
        require __DIR__ . '/correio.php';
        try {
            enviar_email((string) ($p->para ?? ''), (string) ($p->assunto ?? ''), (string) ($p->texto ?? ''));
            responder(['ok' => true]);
        } catch (ErroVisivel $e) {
            responder(['erro' => 'email', 'mensagem' => $e->getMessage()], 422);
        }
        return;
    }

    $col = $p->colecao ?? '';
    $id = $p->id ?? '';
    if (!in_array($op, ['criar', 'mudar', 'apagar'], true) || !in_array($col, COLECOES, true)
        || !is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)
        || ($op !== 'apagar' && !(($p->dados ?? null) instanceof stdClass))) {
        responder(['erro' => 'pedido'], 400);
        return;
    }

    $bd = bd();
    $bd->exec('BEGIN IMMEDIATE');
    try {
        $x = linha('SELECT dados, apagado, rev FROM registos WHERE colecao = ? AND id = ?', [$col, $id]);
        $existe = $x && !$x['apagado'];
        $erro = '';
        $dados = null;
        if ($op === 'apagar') {
            // Fica só a marca de que foi apagado, sem o conteúdo, para os outros ecrãs saberem.
            $rev = $existe ? guardar_registo($col, $id, '{}', 1, (int) $u['id']) : (int) ($x['rev'] ?? 0);
        } elseif ($op === 'mudar' && !$existe) {
            $erro = 'nao_existe';
        } else {
            $dados = $op === 'mudar' ? json_decode($x['dados']) : new stdClass();
            foreach (get_object_vars($p->dados) as $k => $v) {
                $dados->$k = $v;
            }
            unset($dados->id);
            $num = $dados->numero ?? '';
            if (($col === 'invoices' || $col === 'propostas') && $num !== '') {
                foreach (linhas('SELECT id, dados FROM registos WHERE colecao = ? AND apagado = 0 AND id <> ?', [$col, $id]) as $y) {
                    if ((json_decode($y['dados'])->numero ?? null) === $num) {
                        $erro = 'numero_usado';
                        break;
                    }
                }
            }
            if ($erro === '') {
                $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
                $rev = guardar_registo($col, $id, $json, 0, (int) $u['id']);
            }
        }
        $bd->exec($erro === '' ? 'COMMIT' : 'ROLLBACK');
    } catch (Throwable $e) {
        $bd->exec('ROLLBACK');
        throw $e;
    }
    if ($erro !== '') {
        responder(['erro' => $erro], 409);
        return;
    }
    responder(['rev' => $rev, 'dados' => $dados]);
})();
