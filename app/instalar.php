<?php
// Primeira abertura: verifica o servidor, cria a base de dados e o administrador.

$faltas = [];
if (!class_exists('SQLite3')) {
    $faltas[] = 'Ative a extensão sqlite3 do PHP.';
}
if (!class_exists('ZipArchive')) {
    $faltas[] = 'Ative a extensão zip do PHP, usada nas atualizações.';
}
if (!extension_loaded('openssl') || (!function_exists('curl_init') && !ini_get('allow_url_fopen'))) {
    $faltas[] = 'Ative as extensões openssl e curl do PHP, usadas para falar com o GitHub.';
}
if (!is_writable(is_dir(DADOS) ? DADOS : RAIZ)) {
    $faltas[] = 'Dê permissão de escrita ao PHP na pasta do CRM.';
}
if ($faltas) {
    http_response_code(500);
    pagina('Falta preparar o servidor', '<ul><li>' . implode('</li><li>', array_map('h', $faltas)) . '</li></ul><p>Pode pedir isto ao apoio do seu alojamento. Depois recarregue a página.</p>');
    return;
}

// Uma base de dados sem config.php é uma instalação incompleta ou mal copiada, não uma nova.
if (glob(DADOS . '/crm-*.sqlite')) {
    throw new ErroVisivel('A pasta dados já tem uma base de dados, mas falta o ficheiro config.php. Reponha-o a partir de uma cópia. Para começar do zero, mude o nome da pasta dados.');
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha = post_senha('senha');
    $erro = post('empresa') === '' ? 'Falta o nome da empresa.' : erro_utilizador(post('nome'), post('email'), $senha);
    if ($erro === '' && $senha !== post_senha('senha2')) {
        $erro = 'As duas palavras-passe são diferentes.';
    }
    if ($erro === '') {
        if (!is_dir(DADOS) && !mkdir(DADOS, 0755)) {
            throw new ErroVisivel('Não foi possível criar a pasta dados.');
        }
        copy(__DIR__ . '/.htaccess', DADOS . '/.htaccess');
        file_put_contents(DADOS . '/index.html', '');
        file_put_contents(DADOS . '/teste.txt', 'crm');
        // O nome do ficheiro não se adivinha, mesmo num servidor que ignore o .htaccess.
        $nome = 'crm-' . bin2hex(random_bytes(16)) . '.sqlite';
        // O modo "x" garante que só uma instalação simultânea fica com o config.php.
        $f = @fopen(DADOS . '/config.php', 'x');
        if (!$f) {
            throw new ErroVisivel('O CRM já foi instalado. Recarregue a página.');
        }
        try {
            $bd = ligar_bd(DADOS . '/' . $nome, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
            @chmod(DADOS . '/' . $nome, 0600);
            migrar($bd);
            correr('INSERT INTO utilizadores (nome, email, senha, admin, criado) VALUES (?, ?, ?, 1, ?)', [post('nome'), post('email'), password_hash($senha, PASSWORD_BCRYPT), gmdate('c')], $bd);
            $bd->close();
            fwrite($f, texto_config(['bd' => $nome, 'instalado' => gmdate('c')]));
            fclose($f);
            @chmod(DADOS . '/config.php', 0600);
        } catch (Throwable $e) {
            @unlink(DADOS . '/config.php');
            @unlink(DADOS . '/' . $nome);
            throw $e;
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate(DADOS . '/config.php', true);
        }
        guardar_registo('empresa', 'dados', json_encode(['nome' => post('empresa'), 'email' => post('email'), 'criado' => date('Y-m-d')], JSON_UNESCAPED_UNICODE), 0, 1);
        abrir_sessao(1);
        ir('./');
        return;
    }
}

pagina('Instalar o CRM', '<p>Crie a conta de administrador. Os dados ficam só neste servidor, na pasta dados.</p>' . aviso($erro)
    . (https() ? '' : aviso('Este endereço não usa HTTPS. Ative o certificado no seu alojamento antes de guardar dados de clientes.'))
    . '<form method="post">'
    . campo('empresa', 'Nome da empresa', post('empresa'), 'text', 'required')
    . campo('nome', 'O seu nome', post('nome'), 'text', 'required autocomplete="name"')
    . campo('email', 'E-mail', post('email'), 'email', 'required autocomplete="username"')
    . campo('senha', 'Palavra-passe, com pelo menos ' . SENHA_MIN . ' caracteres', '', 'password', 'required minlength="' . SENHA_MIN . '" autocomplete="new-password"')
    . campo('senha2', 'Repita a palavra-passe', '', 'password', 'required autocomplete="new-password"')
    . '<button class="pri">Instalar</button></form>');
