<?php
// Dados demo: clientes, pessoas e trabalho inventados. Todos os ids começam por "demo-",
// para se poderem retirar sem tocar nos registos reais.

const DEMO = 'demo-';

function dados_demo(): array
{
    $dia = function (int $n): string {
        return date('Y-m-d', strtotime(($n >= 0 ? '+' : '') . $n . ' days'));
    };
    // Dia $d do mês de há $n meses, sem passar de hoje.
    $mes = function (int $n, int $d): string {
        return min(date('Y-m-d'), date('Y-m-', strtotime(date('Y-m-01') . " -$n months")) . sprintf('%02d', $d));
    };
    $R = [];
    $por = function (string $col, string $id, array $d) use (&$R) {
        foreach (['cliente', 'oportunidade', 'proposta'] as $k) {
            if (!empty($d[$k])) {
                $d[$k] = DEMO . $d[$k];
            }
        }
        $R[] = [$col, DEMO . $id, $d + ['criado' => date('Y-m-d')]];
    };

    // Empresas: [nome, contacto principal, e-mail, telefone, origem, outras pessoas]
    $empresas = [
        'moinho' => ['Padaria Moinho Velho', 'Teresa Lopes', 'teresa@moinho.example.com', '000 000 001', 'Recomendação', [['hugo', 'Hugo Lopes', 'Encomendas e loja', 'hugo@moinho.example.com', '000 000 002']]],
        'foz' => ['Clínica Dentária Foz', 'Rui Matos', 'rui@foz.example.com', '000 000 001', 'Google', [['carla', 'Carla Nunes', 'Marketing', 'carla@foz.example.com', '000 000 002'], ['joao', 'João Pires', 'Informática', 'joao@foz.example.com', '']]],
        'carvalhal' => ['Quinta do Carvalhal', 'Paulo Seixas', 'paulo@carvalhal.example.com', '000 000 001', 'Evento', [['rita', 'Rita Seixas', 'Enoturismo', 'rita@carvalhal.example.com', '000 000 002']]],
        'miradouro' => ['Hotel Miradouro', 'Sofia Brandão', 'sofia@miradouro.example.com', '000 000 001', 'Google', [['nuno', 'Nuno Faria', 'Reservas', 'nuno@miradouro.example.com', '000 000 002'], ['elsa', 'Elsa Couto', 'Contabilidade', 'elsa@miradouro.example.com', '']]],
        'rodas' => ['Oficina Duas Rodas', 'Marta Reis', 'marta@rodas.example.com', '000 000 001', 'Recomendação', []],
    ];
    foreach ($empresas as $id => $e) {
        $por('clientes', $id, ['tipo' => 'Empresa', 'nome' => $e[0], 'contacto' => $e[1], 'email' => $e[2], 'telefone' => $e[3], 'origem' => $e[4], 'notas' => 'Cliente demo.',
            'pessoas' => array_map(function ($p) {
                return ['id' => $p[0], 'n' => $p[1], 'f' => $p[2], 'e' => $p[3], 't' => $p[4]];
            }, $e[5])]);
    }
    foreach (['ines' => ['Inês Prata', 'Instagram'], 'tiago' => ['Tiago Moreira', 'LinkedIn'], 'lucia' => ['Lúcia Amaral', 'Recomendação']] as $id => $c) {
        $por('clientes', $id, ['tipo' => 'Particular', 'nome' => $c[0], 'email' => $id . '@example.com', 'telefone' => '000 000 000', 'origem' => $c[1], 'notas' => 'Cliente demo.']);
    }

    // [id, título, cliente, pessoa, tipo, valor, etapa, próximo passo, data, entrada, fecho]
    foreach ([
        ['o1', 'Loja online para encomendas', 'moinho', 'hugo', 'Loja online', 4200, 'Negociação', 'Ligar a fechar condições', $dia(0), $mes(1, 10), ''],
        ['o2', 'Redesign do site da clínica', 'foz', 'carla', 'Redesign', 2800, 'Proposta enviada', 'Confirmar receção da proposta', $dia(-2), $mes(1, 12), ''],
        ['o3', 'Portefólio de fotografia', 'ines', '', 'Site institucional', 1900, 'Reunião', 'Reunião de briefing', $dia(3), $mes(0, 3), ''],
        ['o4', 'Reservas de provas de vinho', 'carvalhal', 'rita', 'Aplicação web', 6500, 'Novo contacto', 'Enviar questionário inicial', $dia(1), $mes(0, 5), ''],
        ['o5', 'Site da oficina', 'rodas', 'principal', 'Site institucional', 1450, 'Ganho', '', '', $mes(2, 8), $mes(1, 4)],
        ['o6', 'Site com reservas', 'miradouro', 'nuno', 'Aplicação web', 5200, 'Ganho', '', '', $mes(5, 6), $mes(3, 20)],
        ['o7', 'Página de autora', 'lucia', '', 'Landing page', 950, 'Ganho', '', '', $mes(4, 6), $mes(2, 18)],
        ['o8', 'Loja de cerâmica', 'tiago', '', 'Loja online', 3100, 'Perdido', '', '', $mes(4, 9), $mes(3, 11)],
        ['o9', 'Versão em inglês', 'miradouro', 'nuno', 'Outro', 1800, 'Perdido', '', '', $mes(2, 6), $mes(1, 20)],
        ['o10', 'Landing page de vindimas', 'carvalhal', 'rita', 'Landing page', 900, 'Ganho', '', '', $mes(1, 3), $mes(0, 2)],
    ] as $o) {
        $por('oportunidades', $o[0], ['titulo' => $o[1], 'cliente' => $o[2], 'pessoa' => $o[3], 'tipo' => $o[4], 'valor' => $o[5], 'etapa' => $o[6], 'proximo' => $o[7], 'data' => $o[8], 'criado' => $o[9], 'fechado' => $o[10]]);
    }

    foreach ([
        ['p1', 'Redesign do site da clínica', 'foz', 'carla', 'o2', [['d' => 'Design de 6 páginas', 'q' => 1, 'p' => 1200], ['d' => 'Desenvolvimento em WordPress', 'q' => 1, 'p' => 1400], ['d' => 'Formação', 'q' => 2, 'p' => 100]], $dia(8), 'Enviada'],
        ['p2', 'Loja online para encomendas', 'moinho', 'hugo', 'o1', [['d' => 'Loja online até 80 produtos', 'q' => 1, 'p' => 4200]], $dia(15), 'Rascunho'],
        ['p3', 'Site com reservas', 'miradouro', 'nuno', 'o6', [['d' => 'Site com motor de reservas', 'q' => 1, 'p' => 5200]], '', 'Aceite'],
        ['p4', 'Página de autora', 'lucia', '', 'o7', [['d' => 'Página com formulário de contacto', 'q' => 1, 'p' => 950]], '', 'Aceite'],
        ['p5', 'Loja de cerâmica', 'tiago', '', 'o8', [['d' => 'Loja online até 30 produtos', 'q' => 1, 'p' => 3100]], '', 'Recusada'],
    ] as $i => $p) {
        $por('propostas', $p[0], ['titulo' => $p[1], 'cliente' => $p[2], 'pessoa' => $p[3], 'oportunidade' => $p[4], 'numero' => 'DEMO-00' . ($i + 1), 'linhas' => $p[5], 'iva' => 23, 'validade' => $p[6], 'estado' => $p[7], 'notas' => '50% na adjudicação e 50% na publicação.']);
    }

    // Tarefas: [texto, feita, pessoa do cliente designada]
    $tarefas = function (array $T): array {
        return array_map(function ($t) {
            return ['t' => $t[0], 'ok' => $t[1], 'r' => $t[2] ?? ''];
        }, $T);
    };
    foreach ([
        ['j1', 'Site da oficina', 'rodas', 'principal', 'o5', 'Desenvolvimento', 1450, $dia(-20), $dia(6), [['Recolher conteúdos e acessos', true, 'principal'], ['Aprovar design', true, 'principal'], ['Desenvolver páginas', true], ['Enviar fotografias da oficina', false, 'principal'], ['Testar em telemóvel e browsers', false], ['Publicar e entregar acessos', false]]],
        ['j2', 'Landing page de vindimas', 'carvalhal', 'rita', 'o10', 'Design', 900, $dia(-6), $dia(19), [['Enviar programa das vindimas', true, 'rita'], ['Aprovar design', false, 'principal'], ['Desenvolver página', false], ['Validar textos em inglês', false, 'rita']]],
        ['j3', 'Site com reservas', 'miradouro', 'nuno', 'o6', 'Revisão', 5200, $dia(-60), $dia(11), [['Recolher conteúdos e acessos', true, 'principal'], ['Aprovar design', true, 'principal'], ['Desenvolver páginas', true], ['Testar reservas com casos reais', false, 'nuno'], ['Confirmar dados de faturação', false, 'elsa'], ['Publicar e entregar acessos', false]]],
        ['j4', 'Página de autora', 'lucia', '', 'o7', 'Publicado', 950, $mes(2, 20), $mes(1, 15), [['Recolher textos e capas', true], ['Aprovar design', true], ['Publicar e entregar acessos', true]]],
    ] as $j) {
        $por('projetos', $j[0], ['nome' => $j[1], 'cliente' => $j[2], 'pessoa' => $j[3], 'oportunidade' => $j[4], 'fase' => $j[5], 'valor' => $j[6], 'inicio' => $j[7], 'prazo' => $j[8], 'url' => '', 'tarefas' => $tarefas($j[9]), 'notas' => '']);
    }

    // [título, cliente, pessoa, valor, estado, emissão, vencimento, pagamento]
    foreach ([
        ['Site com reservas, 1.ª parte', 'miradouro', 'elsa', 2600, 'Paga', $mes(3, 21), $mes(2, 5), $mes(2, 4)],
        ['Página de autora', 'lucia', '', 950, 'Paga', $mes(1, 15), $mes(1, 28), $mes(1, 22)],
        ['Site da oficina, 50%', 'rodas', 'principal', 725, 'Enviada', $dia(-18), $dia(-3), ''],
        ['Landing page de vindimas, 50%', 'carvalhal', 'principal', 450, 'Enviada', $dia(-3), $dia(12), ''],
        ['Site com reservas, 2.ª parte', 'miradouro', 'elsa', 2600, 'Rascunho', $dia(0), $dia(15), ''],
    ] as $i => $f) {
        $por('invoices', 'i' . ($i + 1), ['titulo' => $f[0], 'cliente' => $f[1], 'pessoa' => $f[2], 'numero' => 'INV-DEMO-00' . ($i + 1), 'estado' => $f[4], 'linhas' => [['d' => $f[0], 'q' => 1, 'p' => $f[3]]], 'iva' => 23, 'emissao' => $f[5], 'vencimento' => $f[6], 'pago' => $f[7], 'notas' => '']);
    }

    foreach ([['r1', 'Domínio', 'foz', 25, 'Anual', $dia(9)], ['r2', 'Manutenção', 'rodas', 60, 'Mensal', $dia(4)], ['r3', 'Alojamento', 'miradouro', 180, 'Anual', $dia(40)], ['r4', 'Domínio', 'lucia', 18, 'Anual', $dia(75)]] as $r) {
        $por('renovacoes', $r[0], ['nome' => $r[1], 'cliente' => $r[2], 'valor' => $r[3], 'periodo' => $r[4], 'proxima' => $r[5], 'notas' => '']);
    }
    foreach ([['n1', 'A Carla quer manter o logótipo e simplificar a marcação de consultas.', 'foz', 'Reunião', $dia(-5)], ['n2', 'O Nuno vai testar as reservas esta semana.', 'miradouro', 'Telefone', $dia(-1)], ['n3', 'Prefere fotografias a preto e branco.', 'ines', 'WhatsApp', $dia(-2)]] as $n) {
        $por('contactos', $n[0], ['texto' => $n[1], 'cliente' => $n[2], 'meio' => $n[3], 'dia' => $n[4]]);
    }
    return $R;
}

