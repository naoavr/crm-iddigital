<?php
// Conta, utilizadores, envio de e-mails, atualizações e cópias de segurança.

require __DIR__ . '/atualizar.php';
require __DIR__ . '/demo.php';

(function () {
    $u = utilizador();
    if (!$u) {
        ir('?r=entrar');
        return;
    }
    $eu = (int) $u['id'];
    $admin = (bool) $u['admin'];
    $erro = '';
    $ok = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $a = post('a');
        if (!csrf_valido()) {
            $erro = 'O formulário expirou. Tente de novo.';
        } elseif ($a !== 'senha' && !$admin) {
            $erro = 'Só um administrador pode fazer isto.';
        } else {
            try {
                switch ($a) {
                    case 'senha':
                        $x = linha('SELECT senha FROM utilizadores WHERE id = ?', [$eu]);
                        if (!password_verify(post_senha('atual'), $x['senha'])) {
                            throw new ErroVisivel('A palavra-passe atual está errada.');
                        }
                        if ($m = erro_senha(post_senha('nova'))) {
                            throw new ErroVisivel($m);
                        }
                        mudar_senha($eu, post_senha('nova'));
                        abrir_sessao($eu);
                        ir('?r=definicoes&ok=senha');
                        return;
                    case 'criar':
                        if ($m = erro_utilizador(post('nome'), post('email'), post_senha('senha'))) {
                            throw new ErroVisivel($m);
                        }
                        if (linha('SELECT id FROM utilizadores WHERE email = ?', [post('email')])) {
                            throw new ErroVisivel('Já há um utilizador com esse e-mail.');
                        }
                        correr('INSERT INTO utilizadores (nome, email, senha, admin, criado) VALUES (?, ?, ?, ?, ?)', [post('nome'), post('email'), password_hash(post_senha('senha'), PASSWORD_BCRYPT), post('admin') === '1' ? 1 : 0, gmdate('c')]);
                        ir('?r=definicoes&ok=criado');
                        return;
                    case 'tirar':
                        if ((int) post('id') === $eu) {
                            throw new ErroVisivel('Não pode retirar a sua própria conta.');
                        }
                        correr('DELETE FROM utilizadores WHERE id = ?', [(int) post('id')]);
                        ir('?r=definicoes&ok=tirado');
                        return;
                    case 'repor':
                        if ((int) post('id') === $eu) {
                            throw new ErroVisivel('Mude a sua palavra-passe em "A minha conta".');
                        }
                        if ($m = erro_senha(post_senha('nova'))) {
                            throw new ErroVisivel($m);
                        }
                        mudar_senha((int) post('id'), post_senha('nova'));
                        ir('?r=definicoes&ok=senha');
                        return;
                    case 'smtp':
                        $c = config();
                        if (post('servidor') === '') {
                            unset($c['smtp']);
                        } else {
                            if (!preg_match('/^[A-Za-z0-9.-]+$/', post('servidor')) || (int) post('porta') < 1 || (int) post('porta') > 65535) {
                                throw new ErroVisivel('O servidor ou a porta não são válidos.');
                            }
                            if (!filter_var(post('remetente'), FILTER_VALIDATE_EMAIL)) {
                                throw new ErroVisivel('O e-mail do remetente não é válido.');
                            }
                            $mesmo = ($c['smtp']['servidor'] ?? '') === post('servidor') && ($c['smtp']['utilizador'] ?? '') === post('utilizador');
                            $c['smtp'] = [
                                'servidor' => post('servidor'), 'porta' => (int) post('porta'),
                                'seguranca' => in_array(post('seguranca'), ['ssl', 'tls', 'nenhuma'], true) ? post('seguranca') : 'ssl',
                                'utilizador' => post('utilizador'),
                                'senha' => post_senha('senha') !== '' ? post_senha('senha') : ($mesmo ? $c['smtp']['senha'] : ''),
                                'nome' => preg_replace('/[\r\n]+/', ' ', post('nome')), 'remetente' => post('remetente'), 'copia' => post('copia') === '1',
                            ];
                        }
                        guardar_config($c);
                        ir('?r=definicoes&ok=smtp');
                        return;
                    case 'teste':
                        require __DIR__ . '/correio.php';
                        enviar_email($u['email'], 'Teste do CRM', "Se recebeu esta mensagem, o CRM já envia e-mails.");
                        $ok = 'E-mail de teste enviado para ' . $u['email'] . '.';
                        break;
                    case 'copia':
                        $f = DADOS . '/copia-' . bin2hex(random_bytes(16)) . '.sqlite';
                        copiar_bd($f);
                        header('Content-Type: application/octet-stream');
                        header('Content-Disposition: attachment; filename="crm-' . date('Y-m-d') . '.sqlite"');
                        header('Content-Length: ' . filesize($f));
                        readfile($f);
                        unlink($f);
                        return;
                    case 'demo_criar':
                        criar_demo($eu);
                        ir('?r=definicoes&ok=demo_criar#demo');
                        return;
                    case 'demo_retirar':
                        $ficam = retirar_demo($eu);
                        if ($ficam === 0) {
                            ir('?r=definicoes&ok=demo_retirar#demo');
                            return;
                        }
                        $ok = 'Dados demo retirados, exceto ' . $ficam . ($ficam === 1 ? ' cliente que tem' : ' clientes que têm') . ' registos seus. Mude esses registos para outro cliente, ou apague-os, e retire de novo.';
                        break;
                    case 'procurar':
                        correr("DELETE FROM meta WHERE chave = 'atualizacao'");
                        $v = versao_remota();
                        $ok = version_compare($v['versao'], versao_local()['versao'], '>') ? 'Há uma versão nova: ' . $v['versao'] . '.' : 'O CRM está na versão mais recente.';
                        break;
                    case 'atualizar':
                        $v = atualizar();
                        ir('?r=definicoes&ok=atualizado');
                        return;
                }
            } catch (ErroVisivel $e) {
                $erro = $e->getMessage();
            }
        }
    }

    $mensagens = ['senha' => 'Palavra-passe alterada.', 'criado' => 'Utilizador criado.', 'tirado' => 'Utilizador retirado.', 'smtp' => 'Definições de e-mail guardadas.', 'demo_criar' => 'Dados demo criados. Abra o CRM para os ver.', 'demo_retirar' => 'Dados demo retirados. Os seus registos mantiveram-se.', 'atualizado' => 'CRM atualizado para a versão ' . versao_local()['versao'] . '. Os dados mantiveram-se.'];
    $ok = $ok ?: ($erro === '' && is_string($_GET['ok'] ?? null) ? ($mensagens[$_GET['ok']] ?? '') : '');
    $abre = function (string $a): string {
        return '<form method="post" action="?r=definicoes">' . campo_csrf() . '<input type="hidden" name="a" value="' . $a . '">';
    };
    $senha = 'required minlength="' . SENHA_MIN . '" autocomplete="new-password"';

    $H = '<div class="linha" style="margin-bottom:18px"><a href="./">Voltar ao CRM</a><form method="post" action="?r=sair" style="background:none;border:0;padding:0">' . campo_csrf() . '<button>Sair</button></form></div>' . aviso($erro) . aviso($ok, 'ok');

    if ($admin) {
        $v = versao_local()['versao'];
        $nova = versao_nova_em_cache();
        $H .= '<section><h2>Atualizações</h2><p>Versão instalada: <b>' . h($v) . '</b>' . ($nova ? '. Nova versão no GitHub: <b>' . h($nova) . '</b>' : '') . '</p>'
            . '<p class="sub">Atualizar troca só o código. Antes disso, o CRM guarda uma cópia dos dados e da versão atual em dados/copias.</p>'
            . ($nova ? $abre('atualizar') . '<button class="pri" id="atualizar">Atualizar para ' . h($nova) . '</button></form>' : $abre('procurar') . '<button>Procurar atualizações</button></form>') . '</section>';

        $H .= '<section><h2>Cópia de segurança</h2><p class="sub">Descarregue regularmente a base de dados completa. O ficheiro tem dados de clientes: guarde-o em lugar seguro.</p>' . $abre('copia') . '<button>Descarregar cópia</button></form>'
            . '<p class="erro" id="exposta" hidden>Este servidor deixa ler a pasta dados pela internet. Peça ao seu alojamento para bloquear o acesso a "dados".</p>'
            . (https() ? '' : aviso('Este endereço não usa HTTPS. Ative o certificado no seu alojamento.')) . '</section>';

        $H .= '<section id="demo"><h2>Dados demo</h2>'
            . (contar_demo() > 0
                ? '<p class="sub">O CRM tem clientes e trabalhos demo, que também contam nos gráficos. Ao retirá-los, perde o que alterou neles. Os seus registos ficam, e o CRM guarda antes uma cópia dos dados.</p>' . $abre('demo_retirar') . '<button data-confirma="Carregue outra vez para retirar">Retirar dados demo</button></form>'
                : '<p class="sub">Junta clientes, pessoas, projetos e invoices inventados, para experimentar o CRM. Pode retirá-los aqui quando quiser, sem tocar nos seus registos.</p>' . $abre('demo_criar') . '<button>Criar dados demo</button></form>')
            . '</section>';

        $c = config()['smtp'] ?? ['servidor' => '', 'porta' => 465, 'seguranca' => 'ssl', 'utilizador' => '', 'senha' => '', 'nome' => '', 'remetente' => '', 'copia' => true];
        $H .= '<section><h2>Envio de e-mails</h2><p class="sub">Use os dados SMTP que o seu serviço de e-mail indica. Sem eles, o CRM abre a mensagem na sua aplicação de e-mail.</p>' . $abre('smtp')
            . '<div class="duas">' . campo('servidor', 'Servidor SMTP', $c['servidor'], 'text', 'placeholder="mail.exemplo.pt"') . campo('porta', 'Porta', (string) $c['porta'], 'number', 'min="1" max="65535"')
            . '<label>Segurança<select name="seguranca">';
        foreach (['ssl' => 'SSL/TLS (porta 465)', 'tls' => 'STARTTLS (porta 587)', 'nenhuma' => 'Nenhuma (só no próprio servidor)'] as $k => $n) {
            $H .= '<option value="' . $k . '"' . ($c['seguranca'] === $k ? ' selected' : '') . '>' . $n . '</option>';
        }
        $H .= '</select></label>' . campo('utilizador', 'Utilizador', $c['utilizador'], 'text', 'autocomplete="off"')
            . campo('senha', 'Palavra-passe do e-mail', '', 'password', 'autocomplete="new-password"' . ($c['senha'] !== '' ? ' placeholder="Guardada"' : ''))
            . campo('nome', 'Nome do remetente', $c['nome']) . campo('remetente', 'E-mail do remetente', $c['remetente'], 'email') . '</div>'
            . '<label class="cx"><input type="checkbox" name="copia" value="1"' . (!empty($c['copia']) ? ' checked' : '') . '>Receber uma cópia de cada e-mail enviado</label><button class="pri">Guardar</button></form>'
            . ($c['servidor'] !== '' ? $abre('teste') . '<button>Enviar teste para ' . h($u['email']) . '</button></form>' : '') . '</section>';

        $H .= '<section><h2>Utilizadores</h2>';
        foreach (linhas('SELECT id, nome, email, admin FROM utilizadores ORDER BY nome') as $x) {
            $id = '<input type="hidden" name="id" value="' . (int) $x['id'] . '">';
            $H .= '<div class="linha pessoa"><div><b>' . h($x['nome']) . '</b><div class="sub">' . h($x['email']) . ($x['admin'] ? ', administrador' : '') . '</div></div>'
                . ((int) $x['id'] === $eu ? '' : '<div class="linha">' . $abre('repor') . $id . '<input name="nova" type="password" aria-label="Nova palavra-passe de ' . h($x['nome']) . '" placeholder="Nova palavra-passe" ' . $senha . '><button>Mudar</button></form>' . $abre('tirar') . $id . '<button data-confirma="Carregue outra vez para retirar">Retirar</button></form></div>') . '</div>';
        }
        $H .= '<h2 class="pessoa">Novo utilizador</h2>' . $abre('criar') . '<div class="duas">' . campo('nome', 'Nome', '', 'text', 'required') . campo('email', 'E-mail', '', 'email', 'required autocomplete="off"') . campo('senha', 'Palavra-passe', '', 'password', $senha) . '</div><label class="cx"><input type="checkbox" name="admin" value="1">Administrador, com acesso a estas definições</label><button class="pri">Criar utilizador</button></form></section>';
    }

    $H .= '<section><h2>A minha conta</h2><p class="sub">' . h($u['nome']) . ', ' . h($u['email']) . '</p>' . $abre('senha') . '<div class="duas">' . campo('atual', 'Palavra-passe atual', '', 'password', 'required autocomplete="current-password"') . campo('nova', 'Nova palavra-passe', '', 'password', $senha) . '</div><button>Mudar palavra-passe</button></form></section>';

    $js = "document.addEventListener('submit',e=>{const b=e.target.querySelector('button[data-confirma]');if(b&&!b.dataset.ja){e.preventDefault();b.dataset.ja=1;b.textContent=b.dataset.confirma;return}const a=e.target.querySelector('#atualizar');if(a){a.disabled=true;a.textContent='A atualizar…'}});"
        . ($admin ? "fetch('dados/teste.txt').then(async r=>{if(r.ok&&(await r.text()).trim()==='crm')document.getElementById('exposta').hidden=false}).catch(()=>{});" : '');
    pagina('Definições do CRM', $H, true, $js);
})();
