<?php
// Configuração e base de dados SQLite3.

const COLECOES = ['clientes', 'oportunidades', 'propostas', 'projetos', 'invoices', 'renovacoes', 'contactos', 'empresa'];

// Mensagem escrita para quem usa o CRM, segura para mostrar no ecrã.
class ErroVisivel extends RuntimeException
{
}

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function instalado(): bool
{
    return is_file(DADOS . '/config.php');
}

function config(): array
{
    static $c = null;
    if ($c === null) {
        $c = require DADOS . '/config.php';
        if (!is_array($c) || empty($c['bd'])) {
            throw new ErroVisivel('O ficheiro dados/config.php está danificado. Reponha-o a partir de uma cópia.');
        }
    }
    return $c;
}

function texto_config(array $c): string
{
    return "<?php\n// Configuração desta instalação. Não partilhar.\nreturn " . var_export($c, true) . ";\n";
}

function guardar_config(array $c): void
{
    $f = DADOS . '/config.php';
    $t = DADOS . '/config-' . bin2hex(random_bytes(6)) . '.php';
    if (file_put_contents($t, texto_config($c)) === false) {
        throw new ErroVisivel('Não foi possível escrever na pasta dados.');
    }
    @chmod($t, 0600);
    if (!rename($t, $f)) {
        @unlink($t);
        throw new ErroVisivel('Não foi possível guardar a configuração.');
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($f, true);
    }
}

function versao_local(): array
{
    return json_decode((string) file_get_contents(__DIR__ . '/versao.json'), true);
}

function ligar_bd(string $ficheiro, int $modo = SQLITE3_OPEN_READWRITE): SQLite3
{
    $bd = new SQLite3($ficheiro, $modo);
    $bd->enableExceptions(true);
    $bd->busyTimeout(8000);
    return $bd;
}

function bd(): SQLite3
{
    static $bd = null;
    if ($bd === null) {
        $f = DADOS . '/' . basename(config()['bd']);
        // Nunca cria uma base vazia por cima de uma instalação que perdeu o ficheiro.
        if (!is_file($f)) {
            throw new ErroVisivel('Falta o ficheiro da base de dados na pasta dados. Reponha-o a partir de uma cópia de segurança.');
        }
        $bd = ligar_bd($f);
        migrar($bd);
    }
    return $bd;
}

/**
 * Alterações à estrutura da base de dados, por ordem. Para mudar a estrutura,
 * junte um passo no fim. Nunca altere um passo já publicado nem apague dados.
 */
function migracoes(): array
{
    return [
        1 => "
            CREATE TABLE meta (chave TEXT PRIMARY KEY, valor);
            INSERT INTO meta VALUES ('rev', 0);
            CREATE TABLE registos (
                colecao TEXT NOT NULL,
                id TEXT NOT NULL,
                dados TEXT NOT NULL,
                apagado INTEGER NOT NULL DEFAULT 0,
                rev INTEGER NOT NULL,
                alterado TEXT NOT NULL,
                autor INTEGER,
                PRIMARY KEY (colecao, id)
            );
            CREATE INDEX registos_rev ON registos (rev);
            CREATE TABLE utilizadores (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                senha TEXT NOT NULL,
                admin INTEGER NOT NULL DEFAULT 0,
                criado TEXT NOT NULL
            );
            CREATE TABLE sessoes (
                chave TEXT PRIMARY KEY,
                utilizador INTEGER NOT NULL REFERENCES utilizadores (id) ON DELETE CASCADE,
                expira INTEGER NOT NULL
            );
            CREATE TABLE tentativas (ip TEXT NOT NULL, quando INTEGER NOT NULL);
        ",
    ];
}

function migrar(SQLite3 $bd): void
{
    $bd->exec('PRAGMA foreign_keys = ON');
    $passos = migracoes();
    $ultima = max(array_keys($passos));
    if ($bd->querySingle('PRAGMA user_version') >= $ultima) {
        return;
    }
    $bd->exec('BEGIN IMMEDIATE');
    try {
        // Outro pedido pode ter feito a migração enquanto este esperava.
        $atual = (int) $bd->querySingle('PRAGMA user_version');
        foreach ($passos as $n => $sql) {
            if ($n > $atual) {
                $bd->exec($sql);
                $bd->exec('PRAGMA user_version = ' . (int) $n);
            }
        }
        $bd->exec('COMMIT');
    } catch (Throwable $e) {
        $bd->exec('ROLLBACK');
        throw $e;
    }
}

function correr(string $sql, array $v = [], ?SQLite3 $bd = null): SQLite3Result
{
    $q = ($bd ?: bd())->prepare($sql);
    foreach (array_values($v) as $i => $x) {
        $q->bindValue($i + 1, $x, is_int($x) ? SQLITE3_INTEGER : ($x === null ? SQLITE3_NULL : SQLITE3_TEXT));
    }
    return $q->execute();
}

function linhas(string $sql, array $v = []): array
{
    $r = correr($sql, $v);
    $L = [];
    while ($x = $r->fetchArray(SQLITE3_ASSOC)) {
        $L[] = $x;
    }
    return $L;
}

function linha(string $sql, array $v = []): ?array
{
    $L = linhas($sql, $v);
    return $L ? $L[0] : null;
}

// Cópia coerente da base de dados, mesmo com o CRM em uso.
function copiar_bd(string $destino): void
{
    $para = new SQLite3($destino);
    $para->enableExceptions(true);
    $ok = bd()->backup($para);
    $bom = $ok && $para->querySingle('PRAGMA integrity_check') === 'ok';
    $para->close();
    @chmod($destino, 0600);
    if (!$bom) {
        @unlink($destino);
        throw new ErroVisivel('Não foi possível criar a cópia de segurança.');
    }
}

function guardar_registo(string $col, string $id, string $json, int $apagado, ?int $autor): int
{
    bd()->exec("UPDATE meta SET valor = valor + 1 WHERE chave = 'rev'");
    $rev = (int) bd()->querySingle("SELECT valor FROM meta WHERE chave = 'rev'");
    correr(
        'REPLACE INTO registos (colecao, id, dados, apagado, rev, alterado, autor) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$col, $id, $json, $apagado, $rev, gmdate('c'), $autor]
    );
    return $rev;
}
