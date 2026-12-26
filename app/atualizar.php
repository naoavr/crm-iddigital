<?php
// Atualizações a partir do GitHub. Substitui só o código: a pasta dados nunca é tocada,
// a não ser para lhe juntar uma cópia de segurança.

const ORIGEM = [
    'versao' => 'https://raw.githubusercontent.com/naoavr/crm-iddigital/HEAD/app/versao.json',
    'zip' => 'https://codeload.github.com/naoavr/crm-iddigital/zip/HEAD',
];
const COPIAS_GUARDADAS = 5;

function origem(string $k): string
{
    return config()['origem'][$k] ?? ORIGEM[$k];
}

function descarregar(string $url, int $segundos): string
{
    $r = false;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => $segundos, CURLOPT_USERAGENT => 'crm-atualizador', CURLOPT_FAILONERROR => true]);
        $r = curl_exec($c);
        if ($r === false) {
            error_log('CRM: ' . $url . ': ' . curl_error($c));
        }
    } else {
        $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $segundos, 'user_agent' => 'crm-atualizador']]));
    }
    if (!is_string($r) || $r === '') {
        throw new ErroVisivel('Não foi possível falar com o GitHub. Confirme que o repositório está público e que o alojamento permite ligações para fora.');
    }
    return $r;
}

function versao_remota(int $segundos = 15): array
{
    $v = json_decode(descarregar(origem('versao'), $segundos), true);
    if (!is_array($v) || !preg_match('/^\d+\.\d+\.\d+$/', $v['versao'] ?? '')) {
        throw new ErroVisivel('O GitHub não devolveu uma versão válida do CRM.');
    }
    return $v;
}

// Pergunta ao GitHub no máximo de 12 em 12 horas.
function versao_nova_em_cache(): ?string
{
    $x = linha("SELECT valor FROM meta WHERE chave = 'atualizacao'");
    $c = $x ? json_decode($x['valor'], true) : null;
    if (!$c || $c['quando'] < time() - 43200) {
        try {
            $v = versao_remota(6)['versao'];
        } catch (ErroVisivel $e) {
            $v = $c['versao'] ?? '0.0.0';
        }
        $c = ['quando' => time(), 'versao' => $v];
        correr("REPLACE INTO meta (chave, valor) VALUES ('atualizacao', ?)", [json_encode($c)]);
    }
    return version_compare($c['versao'], versao_local()['versao'], '>') ? $c['versao'] : null;
}

function apagar_pasta(string $d): void
{
    if (!is_dir($d)) {
        return;
    }
    foreach (scandir($d) as $f) {
        if ($f !== '.' && $f !== '..') {
            is_dir("$d/$f") && !is_link("$d/$f") ? apagar_pasta("$d/$f") : unlink("$d/$f");
        }
    }
    rmdir($d);
}

// Lê do zip apenas index.php e app/. Tudo o resto fica de fora, incluindo uma eventual pasta dados.
function ler_zip(string $ficheiro): array
{
    $z = new ZipArchive();
    if ($z->open($ficheiro) !== true) {
        throw new ErroVisivel('O ficheiro recebido do GitHub não é válido.');
    }
    $F = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
        $nome = $z->getNameIndex($i);
        $rel = substr($nome, (int) strpos($nome, '/') + 1);
        if (substr($nome, -1) === '/' || ($rel !== 'index.php' && strpos($rel, 'app/') !== 0)) {
            continue;
        }
        if (!preg_match('#^[A-Za-z0-9._/-]+$#', $rel) || preg_match('#(^|/)\.\.?(/|$)#', $rel)) {
            throw new ErroVisivel('O ficheiro recebido do GitHub tem nomes inválidos.');
        }
        $t = $z->getFromIndex($i);
        if ($t === false) {
            throw new ErroVisivel('O ficheiro recebido do GitHub está danificado.');
        }
        $F[$rel] = $t;
    }
    $z->close();
    return $F;
}

