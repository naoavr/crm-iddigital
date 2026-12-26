<?php
// Moldura das páginas simples, entrada, saída e o próprio CRM.

function pagina(string $titulo, string $corpo, bool $larga = false, string $script = ''): void
{
    $n = base64_encode(random_bytes(12));
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; connect-src 'self'; script-src 'nonce-$n'; form-action 'self'; base-uri 'none'");
    $css = (string) file_get_contents(__DIR__ . '/paginas.css');
    echo '<!DOCTYPE html><html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>'
        . h($titulo) . '</title><style>' . $css . '</style></head><body' . ($larga ? ' class="larga"' : '') . '><main><h1>' . h($titulo) . '</h1>' . $corpo . '</main>'
        . ($script !== '' ? "<script nonce=\"$n\">$script</script>" : '') . '</body></html>';
}

function campo(string $nome, string $etiqueta, string $valor = '', string $tipo = 'text', string $extra = ''): string
{
    return '<label>' . h($etiqueta) . '<input name="' . h($nome) . '" type="' . h($tipo) . '" value="' . h($valor) . '" ' . $extra . '></label>';
}

function aviso(string $m, string $tipo = 'erro'): string
{
    return $m === '' ? '' : '<p class="' . $tipo . '" role="' . ($tipo === 'erro' ? 'alert' : 'status') . '">' . h($m) . '</p>';
}

function ir(string $url): void
{
    header('Location: ' . $url, true, 303);
}

function pagina_entrar(): void
{
    $erro = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $erro = tentar_entrar(post('email'), post_senha('senha'));
        if ($erro === '') {
            ir('./');
            return;
        }
        http_response_code(403);
    } elseif (utilizador()) {
        ir('./');
        return;
    }
    pagina('Entrar no CRM', aviso($erro) . '<form method="post" action="?r=entrar">'
        . campo('email', 'E-mail', post('email'), 'email', 'required autocomplete="username" autofocus')
        . campo('senha', 'Palavra-passe', '', 'password', 'required autocomplete="current-password"')
        . '<button class="pri">Entrar</button></form>');
}

function pagina_sair(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
        correr('DELETE FROM sessoes WHERE chave = ?', [hash('sha256', ficha_sessao())]);
        por_cookie('', 1);
    }
    ir('?r=entrar');
}

// Serve app/crm.html e junta-lhe a ligação à base de dados desta instalação.
function pagina_crm(): void
{
    $u = utilizador();
    if (!$u) {
        ir('?r=entrar');
        return;
    }
    $n = base64_encode(random_bytes(12));
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; script-src 'nonce-$n'; form-action 'self'; base-uri 'none'");
    $crm = json_encode([
        'nome' => $u['nome'],
        'admin' => (bool) $u['admin'],
        'versao' => versao_local()['versao'],
        'email' => !empty(config()['smtp']['servidor']),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    $html = str_replace('<script>', "<script nonce=\"$n\">", (string) file_get_contents(__DIR__ . '/crm.html'));
    $ponte = "<meta name=\"robots\" content=\"noindex\"><script nonce=\"$n\">self.CRM=$crm;\n" . file_get_contents(__DIR__ . '/ponte.js') . '</script></head>';
    $p = strpos($html, '</head>');
    echo substr($html, 0, $p) . $ponte . substr($html, $p + 7);
}
