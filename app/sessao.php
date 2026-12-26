<?php
// Início de sessão, utilizadores e proteção dos formulários.

const DIAS_SESSAO = 14;
const SENHA_MIN = 10;

function https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function por_cookie(string $valor, int $expira): void
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
    setcookie('crm_sessao', $valor, ['expires' => $expira, 'path' => $dir, 'secure' => https(), 'httponly' => true, 'samesite' => 'Lax']);
}

function ficha_sessao(): string
{
    $t = $_COOKIE['crm_sessao'] ?? '';
    return is_string($t) ? $t : '';
}

function utilizador(): ?array
{
    static $u = false;
    if ($u === false) {
        $t = ficha_sessao();
        $u = $t === '' ? null : linha(
            'SELECT u.id, u.nome, u.email, u.admin, s.expira FROM sessoes s JOIN utilizadores u ON u.id = s.utilizador WHERE s.chave = ? AND s.expira > ?',
            [hash('sha256', $t), time()]
        );
        // Prolonga a sessão de quem usa o CRM, no máximo uma vez por dia.
        if ($u && $u['expira'] < time() + (DIAS_SESSAO - 1) * 86400) {
            $fim = time() + DIAS_SESSAO * 86400;
            correr('UPDATE sessoes SET expira = ? WHERE chave = ?', [$fim, hash('sha256', $t)]);
            por_cookie($t, $fim);
        }
    }
    return $u;
}

function abrir_sessao(int $id): void
{
    $t = bin2hex(random_bytes(32));
    $fim = time() + DIAS_SESSAO * 86400;
    correr('DELETE FROM sessoes WHERE expira < ?', [time()]);
    correr('INSERT INTO sessoes (chave, utilizador, expira) VALUES (?, ?, ?)', [hash('sha256', $t), $id, $fim]);
    por_cookie($t, $fim);
}

function csrf(): string
{
    return hash_hmac('sha256', 'formulario', ficha_sessao());
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function csrf_valido(): bool
{
    return hash_equals(csrf(), post('csrf'));
}

function post(string $k): string
{
    return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
}

// As palavras-passe não são aparadas: um espaço pode fazer parte delas.
function post_senha(string $k): string
{
    return isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : '';
}

function erro_utilizador(string $nome, string $email, string $senha): string
{
    if ($nome === '') {
        return 'Falta o nome.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'O e-mail não é válido.';
    }
    return erro_senha($senha);
}

function erro_senha(string $s): string
{
    if (mb_strlen($s) < SENHA_MIN) {
        return 'A palavra-passe precisa de pelo menos ' . SENHA_MIN . ' caracteres.';
    }
    // O bcrypt ignora o que passa dos 72 bytes.
    return strlen($s) > 72 ? 'A palavra-passe é demasiado longa.' : '';
}

function mudar_senha(int $id, string $senha): void
{
    correr('UPDATE utilizadores SET senha = ? WHERE id = ?', [password_hash($senha, PASSWORD_BCRYPT), $id]);
    correr('DELETE FROM sessoes WHERE utilizador = ?', [$id]);
}

function tentar_entrar(string $email, string $senha): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    correr('DELETE FROM tentativas WHERE quando < ?', [time() - 900]);
    if (linha('SELECT COUNT(*) AS n FROM tentativas WHERE ip = ?', [$ip])['n'] >= 10) {
        return 'Demasiadas tentativas. Espere 15 minutos e volte a tentar.';
    }
    $u = linha('SELECT id, senha FROM utilizadores WHERE email = ?', [$email]);
    // Compara sempre, para o tempo de resposta não revelar que e-mails existem.
    $certa = password_verify($senha, $u['senha'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$u || !$certa) {
        correr('INSERT INTO tentativas (ip, quando) VALUES (?, ?)', [$ip, time()]);
        return 'E-mail ou palavra-passe incorretos.';
    }
    correr('DELETE FROM tentativas WHERE ip = ?', [$ip]);
    abrir_sessao((int) $u['id']);
    return '';
}

/**
 * Recuperação para quem perdeu o acesso: quem tem acesso aos ficheiros cria
 * dados/repor.txt com o e-mail na primeira linha e a nova palavra-passe na segunda.
 */
function repor_senha_por_ficheiro(): void
{
    $f = DADOS . '/repor.txt';
    if (!is_file($f)) {
        return;
    }
    $L = preg_split('/\r?\n/', (string) file_get_contents($f));
    if (!@unlink($f)) {
        throw new ErroVisivel('Apague o ficheiro dados/repor.txt e volte a abrir o CRM.');
    }
    $u = linha('SELECT id FROM utilizadores WHERE email = ?', [trim($L[0] ?? '')]);
    if ($u && erro_senha($L[1] ?? '') === '') {
        mudar_senha((int) $u['id'], $L[1]);
    }
}