function contar_demo(): int
{
    return (int) linha("SELECT COUNT(*) AS n FROM registos WHERE apagado = 0 AND substr(id, 1, 5) = ?", [DEMO])['n'];
}

function criar_demo(int $autor): void
{
    bd()->exec('BEGIN IMMEDIATE');
    try {
        if (contar_demo() > 0) {
            throw new ErroVisivel('O CRM já tem dados demo.');
        }
        foreach (dados_demo() as $r) {
            guardar_registo($r[0], $r[1], json_encode($r[2], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 0, $autor);
        }
        bd()->exec('COMMIT');
    } catch (Throwable $e) {
        bd()->exec('ROLLBACK');
        throw $e;
    }
}

// Retira os dados demo. Devolve quantos clientes demo ficaram, por terem registos reais ligados.
function retirar_demo(int $autor): int
{
    $copia = DADOS . '/copias/' . gmdate('Ymd-His') . '-demo-' . bin2hex(random_bytes(8));
    if (!mkdir($copia, 0755, true)) {
        throw new ErroVisivel('Não foi possível criar a cópia de segurança.');
    }
    copiar_bd($copia . '/' . basename(config()['bd']));

    bd()->exec('BEGIN IMMEDIATE');
    try {
        $demo = [];
        $usados = [];
        foreach (linhas('SELECT colecao, id, dados FROM registos WHERE apagado = 0') as $x) {
            if (strpos($x['id'], DEMO) === 0) {
                $demo[] = $x;
            } else {
                $usados[json_decode($x['dados'])->cliente ?? ''] = true;
            }
        }
        $ficam = 0;
        foreach ($demo as $x) {
            if ($x['colecao'] === 'clientes' && isset($usados[$x['id']])) {
                $ficam++;
                continue;
            }
            guardar_registo($x['colecao'], $x['id'], '{}', 1, $autor);
        }
        bd()->exec('COMMIT');
        return $ficam;
    } catch (Throwable $e) {
        bd()->exec('ROLLBACK');
        throw $e;
    }
}