function verificar_versao(array $F): array
{
    foreach (['index.php', 'app/arranque.php', 'app/base.php', 'app/atualizar.php', 'app/crm.html', 'app/versao.json'] as $f) {
        if (!isset($F[$f])) {
            throw new ErroVisivel('A versão do GitHub está incompleta: falta ' . $f . '.');
        }
    }
    foreach ($F as $f => $t) {
        if (substr($f, -4) === '.php') {
            try {
                token_get_all($t, TOKEN_PARSE);
            } catch (ParseError $e) {
                throw new ErroVisivel('A versão do GitHub tem um erro em ' . $f . ', linha ' . $e->getLine() . '.');
            }
        }
    }
    $v = json_decode($F['app/versao.json'], true);
    if (version_compare(PHP_VERSION, $v['php'] ?? '7.4.0', '<')) {
        throw new ErroVisivel('Esta versão precisa do PHP ' . $v['php'] . ' ou superior.');
    }
    return $v;
}

function atualizar(): string
{
    if (!is_writable(RAIZ) || !is_writable(RAIZ . '/app') || !is_writable(RAIZ . '/index.php')) {
        throw new ErroVisivel('O PHP não tem permissão para escrever na pasta do CRM.');
    }
    @set_time_limit(180);
    ignore_user_abort(true);
    $tranca = fopen(DADOS . '/atualizar.lock', 'c');
    if (!flock($tranca, LOCK_EX | LOCK_NB)) {
        throw new ErroVisivel('Já há uma atualização a decorrer.');
    }

    $tmp = DADOS . '/descarga-' . bin2hex(random_bytes(8)) . '.zip';
    $novo = RAIZ . '/app.novo';
    try {
        file_put_contents($tmp, descarregar(origem('zip'), 90));
        $F = ler_zip($tmp);
        $v = verificar_versao($F);
        $antiga = versao_local()['versao'];
        if (!version_compare($v['versao'], $antiga, '>')) {
            throw new ErroVisivel('O CRM já está na versão mais recente (' . $antiga . ').');
        }

        apagar_pasta($novo);
        foreach ($F as $f => $t) {
            if ($f === 'index.php') {
                continue;
            }
            $para = $novo . substr($f, 3);
            if (!is_dir(dirname($para))) {
                mkdir(dirname($para), 0755, true);
            }
            if (file_put_contents($para, $t) !== strlen($t)) {
                throw new ErroVisivel('Não há espaço ou permissão para guardar a nova versão.');
            }
        }

        // A cópia de segurança fica feita antes de mudar qualquer ficheiro em uso.
        $copia = DADOS . '/copias/' . gmdate('Ymd-His') . '-v' . $antiga . '-' . bin2hex(random_bytes(8));
        if (!mkdir($copia, 0755, true)) {
            throw new ErroVisivel('Não foi possível criar a cópia de segurança.');
        }
        copiar_bd($copia . '/' . basename(config()['bd']));
        copy(DADOS . '/config.php', $copia . '/config.php');
        @chmod($copia . '/config.php', 0600);
        copy(RAIZ . '/index.php', $copia . '/index.php');

        if (!rename(RAIZ . '/app', $copia . '/app')) {
            throw new ErroVisivel('Não foi possível trocar os ficheiros do CRM.');
        }
        if (!rename($novo, RAIZ . '/app')) {
            rename($copia . '/app', RAIZ . '/app');
            throw new ErroVisivel('Não foi possível trocar os ficheiros do CRM. Ficou a versão anterior.');
        }
        if (file_get_contents(RAIZ . '/index.php') !== $F['index.php']) {
            file_put_contents(RAIZ . '/index.php', $F['index.php'], LOCK_EX);
        }
        if (function_exists('opcache_invalidate')) {
            foreach (array_keys($F) as $f) {
                @opcache_invalidate(RAIZ . '/' . $f, true);
            }
        }
        $C = glob(DADOS . '/copias/*', GLOB_ONLYDIR);
        sort($C);
        foreach (array_slice($C, 0, -COPIAS_GUARDADAS) as $velha) {
            apagar_pasta($velha);
        }
        return $v['versao'];
    } finally {
        @unlink($tmp);
        apagar_pasta($novo);
        flock($tranca, LOCK_UN);
        fclose($tranca);
    }
}
