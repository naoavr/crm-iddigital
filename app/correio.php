<?php
// Envio de e-mails pelo servidor SMTP da empresa.

function smtp_dizer($s, ?string $linha, array $esperado, string $passo): string
{
    if ($linha !== null) {
        fwrite($s, $linha . "\r\n");
    }
    $tudo = '';
    do {
        $l = fgets($s, 2048);
        if ($l === false) {
            throw new ErroVisivel('O servidor de e-mail deixou de responder (' . $passo . ').');
        }
        $tudo .= $l;
    } while (isset($l[3]) && $l[3] === '-');
    if (!in_array((int) substr($l, 0, 3), $esperado, true)) {
        error_log('CRM: SMTP, ' . $passo . ': ' . trim($l));
        throw new ErroVisivel('O servidor de e-mail recusou (' . $passo . '): ' . mb_substr(mb_convert_encoding(trim($l), 'UTF-8', 'UTF-8'), 0, 200));
    }
    return $tudo;
}

function enviar_email(string $para, string $assunto, string $texto): void
{
    $c = config()['smtp'] ?? [];
    if (empty($c['servidor'])) {
        throw new ErroVisivel('Falta configurar o envio de e-mails nas definições.');
    }
    $para = trim($para);
    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
        throw new ErroVisivel('O endereço de e-mail não é válido.');
    }
    $assunto = trim(preg_replace('/[\r\n\0]+/', ' ', $assunto));
    $cod = function (string $v): string {
        return implode("\r\n ", array_map(function ($x) {
            return '=?UTF-8?B?' . base64_encode($x) . '?=';
        }, mb_str_split($v, 15) ?: ['']));
    };

    $ssl = $c['seguranca'] === 'ssl';
    $s = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $c['servidor'] . ':' . (int) $c['porta'], $n, $m, 15);
    if (!$s) {
        error_log('CRM: SMTP: ' . $m);
        throw new ErroVisivel('Não foi possível ligar ao servidor de e-mail. Confirme o servidor, a porta e a segurança.');
    }
    stream_set_timeout($s, 20);
    try {
        $dominio = substr(strrchr($c['remetente'], '@'), 1);
        smtp_dizer($s, null, [220], 'ligação');
        smtp_dizer($s, 'EHLO ' . $dominio, [250], 'apresentação');
        if ($c['seguranca'] === 'tls') {
            smtp_dizer($s, 'STARTTLS', [220], 'segurança');
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new ErroVisivel('A ligação segura ao servidor de e-mail falhou. O certificado pode não corresponder ao servidor.');
            }
            smtp_dizer($s, 'EHLO ' . $dominio, [250], 'apresentação');
        }
        if ($c['utilizador'] !== '') {
            smtp_dizer($s, 'AUTH LOGIN', [334], 'início de sessão');
            smtp_dizer($s, base64_encode($c['utilizador']), [334], 'utilizador');
            smtp_dizer($s, base64_encode($c['senha']), [235], 'palavra-passe');
        }
        smtp_dizer($s, 'MAIL FROM:<' . $c['remetente'] . '>', [250], 'remetente');
        smtp_dizer($s, 'RCPT TO:<' . $para . '>', [250, 251], 'destinatário');
        if (!empty($c['copia']) && strcasecmp($para, $c['remetente']) !== 0) {
            smtp_dizer($s, 'RCPT TO:<' . $c['remetente'] . '>', [250, 251], 'cópia');
        }
        smtp_dizer($s, 'DATA', [354], 'mensagem');
        $msg = 'Date: ' . date('r') . "\r\n"
            . 'From: ' . $cod($c['nome']) . ' <' . $c['remetente'] . ">\r\n"
            . 'To: <' . $para . ">\r\n"
            . 'Subject: ' . $cod($assunto === '' ? 'Sem assunto' : $assunto) . "\r\n"
            . 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $dominio . ">\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode(preg_replace('/\r\n|\r|\n/', "\r\n", $texto)), 76, "\r\n") . '.';
        smtp_dizer($s, $msg, [250], 'entrega');
        @fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}
