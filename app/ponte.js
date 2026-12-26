// Liga o ecrã do CRM à base de dados SQLite desta instalação.
(() => {
  const dados = {}, pendentes = {}, ouvintes = {}, revs = {};
  let desde = 0, pronto = false, aLer = null;

  async function pedir(corpo, consulta = '') {
    let r, j = null;
    try {
      r = await fetch('?r=api' + consulta, {
        method: corpo ? 'POST' : 'GET',
        headers: { 'X-CRM': '1', ...(corpo ? { 'Content-Type': 'application/json' } : {}) },
        body: corpo ? JSON.stringify(corpo) : undefined,
      });
      j = await r.json().catch(() => null);
    } catch { throw { code: 'unavailable' }; }
    if (r.status === 401) { faixa('A sessão terminou. Entre num separador novo e volte aqui, sem perder o que escreveu.', '?r=entrar', 'Entrar'); throw { code: 'sessao' }; }
    if (!r.ok || !j) throw { code: j?.erro || 'servidor', message: j?.mensagem };
    return j;
  }

  // Aviso fixo no fundo do ecrã, para a sessão terminada e para versões novas.
  let barra = null;
  function faixa(texto, url, acao) {
    if (!texto) { barra?.remove(); barra = null; return; }
    if (barra?.dataset.t === texto) return;
    barra?.remove();
    barra = document.createElement('div');
    barra.dataset.t = texto;
    barra.setAttribute('role', 'status');
    barra.style.cssText = 'position:fixed;left:0;right:0;bottom:0;z-index:30;padding:12px 18px;background:#0c2233;color:#fff;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:center';
    const a = document.createElement('a');
    a.textContent = acao; a.href = url; a.style.color = '#fff';
    if (url.startsWith('?r=entrar')) a.target = '_blank';
    barra.append(texto, a);
    document.body.append(barra);
  }

  function foto(col) {
    const m = new Map(dados[col]);
    for (const [id, v] of pendentes[col] || []) v ? m.set(id, v) : m.delete(id);
    return { metadata: { fromCache: false }, docs: [...m].map(([id, v]) => ({ id, data: () => v })) };
  }
  const avisar = col => (ouvintes[col] || []).forEach(f => f(foto(col)));
  function aplicar(col, id, rev, v) {
    const k = col + '/' + id;
    if ((revs[k] || 0) >= rev) return false;
    revs[k] = rev;
    const m = dados[col] ??= new Map();
    v ? m.set(id, v) : m.delete(id);
    return true;
  }

  function ler() {
    return aLer ??= (async () => {
      const r = await pedir(null, '&desde=' + desde), mudou = new Set();
      for (const [col, id, rev, v] of r.registos) if (aplicar(col, id, rev, v)) mudou.add(col);
      desde = r.rev;
      if (r.versao !== self.CRM.versao) faixa('O CRM foi atualizado para a versão ' + r.versao + '.', './', 'Recarregar');
      else faixa('');
      if (!pronto) { pronto = true; Object.keys(ouvintes).forEach(avisar); } else mudou.forEach(avisar);
    })().finally(() => { aLer = null; });
  }

  async function escrever(op, caminho, novo) {
    const [colecao, id] = caminho.split('/'), p = pendentes[colecao] ??= new Map();
    const v = op === 'apagar' ? null : op === 'mudar' ? { ...dados[colecao]?.get(id), ...novo } : novo;
    p.set(id, v);
    try {
      const r = await pedir({ op, colecao, id, dados: novo });
      aplicar(colecao, id, r.rev, r.dados);
    } finally {
      if (p.get(id) === v) p.delete(id);
    }
    avisar(colecao);
  }

  const bd = {
    doc: c => ({ set: d => escrever('criar', c, d), update: d => escrever('mudar', c, d), delete: () => escrever('apagar', c) }),
    collection: c => ({ onSnapshot(f) { (ouvintes[c] ??= []).push(f); if (pronto) f(foto(c)); } }),
  };
  const ficheiros = {
    async save({ filename, data }) {
      const a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([data], { type: filename.endsWith('.html') ? 'text/html' : 'text/csv' }));
      a.download = filename; a.click();
      setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    },
  };
  self.claude = { use: async n => ({ db: bd, downloads: ficheiros })[n] || null };
  self.CRM.enviar = (para, assunto, texto) => pedir({ op: 'email', para, assunto, texto });
  self.CRM.novaVersao = () => pedir(null, '&atualizacao=1').then(r => r.nova);

  self.CRM.demo = () => pedir(null, '&demo=1').then(r => r.registos);

  const tentar = () => ler().catch(() => {});
  tentar();
  setInterval(() => { if (!document.hidden) tentar(); }, 15000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) tentar(); });
})();
