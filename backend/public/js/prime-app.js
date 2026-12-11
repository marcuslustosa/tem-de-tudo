/* Prime Clube - app do cliente. Telas reproduzem o prototipo aprovado; os dados vem da API. */
(function () {
'use strict';
/* ---------- utilidades (iguais às do protótipo) ---------- */
const $ = (s) => document.querySelector(s);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const ic = (n) => `<svg class="i"><use href="#${n}"/></svg>`;
const brl = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
const stars = (n) => `<span class="st">${'<i>★</i>'.repeat(Math.round(n || 0))}${'★'.repeat(5 - Math.round(n || 0))}</span>`;
const scr = $('#scr');
const slugOk = (s) => (/^[a-z-]{2,60}$/.test(String(s || '')) ? s : 'loja');
const quadro = (slug) => `<img src="/img/categorias/${slugOk(slug)}.svg?v=2" alt="" loading="lazy">`;
const faixa = (slug) => `<img src="/img/categorias/faixa/${slugOk(slug)}.svg?v=2" alt="" loading="lazy">`;
const iniciais = (nome) => esc(String(nome || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase());
const imgOk = (u) => typeof u === 'string' && (u.startsWith('/') && !u.startsWith('//') || u.startsWith('https://'));
const imagem = (u, fallback) => (imgOk(u) ? `<img src="${esc(u)}" alt="" loading="lazy">` : fallback);
const DESTINO_POR_PERFIL = { empresa: '/painel.html', admin: '/dashboard_admin_master.html', revenda: '/revenda_painel.html' };

/* ---------- estado ---------- */
const TOKEN = 'tem_de_tudo_token';
const USUARIO = 'tem_de_tudo_user';
const S = {
  view: 'splash', arg: '', user: null, lojas: [], destaque: [], prog: {}, promos: [], ntf: [], cats: null, banners: [],
  loja: {}, q: '', cat: '', resultados: null, coords: null, tab: null, recursos: { pedidos: false, agenda: false },
  fav: JSON.parse(localStorage.getItem('prime_fav') || '[]'),
  cart: JSON.parse(localStorage.getItem('prime_cart') || '{"empresa":null,"itens":[]}'),
};
const salvar = () => { localStorage.setItem('prime_fav', JSON.stringify(S.fav)); localStorage.setItem('prime_cart', JSON.stringify(S.cart)); };
const token = () => localStorage.getItem(TOKEN) || '';

async function api(caminho, opcoes = {}) {
  const corpo = opcoes.body && typeof opcoes.body !== 'string' ? JSON.stringify(opcoes.body) : opcoes.body;
  const r = await fetch('/api' + caminho, {
    method: opcoes.method || 'GET',
    body: corpo,
    headers: { Accept: 'application/json', ...(corpo ? { 'Content-Type': 'application/json' } : {}), ...(token() ? { Authorization: 'Bearer ' + token() } : {}) },
  }).catch(() => null);
  if (!r) return { ok: false, status: 0, d: {} };
  let d = {};
  try { d = await r.json(); } catch { d = {}; }
  if (r.status === 401 && token() && !caminho.startsWith('/auth/login')) { sair(true); }
  return { ok: r.ok && d.success !== false, status: r.status, d };
}

/* ---------- camadas (iguais ao protótipo) ---------- */
function toast(h) { scr.querySelector('.toast')?.remove(); const d = document.createElement('div'); d.className = 'toast'; d.innerHTML = h; scr.appendChild(d); setTimeout(() => d.remove(), 2800); }
function layer(cls, h) { const d = document.createElement('div'); d.className = cls; d.innerHTML = h; scr.appendChild(d); if (cls === 'sheet') d.addEventListener('click', (e) => { if (e.target === d) d.remove(); }); return d; }
const closeLayers = () => scr.querySelectorAll('.pop,.sheet,.cam').forEach((x) => x.remove());

/* ---------- dados ---------- */
const pontosDe = (id) => S.prog[id]?.progress || null;
const lojaPorId = (id) => S.lojas.find((l) => Number(l.id) === Number(id)) || S.destaque.find((l) => Number(l.id) === Number(id)) || S.loja[id]?.info || null;
const naoLidas = () => S.ntf.filter((n) => !n.read_at).length;

async function carregarBase() {
  const [me, dash, prog, promos, ntf, banners] = await Promise.all([
    api('/auth/me'), api('/cliente/dashboard'), api('/cliente/cartao-fidelidade/progresso'), api('/cliente/promocoes'), api('/notifications'), api('/banners'),
  ]);
  S.user = me.d?.data?.user || me.d?.user || S.user;
  S.lojas = dash.d?.data?.empresas_vinculadas || [];
  S.destaque = (dash.d?.data?.empresas_destaque || []).filter((e) => !S.lojas.some((l) => Number(l.id) === Number(e.id)));
  S.prog = {};
  (prog.d?.data || []).forEach((p) => { if (p?.empresa?.id) S.prog[p.empresa.id] = p; });
  S.promos = (promos.d?.data || []).filter((p) => p.viewer_status !== 'redeemed');
  S.ntf = ntf.d?.data?.data || ntf.d?.data || [];
  S.banners = (banners.d?.data || []).filter((b) => imgOk(b.image_url));
  S.atualizadoEm = Date.now();
}

// Termos ou política mudaram: pede o aceite de novo; "Agora não" adia até a próxima vez que abrir o app.
async function pedirNovoAceite() {
  if (sessionStorage.getItem('prime_aceite_adiado') || document.querySelector('.aceite')) return;
  const { ok, d } = await api('/consentimentos');
  const pendentes = ok ? d?.data?.pendentes || [] : [];
  if (!pendentes.length) return;
  const c = document.createElement('div');
  c.className = 'pop aceite';
  c.style.cssText = 'position:fixed;z-index:60';
  c.innerHTML = `<div role="dialog" aria-modal="true" aria-label="Atualização dos termos"><div class="pb" style="padding-top:18px"><h3>Atualizamos a política de privacidade</h3><p>Ela agora mostra com clareza o que cada loja vê quando você entra no clube dela. Para continuar usando o Prime Clube, precisamos do seu aceite.</p><p><a href="/privacidade.html" target="_blank" rel="noopener" style="color:var(--r);font-weight:700">Política de privacidade</a> · <a href="/termos.html" target="_blank" rel="noopener" style="color:var(--r);font-weight:700">Termos de uso</a></p></div>
 <div class="pf"><button class="depois" style="font-weight:600;color:light-dark(#8a80a3,#9a90b4)">Agora não</button><button class="ok">Li e aceito</button></div></div>`;
  document.body.appendChild(c);
  c.querySelector('.depois').onclick = () => { sessionStorage.setItem('prime_aceite_adiado', '1'); c.remove(); };
  c.querySelector('.ok').onclick = async () => {
    const r = await Promise.all(pendentes.map((tipo) => api('/consentimentos', { method: 'POST', body: { tipo } })));
    if (r.every((x) => x.ok)) c.remove(); else toast('Não foi possível registrar agora. Tente de novo.');
  };
}

// Promoção nova precisa aparecer sem fechar o app.
async function atualizarSeAntigo() {
  if (!token() || Date.now() - (S.atualizadoEm || 0) < 15000) return;
  await carregarBase();
  S.loja = {};
  if (S.view === 'loja') abrirLoja(S.arg); else if (['home', 'lojas', 'msgs'].includes(S.view)) render(true);
}

/* ---------- partes de tela ---------- */
function logoDe(p) {
  return imagem(p.logo, `<span class="ini">${iniciais(p.nome)}</span>`);
}
const hdr = () => `<div class="hdr"><img class="sym" src="/img/winvo-anel.svg?v=pc2" alt="Prime Clube"><div class="hi">Olá,<b>${esc((S.user?.name || 'Cliente').split(' ')[0])}</b></div><button class="kb" data-go="msgs" aria-label="Notificações">${ic('bell')}${naoLidas() ? `<span class="bd">${naoLidas()}</span>` : ''}</button><button class="kb" data-go="perfil" aria-label="Menu">${ic('dots')}</button></div>`;
function nav() {
  const t = [['home', 'home', 'Início'], ['lojas', 'bag', 'Promoções'], ['msgs', 'mail', 'Notificações'], ['busca', 'srch', 'Buscar'], ['perfil', '', 'Meu perfil']];
  const un = naoLidas();
  const atual = S.view === 'loja' || S.view === 'promo' ? '' : S.view;
  return `<nav class="nav"><div class="nbrand"><img src="/img/winvo-claro.svg?v=pc2" alt="Prime Clube"></div>${t.map(([v, i, nome]) => `<button data-go="${v}" aria-label="${nome}" ${atual === v ? 'aria-current="page"' : ''}>${i ? ic(i) : `<span class="av">${esc((S.user?.name || 'C')[0].toUpperCase())}</span>`}<span class="nlb">${nome}</span>${v === 'msgs' && un ? `<span class="kb nbd" style="position:absolute;inset:0;pointer-events:none"><span class="bd" style="top:2px;right:18px">${un}</span></span>` : ''}</button>`).join('')}<div class="nqr"><button data-act="scan">${ic('qr')}<span>Ler QR Code</span></button><button data-act="myqr">${ic('qr')}<span>Meu QR Code</span></button></div></nav>`;
}
function row(p, i, vinculada = true) {
  const pg = pontosDe(p.id);
  const card = S.prog[p.id]?.card;
  const pronta = Boolean(pg?.reward_available);
  const texto = vinculada && pg ? `${pg.current_points}/${pg.required_points} pontos · ${card?.recompensa_descricao || 'Cartão fidelidade'}` : 'Confira nossas promoções!';
  return `<button class="row ${i === 3 ? 'feat' : ''}" data-open="${Number(p.id)}"><span class="lg">${logoDe(p)}</span>${pronta ? '<span class="nb">1</span>' : ''}<span class="tx"><b>${esc(p.nome)}</b><small>${esc(texto)}</small>${stars(p.avaliacao_media)}</span></button>`;
}
function anuncio() {
  const b = S.banners[0];
  if (!b) return '';
  const destino = String(b.link || '').startsWith('/') ? b.link : '';
  return `<button class="adb" ${destino ? `data-link="${esc(destino)}"` : ''}><img src="${esc(b.image_url)}" alt=""><span>${esc(b.title || '')}</span><em>ANUNCIANTE PRIME</em></button>`;
}

/* ---------- telas ---------- */
const V = {};
V.splash = () => `<div class="spl">
 <img class="lgo" src="/img/winvo-branco.svg?v=pc2" alt="Prime Clube"><div class="sub">Vantagens nos comércios perto de você</div>
 <button class="b fb" data-act="fb">${ic('fb')} Entrar com Facebook</button><div class="ou">ou</div>
 <button class="b wt" data-go="cad">Criar uma conta</button><div class="ou">ou</div>
 <button class="b wt" data-go="login">Já sou cadastrado</button>
 <a href="/criar_conta.html" style="margin-top:22px;color:#fff;opacity:.85;font-size:12.5px">Tem um comércio? Cadastre sua loja</a></div>`;
const ptopLogo = () => `<div class="ptop"><button class="kb" data-go="splash" aria-label="Voltar">${ic('back')}</button><img src="/img/winvo-claro.svg?v=pc2" alt="Prime Clube" style="width:72px"><span style="width:40px"></span></div>`;
V.cad = () => ptopLogo() + `<div class="body"><form class="frm" id="fCad"><h2>Cadastro rápido</h2><p>Leva menos de 1 minuto.</p>
 <label class="fl">Nome completo<input id="cn" required autocomplete="name" placeholder="Nome e sobrenome" pattern="\S+(\s+\S+)+" title="Informe nome e sobrenome"></label>
 <label class="fl">Celular (WhatsApp)<input id="ct" required inputmode="tel" placeholder="(11) 9 0000-0000"></label>
 <label class="fl">E-mail<input id="ce" type="email" required autocomplete="email"></label>
 <label class="fl">Data de nascimento<input id="cd" type="date"></label>
 <label class="fl">Senha<input id="cs" type="password" required minlength="6" autocomplete="new-password"></label>
 <label class="ck"><input type="checkbox" required> Aceito os <a href="/termos.html" target="_blank" style="color:var(--r)">termos de uso</a> e a <a href="/privacidade.html" target="_blank" style="color:var(--r)">privacidade</a></label>
 <p class="erro" id="cErro" style="color:#c92a2a;font-size:13px;margin:0 0 10px"></p>
 <button class="btn">Cadastrar</button></form></div>`;
V.login = () => ptopLogo() + `<div class="body"><form class="frm" id="fLog"><h2>Bem-vindo de volta</h2><p>Entre com seu e-mail ou CPF.</p>
 <label class="fl">E-mail ou CPF<input id="le" required autocomplete="username"></label>
 <label class="fl">Senha<input id="ls" type="password" required autocomplete="current-password"></label>
 <p class="erro" id="lErro" style="color:#c92a2a;font-size:13px;margin:0 0 10px"></p>
 <button class="btn">Entrar</button><p style="text-align:center;margin-top:14px"><a href="/forgot_password.html" style="color:var(--r)">Esqueci minha senha</a></p></form></div>`;

V.home = () => {
  const lojas = S.lojas;
  const outras = S.destaque;
  const vazio = !lojas.length ? `<p class="empty">Você ainda não está em nenhum clube.<br>Leia o QR Code no balcão de uma loja para começar a ganhar pontos.</p>` : '';
  return hdr() + `<div class="qrt"><button data-act="scan">${ic('qr')} Ler QR Code</button><button data-act="myqr">${ic('qr')} Meu QR Code</button></div>
 ${faltam() ? `<button class="mi" data-act="passos" style="flex:none">${ic('bell')}Ative os avisos do app: falta${faltam() > 1 ? 'm' : ''} ${faltam()} passo${faltam() > 1 ? 's' : ''}</button>` : ''}
 <div class="body"><div class="lst">${vazio}${lojas.slice(0, 4).map((p, i) => row(p, i)).join('')}${anuncio()}${lojas.slice(4).map((p, i) => row(p, i + 4)).join('')}${outras.map((p, i) => row(p, lojas.length + i + 10, false)).join('')}</div></div>` + nav();
};

function cartaoPromo(pr, p) {
  const slug = p?.categoria_slug || pr?.empresa?.categoria_slug || p?.ramo;
  return `<button class="pcard" data-promo="${Number(pr.id)}">${imgOk(pr.imagem_url) ? `<img class="bg" src="${esc(pr.imagem_url)}" alt="" loading="lazy">` : faixa(slug)}<span class="ov"><b>${esc(pr.titulo)}</b><small>${esc(pr.empresa?.nome || p?.nome || '')}</small></span></button>`;
}
V.lojas = () => {
  const p = S.perto;
  let corpo = '<p class="carregando">Procurando lojas perto de você…</p>';
  if (p?.semLocal) corpo = '<p class="empty">Permita o acesso à localização para ver as lojas a até 4 km de você.</p><button class="btn" data-act="perto" style="margin:0 18px">Usar minha localização</button>';
  else if (p) corpo = `<div class="pgrid">${p.promos.map((pr) => cartaoPromo(pr)).join('')}</div>`
    + (p.lojas.length ? `<div class="ttl">Lojas a até 4 km</div><div class="lst">${p.lojas.map((l, i) => row(l, i + 10, S.lojas.some((x) => Number(x.id) === Number(l.id)))).join('')}</div>` : '<p class="empty">Nenhuma loja a até 4 km de você.</p>');
  return hdr() + `<div class="ttl">Promoções perto de você</div><div class="body">${corpo}<div style="height:16px"></div></div>` + nav();
};

V.busca = () => {
  const l = S.resultados;
  const cats = S.cats || [];
  return `<div class="hdr"><img class="sym" src="/img/winvo-anel.svg?v=pc2" alt=""><div class="hi">Buscar<b>novo comércio</b></div></div>
 <label class="srch">${ic('srch')}<input id="q" placeholder="Digite o nome ou código do comércio" value="${esc(S.q)}" aria-label="Buscar comércio" enterkeyhint="search"></label>
 <div class="body">${l ? `<div style="padding:0 18px 4px;display:flex;justify-content:space-between;align-items:center"><b style="font-size:14px">${esc(S.catNome || 'Resultados')}</b><button data-cat="" style="color:var(--o);font-size:13px;font-weight:600">Limpar</button></div><div class="lst">${l.map((p, i) => row(p, i + 10, S.lojas.some((x) => Number(x.id) === Number(p.id)))).join('') || '<p class="empty">Nenhum comércio encontrado.</p>'}</div>`
    : `<div class="cats">${cats.map((c) => `<button class="cat" data-cat="${esc(c.slug)}" data-catnome="${esc(c.name)}"><span class="im"><img src="/img/categorias/${esc(c.slug)}.svg?v=2" alt="" loading="lazy"></span>${esc(c.name)}</button>`).join('') || '<p class="carregando">Carregando categorias…</p>'}</div>`}</div>` + nav();
};

const enderecoDe = (p) => (/^n[aã]o informado$/i.test(p.endereco || '') ? '' : p.endereco || '');
const telefoneDe = (p) => String(p.telefone || p.whatsapp || '').trim();
const DIAS = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
const deliveryDe = (p) => {
  const links = (p.delivery || []).filter((x) => /^https:\/\//i.test(x.url || ''));
  return links.length ? `<div class="dlv"><small>Peça também pelo</small><div>${links.map((x) => `<a href="${esc(x.url)}" target="_blank" rel="noopener noreferrer nofollow">${esc(x.nome)}</a>`).join('')}</div></div>` : '';
};
function horarioDe(p) {
  const h = p.horarios || [];
  if (!h.length) return '';
  const hoje = new Date().getDay();
  const linhas = [1, 2, 3, 4, 5, 6, 0].map((d) => {
    const faixas = h.filter((x) => Number(x.dia_semana) === d).map((x) => `${esc(x.abre)} às ${esc(x.fecha)}`).join(', ');
    return `<div class="${d === hoje ? 'hj' : ''}"><span>${DIAS[d]}</span><b>${faixas || 'Fechado'}</b></div>`;
  }).join('');
  return `<details class="hor"><summary>${ic('clock')}<b class="${p.aberto_agora ? 'ab' : 'fe'}">${p.aberto_agora ? 'Aberto agora' : 'Fechado agora'}</b><span>· ver horários</span></summary><div class="hl">${linhas}</div></details>`;
}
// Seções na ordem que a loja escolheu; as que ela ainda não ordenou vêm depois, na ordem em que foram criadas.
function secoesDoCardapio(produtos, ordem = [], padrao = 'Cardápio') {
  const grupos = new Map((ordem || []).map((nome) => [nome, []]));
  produtos.forEach((x) => { const nome = x.categoria || padrao; if (!grupos.has(nome)) grupos.set(nome, []); grupos.get(nome).push(x); });
  return [...grupos].filter(([, itens]) => itens.length);
}

const hojeIso = (mais = 0) => new Date(Date.now() + mais * 86400000).toLocaleDateString('en-CA', { timeZone: 'America/Sao_Paulo' });
const quandoBr = (iso) => new Date(iso).toLocaleString('pt-BR', { weekday: 'long', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit', timeZone: 'America/Sao_Paulo' });

function agendarHtml(p, servicos) {
  if (!S.ag || S.ag.loja !== p.id) { S.ag = { loja: p.id, servico: servicos[0].id, data: hojeIso(), hora: '', horarios: null, automatico: true }; carregarHorarios(); }
  const a = S.ag;
  const horarios = a.horarios === null ? '<p class="carregando">Buscando horários…</p>'
    : a.horarios.map((h) => `<button class="chip ${h === a.hora ? 'o' : ''}" data-hora="${esc(h)}" style="font-size:14px;padding:10px 14px">${esc(h)}</button>`).join('') || '<small>Sem horários livres neste dia.</small>';
  return `<div style="padding:12px 16px">${servicos.map((x) => `<button class="prod" data-servico="${Number(x.id)}" style="width:100%;text-align:left;${Number(x.id) === Number(a.servico) ? 'outline:2px solid var(--r);border-radius:14px' : ''}"><span class="tx"><b>${esc(x.nome)}</b><small>${esc(x.duracao_min ? x.duracao_min + ' min' : '')}</small><span class="pr">${brl(x.preco)}</span></span></button>`).join('')}
  <label class="fl" style="margin-top:12px">Dia<input type="date" id="agData" min="${hojeIso()}" max="${hojeIso(60)}" value="${esc(a.data)}"></label>
  <div style="display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 14px">${horarios}</div>
  <button class="btn" data-act="agendar" ${a.hora ? '' : 'disabled style="opacity:.5"'}>Confirmar agendamento</button></div>`;
}

// Serviço com duração é agendado; sem duração aparece só com o preço.
function servicosHtml(p, servicos) {
  const agendaveis = servicos.filter((x) => Number(x.duracao_min) > 0);
  const avulsos = servicos.filter((x) => !(Number(x.duracao_min) > 0));
  const lista = avulsos.length ? `<div style="padding:${agendaveis.length ? '0' : '12px'} 16px 12px">${agendaveis.length ? '<h3 class="sec">Outros serviços</h3>' : ''}${avulsos.map((x) => `<div class="prod"><span class="tx"><b>${esc(x.nome)}</b><small>${esc(x.descricao || '')}</small><span class="pr">${brl(x.preco)}</span></span></div>`).join('')}<small style="color:light-dark(#a69fb9,#9a90b4)">Para contratar, fale com a loja pelo telefone ou WhatsApp.</small></div>` : '';
  return (agendaveis.length ? agendarHtml(p, agendaveis) : '') + lista;
}

async function carregarHorarios(tentativas = 0) {
  const a = S.ag;
  a.horarios = null; a.hora = '';
  const marca = (a.marca = (a.marca || 0) + 1);
  const { ok, d } = await api(`/empresas/${a.loja}/horarios-livres?${new URLSearchParams({ data: a.data, servico_id: a.servico })}`);
  if (S.ag !== a || a.marca !== marca) return;
  const livres = ok ? d.data || [] : [];
  if (!livres.length && ok && a.automatico && tentativas < 14) {
    const proximo = new Date(a.data + 'T12:00:00'); proximo.setDate(proximo.getDate() + 1);
    a.data = proximo.toLocaleDateString('en-CA');
    carregarHorarios(tentativas + 1);
    return;
  }
  a.horarios = livres;
  if (S.view === 'loja') render(true);
}

async function agendar() {
  const a = S.ag;
  if (!a?.hora) return;
  const { ok, d } = await api('/cliente/agendamentos', { method: 'POST', body: { empresa_id: a.loja, servico_id: a.servico, inicio: `${a.data}T${a.hora}:00-03:00` } });
  if (!ok) { toast(esc(d?.message || 'Não foi possível agendar agora.')); carregarHorarios(); render(true); return; }
  S.ag = null; S.agendamentos = null;
  go('agendamentos');
  toast('Agendado! Veja os detalhes abaixo.');
}

async function baixarCalendario(url) {
  const r = await fetch(url, { headers: { Authorization: 'Bearer ' + token() } });
  if (!r.ok) { toast('Não foi possível gerar o arquivo agora.'); return; }
  const link = document.createElement('a');
  link.href = URL.createObjectURL(await r.blob());
  link.download = 'agendamento.ics';
  link.click();
  setTimeout(() => URL.revokeObjectURL(link.href), 5000);
}

V.agendamentos = () => `<div class="ptop"><button class="kb" data-go="perfil" aria-label="Voltar">${ic('back')}</button><b style="font:600 16px Fredoka">Meus agendamentos</b><span style="width:40px"></span></div><div class="body">${(S.agendamentos || []).map((a) => `<div class="card" style="margin:12px 16px"><h4>${esc(a.empresa?.nome || 'Loja')}</h4><small>${esc(a.servico?.nome || '')} · ${esc(quandoBr(a.inicio))}</small><div style="display:flex;gap:8px;margin-top:10px">${a.ics_url ? `<button class="chip" data-ics="${esc(a.ics_url)}">Adicionar ao calendário</button>` : ''}<button class="chip o" data-desmarcar="${Number(a.id)}">Cancelar</button></div></div>`).join('') || (S.agendamentos ? '<p class="empty">Você não tem horários marcados.</p>' : '<p class="carregando">Carregando…</p>')}</div>` + nav();

V.loja = () => {
  const L = S.loja[S.arg];
  if (!L) return `<div class="body"><p class="carregando">Carregando loja…</p></div>` + nav();
  const p = L.info;
  const slug = p.categoria_slug || p.ramo;
  const catalogo = L.vitrine?.catalogo || 'Cardápio';
  const secoes = secoesDoCardapio(L.produtos.filter((x) => x.tipo !== 'servico'), L.secoes, catalogo);
  const servicos = L.produtos.filter((x) => x.tipo === 'servico');
  const tabs = ['Promoções', ...(secoes.length ? [catalogo] : []), ...(servicos.length && S.recursos.agenda ? ['Serviços'] : []), 'Avaliações'];
  const t = S.tab && tabs.includes(S.tab) ? S.tab : 'Promoções';
  const cn = S.cart.empresa === p.id ? S.cart.itens.reduce((a, c) => a + c.q, 0) : 0;
  const vinculada = S.lojas.some((x) => Number(x.id) === Number(p.id));
  const pg = pontosDe(p.id);
  const card = L.info.cartao_fidelidade;
  let inner = '';
  if (t === 'Promoções') {
    inner = (L.bonus ? `<div class="card o bonus" style="margin-bottom:12px">${imgOk(L.bonus.imagem_url) ? `<img class="bimg" src="${esc(L.bonus.imagem_url)}" alt="">` : ''}<h4>${ic('gift')} Bônus de adesão: ${esc(L.bonus.titulo)}</h4><small>${esc(L.bonus.descricao || (L.bonus.vinculado ? 'Mostre seu QR Code no caixa.' : 'Entre no clube para ganhar.'))}</small>${L.bonus.vinculado ? '<button class="btn" data-act="myqr" style="margin-top:12px">Mostrar meu QR Code</button>' : ''}</div>` : '')
      + `<div class="pgrid">${L.promos.map((pr) => cartaoPromo({ ...pr, empresa: { nome: p.nome, categoria_slug: p.ramo } }, p)).join('')}</div>`
      + (card ? `<div class="card" style="margin-bottom:6px">${imgOk(card.imagem_url) ? `<img class="bimg" src="${esc(card.imagem_url)}" alt="">` : ''}<h4>${esc(card.regra_ganho || 'Ganhe 1 ponto a cada visita')}</h4><small>${vinculada ? `${pg ? `${pg.current_points}/${pg.required_points} pontos · ` : ''}Prêmio: ${esc(card.recompensa_descricao)}` : `Leia o QR Code no balcão da ${esc(p.nome)} ou entre no clube agora.`}</small><div class="mini"><i style="width:${pg ? Math.min(100, pg.percentage || 0) : 0}%"></i></div><button class="btn" data-act="${vinculada ? 'myqr' : 'vincular'}" style="margin-top:12px">${vinculada ? (pg?.reward_available ? 'Resgatar prêmio' : 'Mostrar meu QR Code') : 'Entrar no clube'}</button></div>` : '')
      + (!card && !vinculada ? `<div class="card" style="margin-bottom:6px"><h4>Clube ${esc(p.nome)}</h4><small>Entre para receber as promoções e os bônus desta loja.</small><button class="btn" data-act="vincular" style="margin-top:12px">Entrar no clube</button></div>` : '')
      + (!L.promos.length && !card ? '<p class="empty">Esta loja ainda não publicou promoções.</p>' : '');
  } else if (t === 'Avaliações') {
    const r = L.aval;
    const tot = r.summary?.total || 0;
    const avg = Number(r.summary?.average || 0).toFixed(1);
    const dist = r.summary?.distribution || [];
    const mine = r.items.find((x) => Number(x.user_id) === Number(S.user?.id));
    inner = `<div class="rev"><div class="rbig"><div class="n"><b>${avg}</b>${stars(+avg)}<small>${tot} avaliações</small></div><div class="hist">${[5, 4, 3, 2, 1].map((n) => { const c = dist.find((d) => d.star === n)?.total || 0; return `<div>${n}<i><u style="width:${tot ? (c / tot) * 100 : 0}%"></u></i></div>`; }).join('')}</div></div>
  ${mine ? `<p class="thx">Obrigado por enviar sua avaliação! Não esqueça de avaliar quando voltar novamente.</p><b style="font-size:13px">Minha última avaliação</b><div class="ritem"><span class="a" style="background:var(--r)">${esc((S.user?.name || 'V')[0])}</span><div><b style="font-size:13px">${esc(S.user?.name || 'Você')}</b>${stars(mine.estrelas)}<small>${esc(mine.comentario || '')}</small></div></div>` : ''}
  ${vinculada ? '<button class="btn w" data-act="avaliar" style="margin:12px 0">Avaliar atendimento</button>' : '<p class="thx">Entre no clube desta loja para avaliar o atendimento.</p>'}
  <div style="display:flex;justify-content:space-between"><b style="font-size:13px">Avaliações dos usuários</b><small style="color:light-dark(#a69fb9,#9a90b4)">Mais recentes ▾</small></div>
  ${r.items.filter((x) => x !== mine).map((x, i) => `<div class="ritem"><span class="a" style="background:${['#FF6500', '#7022E8', '#3A0E8C', '#E8590C'][i % 4]}">${esc((x.cliente?.nome || 'C')[0])}</span><div><b style="font-size:13px">${esc(x.cliente?.nome || 'Cliente')}</b> ${stars(x.estrelas)}<small>${esc(x.comentario || '')}</small></div></div>`).join('') || '<p class="empty" style="padding:20px">Ainda sem avaliações.</p>'}</div>`;
  } else if (t === 'Serviços') {
    inner = servicosHtml(p, servicos);
  } else {
    inner = (secoes.length > 1 ? `<div class="secs">${secoes.map(([nome], i) => `<button class="chip" data-sec="${i}">${esc(nome)}</button>`).join('')}</div>` : '')
      + secoes.map(([nome, itens], i) => `<h3 class="sec" id="sec${i}">${esc(nome)}</h3>` + itens.map((x) => { const k = 'p' + x.id; return `<div class="prod"><button class="ph" data-add="${Number(x.id)}" aria-label="Adicionar ${esc(x.nome)}">${imagem(x.imagem, quadro(slug))}</button><button class="tx" data-add="${Number(x.id)}" style="text-align:left"><b>${esc(x.nome)}</b><small>${esc(x.descricao || '')}</small><span class="pr">${brl(x.preco)}</span></button><button class="hrt ${S.fav.includes(k) ? 'on' : ''}" data-fav="${k}" aria-label="Favoritar">${ic('heart')}</button></div>`; }).join('')).join('')
      + (S.recursos.pedidos ? `<p style="font-size:12px;color:light-dark(#a69fb9,#9a90b4);padding:10px 16px">Toque no produto para adicionar ao carrinho.</p>` : '');
  }
  const capas = [p.banner, ...L.promos.map((x) => x.imagem_url)].filter(imgOk).slice(0, 3);
  const slides = capas.length ? capas.map((u) => `<img src="${esc(u)}" alt="">`) : [faixa(slug)];
  return `<div class="ltop"><div style="display:flex;gap:8px"><button class="kb" data-act="back" aria-label="Voltar">${ic('back')}</button>${S.recursos.pedidos && (secoes.length || cn) ? `<button class="kb o" data-act="cart" aria-label="Carrinho">${ic('cart')}${cn ? `<span class="bd">${cn}</span>` : ''}</button>` : ''}</div><span class="rt">${ic('star')}${Number(p.avaliacao_media || 0).toFixed(1)}</span></div>
 <div class="body"><div class="cov"><div class="sl" id="sl">${slides.join('')}</div><div class="logo">${logoDe(p)}</div><div class="dots" id="dots">${slides.map((_, i) => `<i class="${i ? '' : 'on'}"></i>`).join('')}</div></div>
 <div class="lnm"><h2>${esc(p.nome)}</h2>${p.descricao ? `<p class="bio" data-act="bio">${esc(p.descricao)}</p>` : ''}${telefoneDe(p) || enderecoDe(p) ? `<div class="ctt">${telefoneDe(p) ? `<button data-act="tel">${ic('phone')}${esc(telefoneDe(p))}</button>` : ''}${enderecoDe(p) ? `<button data-act="map">${ic('pin')}${esc(enderecoDe(p))}</button>` : ''}</div>` : ''}${horarioDe(p)}${deliveryDe(p)}</div>
 <div class="tabs" role="tablist">${tabs.map((x) => `<button role="tab" data-tab="${esc(x)}" aria-selected="${x === t}">${esc(x)}</button>`).join('')}</div><div class="tabc">${inner}</div><div style="height:12px"></div></div>
 <div class="icr"><div><button data-act="tel" aria-label="Telefone">${ic('phone')}</button><button data-act="map" aria-label="Endereço">${ic('pin')}</button><button data-act="share" aria-label="Compartilhar">${ic('share')}</button></div><div><button class="wa" data-act="wa" aria-label="WhatsApp">${ic('wa')}</button><button class="fb" data-act="fbk" aria-label="Facebook">${ic('fb')}</button><button class="ig" data-act="igm" aria-label="Instagram">${ic('ig')}</button></div></div>` + nav();
};

V.promo = () => {
  const pr = [...S.promos, ...(S.perto?.promos || [])].find((x) => Number(x.id) === Number(S.arg)) || Object.values(S.loja).flatMap((l) => l.promos).find((x) => Number(x.id) === Number(S.arg));
  if (!pr) return `<div class="body"><p class="carregando">Promoção não encontrada.</p></div>` + nav();
  const empresaId = pr.empresa_id;
  const p = lojaPorId(empresaId) || pr.empresa || {};
  const slug = p.categoria_slug || pr.empresa?.categoria_slug || p.ramo;
  const k = 'r' + pr.id;
  const grande = pr.destaque || pr.texto_curto || (Number(pr.desconto) ? `${Number(pr.desconto)}% OFF` : pr.titulo);
  return `<div class="ptop"><button class="kb" data-act="back" aria-label="Voltar">${ic('back')}</button><button class="hrt ${S.fav.includes(k) ? 'on' : ''}" data-fav="${k}" aria-label="Favoritar">${ic('heart')}</button><button class="kb o" data-act="share" aria-label="Compartilhar">${ic('share')}</button></div>
 <div class="body pbody"><div class="pimg">${imgOk(pr.imagem_url) ? `<img src="${esc(pr.imagem_url)}" alt="">` : faixa(slug)}<div class="tt">${esc(grande)}</div></div>
 <div class="pinfo"><h3>${esc(pr.titulo)}</h3><p>${esc(pr.descricao || '')}</p><p style="font-size:12px;color:light-dark(#a69fb9,#9a90b4)">${esc(p.nome || '')} · válido até ${esc(pr.validade ? pr.validade.split('-').reverse().join('/') : 'enquanto durar')}</p></div>
 <div style="padding:0 18px 18px"><button class="btn" data-act="myqr">Usar no balcão</button><p style="font-size:12px;color:light-dark(#a69fb9,#9a90b4);text-align:center;margin-top:8px">Mostre seu QR Code no caixa para validar.</p></div></div>` + nav();
};

V.msgs = () => `<div class="hdr"><img class="sym" src="/img/winvo-anel.svg?v=pc2" alt=""><div class="hi">Suas<b>Notificações</b></div></div><div class="body">${S.ntf.map((n) => {
  const img = n.payload?.imagem;
  return `<button class="msg ${n.read_at ? '' : 'un'}" data-ntf="${Number(n.id)}"><span class="th">${imgOk(img) ? `<img src="${esc(img)}" alt="" style="width:100%;height:100%;object-fit:cover">` : faixa('oferta')}</span><span><b>${esc(n.title)}</b><small>${esc(n.message || '')}</small></span></button>`;
}).join('') || '<p class="empty">Sem notificações por enquanto.</p>'}</div>` + nav();

V.perfil = () => {
  const u = S.user || {};
  const niver = u.data_nascimento ? String(u.data_nascimento).slice(0, 10) : '';
  return `<div class="pfh"><span class="a">${esc((u.name || 'C')[0].toUpperCase())}</span><div><h3 style="font-size:20px">${esc(u.name || '')}</h3><small>${esc(u.email || '')}</small></div></div>
 <div class="body"><div class="card o"><h4>${ic('gift')} Bônus de aniversário</h4><small>${niver ? `Seu aniversário: ${niver.split('-').reverse().slice(0, 2).join('/')}. No mês, os parceiros liberam presentes.` : 'Informe sua data de nascimento para ganhar presentes no seu mês.'}</small></div>
 <div class="card"><h4>Meus pontos</h4>${S.lojas.map((p) => `<div style="display:flex;justify-content:space-between;font-size:13px;margin-top:8px"><span>${esc(p.nome)}</span><b>${pontosDe(p.id)?.current_points ?? p.meus_pontos ?? 0} pts</b></div>`).join('') || '<small>Entre no clube de uma loja para começar.</small>'}</div>
 <button class="mi" data-act="myqr">${ic('qr')}Meu QR Code</button><button class="mi" data-go="msgs">${ic('bell')}Notificações</button>${S.recursos.pedidos ? `<button class="mi" data-go="pedidos">${ic('cart')}Meus pedidos</button>` : ''}${S.recursos.agenda ? `<button class="mi" data-go="agendamentos">${ic('cake')}Meus agendamentos</button>` : ''}<button class="mi" data-go="hist">${ic('chart')}Histórico de pontos</button><button class="mi" data-act="favs">${ic('heart')}Favoritos (${S.fav.length})</button>
 <label class="mi" style="cursor:default">${ic('cake')}<span style="flex:1">Aniversário</span><input type="date" id="niv" value="${esc(niver)}" ${niver ? 'disabled' : ''} style="font:14px Poppins;border:1px solid light-dark(#ebe6f4,#2e2738);border-radius:8px;padding:4px"></label>
 <button class="mi" data-act="passos">${ic('bell')}Notificações, localização e tela inicial</button>
 <button class="mi" data-tdt-theme-toggle>${ic('user')}Tema claro ou escuro</button>
 <a class="mi" href="/minha_conta.html" style="text-decoration:none;color:inherit">${ic('user')}E-mail e senha</a>
 <a class="mi" href="/privacidade.html" style="text-decoration:none;color:inherit">${ic('user')}Privacidade e termos</a>
 <button class="mi" data-act="sair">${ic('out')}Sair</button></div>` + nav();
};

V.pedidos = () => `<div class="ptop"><button class="kb" data-go="perfil" aria-label="Voltar">${ic('back')}</button><b style="font:600 16px Fredoka">Meus pedidos</b><span style="width:40px"></span></div><div class="body">${(S.pedidos || []).map((p) => `<div class="msg"><span class="th" style="display:grid;place-items:center;background:var(--lav);color:var(--r)">${ic('cart')}</span><span style="flex:1"><b>${esc(p.empresa?.nome || 'Loja')} · ${brl(p.total_centavos / 100)}</b><small>${esc({ recebido: 'Recebido', preparando: 'Em preparo', pronto: 'Pronto para retirar', entregue: 'Entregue', cancelado: 'Cancelado' }[p.status] || p.status)} · ${esc((p.itens || []).map((i) => `${i.quantidade}× ${i.nome}`).join(', '))}</small></span>${p.status === 'recebido' ? `<button class="chip o" data-cancelar="${Number(p.id)}">Cancelar</button>` : ''}</div>`).join('') || (S.pedidos ? '<p class="empty">Você ainda não fez pedidos.</p>' : '<p class="carregando">Carregando…</p>')}</div>` + nav();

V.hist = () => `<div class="ptop"><button class="kb" data-go="perfil" aria-label="Voltar">${ic('back')}</button><b style="font:600 16px Fredoka">Histórico de pontos</b><span style="width:40px"></span></div><div class="body">${(S.hist || []).map((h) => `<div class="msg"><span class="th" style="display:grid;place-items:center;background:var(--lav);color:var(--r)">${ic('star')}</span><span style="flex:1"><b>${esc(h.empresa?.nome || h.empresa_nome || 'Loja')}</b><small>${esc(h.descricao || '')}</small></span><b style="color:${Number(h.pontos) < 0 ? '#c92a2a' : 'var(--o)'}">${Number(h.pontos) > 0 ? '+' : ''}${Number(h.pontos || 0)}</b></div>`).join('') || (S.hist ? '<p class="empty">Ainda sem movimentação.</p>' : '<p class="carregando">Carregando…</p>')}</div>` + nav();

/* ---------- notificações no aparelho ---------- */
const temPush = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
const chavePush = (t) => Uint8Array.from(atob((t + '='.repeat((4 - (t.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
async function ativarPush(pedir) {
  if (!temPush()) { if (pedir) toast('Para receber avisos no iPhone, adicione o app à tela de início e abra por lá.'); return; }
  try {
    const permissao = pedir ? await Notification.requestPermission() : Notification.permission;
    if (permissao !== 'granted') { if (pedir) toast('Notificações bloqueadas. Libere nos ajustes do aparelho.'); return; }
    const { d } = await api('/push/public-key');
    if (!d?.configured) return;
    await navigator.serviceWorker.register('/sw-push.js');
    const reg = await navigator.serviceWorker.ready;
    const assinatura = await reg.pushManager.getSubscription()
      || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: chavePush(d.vapidPublicKey) });
    const { ok } = await api('/push/subscribe', { method: 'POST', body: assinatura.toJSON() });
    if (pedir) { toast(ok ? 'Notificações ativadas.' : 'Não foi possível ativar agora.'); if (!scr.querySelector('.sheet')) render(true); }
  } catch { if (pedir) toast('Não foi possível ativar as notificações.'); }
}

/* ---------- tela inicial ---------- */
const instalado = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
const ehIOS = () => /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
let convite = null;
window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); convite = e; });
let localizacao = localStorage.getItem('prime_local') || 'prompt';
function marcarLocalizacao(estado) { localizacao = estado; localStorage.setItem('prime_local', estado); }
navigator.permissions?.query({ name: 'geolocation' }).then((p) => {
  const ler = () => { if (p.state !== 'prompt') marcarLocalizacao(p.state); };
  ler(); p.onchange = ler;
}).catch(() => null);

function passos() {
  const aviso = temPush() ? Notification.permission : 'indisponivel';
  const comoInstalar = ehIOS()
    ? 'Toque em <b>Compartilhar</b> (quadrado com a seta para cima), depois em <b>Adicionar à Tela de Início</b>. Abra pelo ícone novo e entre com seu e-mail.'
    : 'Toque no menu <b>⋮</b> do navegador e escolha <b>Instalar app</b> ou <b>Adicionar à tela inicial</b>.';
  const textoAviso = {
    granted: 'Você vai receber as promoções das suas lojas.',
    denied: 'Os avisos estão bloqueados. Libere nos ajustes do celular, em Notificações.',
    default: 'Toque em Ativar e depois em <b>Permitir</b>.',
    indisponivel: ehIOS() ? 'No iPhone, faça primeiro o passo 1 e abra o app pelo ícone.' : 'Este navegador não recebe avisos. Abra no Chrome.',
  };
  const textoLocal = {
    granted: 'Você já vê as promoções perto de você.',
    denied: 'A localização está bloqueada. Libere nos ajustes do celular, em Localização.',
    prompt: 'Para ver as promoções perto de você. Toque em Ativar e depois em <b>Permitir</b>.',
  };
  return [
    { titulo: 'Adicionar à tela inicial', feito: instalado(), texto: instalado() ? 'O app já está na sua tela inicial.' : comoInstalar, acao: !instalado() && convite ? ['instalar', 'Adicionar'] : null },
    { titulo: 'Ativar as notificações', feito: aviso === 'granted', texto: textoAviso[aviso], acao: aviso === 'default' ? ['push', 'Ativar'] : null },
    { titulo: 'Ativar a localização', feito: localizacao === 'granted', texto: textoLocal[localizacao], acao: localizacao === 'prompt' ? ['local', 'Ativar'] : null },
  ];
}
const faltam = () => passos().filter((x) => !x.feito).length;

function passosSheet() {
  scr.querySelector('.sheet')?.remove();
  const d = layer('sheet', `<div><h3>Prepare seu app</h3><p>Três passos para não perder nenhuma promoção.</p>${passos().map((x, i) => `<div class="card" style="margin:0 0 10px"><h4>${x.feito ? '✓' : i + 1 + '.'} ${x.titulo}</h4><small>${x.texto}</small>${x.acao ? `<button class="btn" data-passo="${x.acao[0]}" style="margin-top:10px">${x.acao[1]}</button>` : ''}</div>`).join('')}<button class="btn w" data-passo="fechar">${faltam() ? 'Agora não' : 'Pronto'}</button></div>`);
  d.addEventListener('click', async (e) => {
    const qual = e.target.closest('[data-passo]')?.dataset.passo;
    if (!qual) return;
    if (qual === 'fechar') { d.remove(); render(true); return; }
    if (qual === 'instalar') { const c = convite; convite = null; c.prompt(); await c.userChoice; }
    if (qual === 'push') await ativarPush(true);
    if (qual === 'local') {
      const aqui = await new Promise((ok) => navigator.geolocation.getCurrentPosition(() => ok('granted'), (erro) => ok(erro.code === 1 ? 'denied' : 'prompt'), { timeout: 10000 }));
      marcarLocalizacao(aqui);
    }
    passosSheet();
  });
}

// Quem entra pelo QR da loja cai na página dela, então o convite vale ali também.
const ondePassos = () => S.view === 'home' || (S.view === 'loja' && !!S.loja[S.arg]);
function sugerirPassos() {
  if (sessionStorage.getItem('prime_passos') || !/Android|iPhone|iPad|iPod/.test(navigator.userAgent)) return;
  setTimeout(() => {
    if (!ondePassos() || sessionStorage.getItem('prime_passos') || !faltam()) return;
    if (scr.querySelector('.pop,.sheet,.cam')) { sugerirPassos(); return; }
    sessionStorage.setItem('prime_passos', '1');
    passosSheet();
  }, 1500);
}

/* ---------- popups ---------- */
// Foto grande da campanha ou do bônus com a logo da loja por cima; sem foto, a logo ocupa o topo.
function topoDoAviso(imagemUrl, logo, nomeLoja) {
  const selo = imgOk(logo) ? `<img src="${esc(logo)}" alt="">` : `<span class="ini">${iniciais(nomeLoja)}</span>`;
  if (!imgOk(imagemUrl)) return `<div class="wl"><div>${selo}</div></div>`;
  return `<div class="ban foto"><img src="${esc(imagemUrl)}" alt=""><span class="selo">${selo}</span></div>`;
}
function bonusPop(p, bonus, vinculado) {
  const d = layer('pop', `<div role="dialog" aria-modal="true">${topoDoAviso(bonus.imagem_url, p.logo, p.nome)}
 <div class="pb aviso"><small>${esc(p.nome)}</small><h3>Bônus de adesão: ${esc(bonus.titulo)}</h3><p>${esc(bonus.descricao || '')}</p><p>${vinculado ? 'Mostre seu QR Code no caixa para usar.' : 'Entre no clube desta loja para ganhar.'}</p></div>
 <div class="pf"><span></span><button class="ok">OK</button></div></div>`);
  d.querySelector('.ok').onclick = () => { d.remove(); if (temPush() && Notification.permission === 'default') ativarPush(true); };
}
function ntfPop(n) {
  const pl = n.payload || {};
  const loja = pl.empresa_nome || '';
  const titulo = loja && String(n.title || '').startsWith(loja + ': ') ? n.title.slice(loja.length + 2) : n.title;
  const lojaId = Number(pl.empresa_id) || Number((String(pl.url || '').match(/id=(\d+)/) || [])[1]) || 0;
  const d = layer('pop', `<div role="dialog" aria-modal="true">${topoDoAviso(pl.imagem, pl.logo, loja || 'Prime Clube')}
 <div class="pb aviso">${loja ? `<small>${esc(loja)}</small>` : ''}<h3>${esc(titulo)}</h3><p>${esc(n.message || '')}</p></div>
 <div class="pf">${lojaId && !(S.view === 'loja' && Number(S.arg) === lojaId) ? '<button class="vl">Ver loja</button>' : '<span></span>'}<button class="ok">OK</button></div></div>`);
  const lida = () => { if (!n.read_at) { n.read_at = new Date().toISOString(); api(`/notifications/${Number(n.id)}/read`, { method: 'POST' }); } d.remove(); };
  d.querySelector('.ok').onclick = () => { lida(); render(true); };
  d.querySelector('.vl')?.addEventListener('click', () => { lida(); S.tab = null; go('loja', lojaId); });
}
// Cada aviso novo abre uma vez; na página da loja, o aviso daquela loja tem prioridade (é o caminho de quem toca no push).
function mostrarAvisoNovo() {
  if (scr.querySelector('.pop,.sheet,.cam') || document.querySelector('.aceite')) return;
  const vistos = JSON.parse(localStorage.getItem('prime_avisos_vistos') || '[]');
  const recente = (x) => !x.read_at && !vistos.includes(Number(x.id)) && Date.now() - new Date(x.created_at || 0).getTime() < 7 * 86400000;
  const daLoja = S.view === 'loja' ? S.ntf.find((x) => recente(x) && Number(x.payload?.empresa_id) === Number(S.arg)) : null;
  const n = daLoja || (S.view === 'home' ? S.ntf.find(recente) : null);
  if (!n) return;
  localStorage.setItem('prime_avisos_vistos', JSON.stringify([...vistos, Number(n.id)].slice(-200)));
  setTimeout(() => { if (!scr.querySelector('.pop,.sheet,.cam')) ntfPop(n); }, 500);
}
function welcome(p) {
  const d = layer('pop', `<div role="dialog" aria-modal="true"><div class="wl"><div>${logoDe(p)}</div></div>
 <div class="pb" style="padding-top:16px"><h3>Bem-vindo ao programa de fidelidade ${esc(p.nome)}</h3><p>Pronto! A cada visita você ganha pontos. Mostre seu QR Code no caixa.</p></div>
 <div class="pf"><span></span><button class="ok">OK</button></div></div>`);
  d.querySelector('.ok').onclick = () => { d.remove(); if (temPush() && Notification.permission === 'default') ativarPush(true); };
}
function rateSheet(id) {
  const p = lojaPorId(id) || { nome: 'a loja' };
  let r = 0;
  const d = layer('sheet', `<div><h3>Como foi o atendimento?</h3><p>Sua avaliação vai direto para ${esc(p.nome)}.</p><div class="rate">${[1, 2, 3, 4, 5].map((n) => `<button data-r="${n}" aria-label="${n} estrelas">★</button>`).join('')}</div><label class="fl">Comentário (opcional)<textarea id="rc" rows="2" maxlength="500"></textarea></label><button class="btn" id="rok">Enviar avaliação</button></div>`);
  d.querySelectorAll('[data-r]').forEach((b) => { b.onclick = () => { r = +b.dataset.r; d.querySelectorAll('[data-r]').forEach((x) => x.classList.toggle('on', +x.dataset.r <= r)); }; });
  d.querySelector('#rok').onclick = async () => {
    if (!r) { d.remove(); toast('Tudo bem, fica para a próxima.'); return; }
    const corpo = { estrelas: r, nota: r, comentario: d.querySelector('#rc').value.trim() || null };
    let res = await api(`/empresas/${id}/avaliacoes`, { method: 'POST', body: corpo });
    if (!res.ok && res.status === 422) res = await api(`/empresas/${id}/avaliacoes/minha`, { method: 'PUT', body: corpo });
    d.remove();
    toast(res.ok ? 'Obrigado pela avaliação!' : esc(res.d?.message || 'Não foi possível enviar agora.'));
    if (res.ok) { delete S.loja[id]; abrirLoja(id); }
  };
}
async function myQR() {
  const d = layer('sheet', `<div><h3>Meu QR Code</h3><p>Mostre no caixa para o lojista registrar sua visita.</p><div class="qrw"><div id="qrc">Gerando…</div></div><button class="btn w" id="qx">Fechar</button></div>`);
  d.querySelector('#qx').onclick = () => d.remove();
  const { ok, d: r } = await api('/cliente/meu-qrcode');
  if (!ok) { d.querySelector('#qrc').textContent = 'QR indisponível agora.'; return; }
  const svg = r.data?.qrcode_svg || '';
  d.querySelector('#qrc').innerHTML = svg.startsWith('<svg') || svg.startsWith('<?xml') ? svg : (svg ? `<img src="${esc(svg)}" alt="QR Code">` : '');
  esperarBalcao(d);
}
const ehPonto = (n) => n.type === 'ponto' || n.payload?.kind === 'ponto';
async function atualizarTudo() {
  await carregarBase();
  S.loja = {};
  if (S.view === 'loja') await abrirLoja(S.arg); else render(true);
}
async function retratoDoBalcao(lojaId) {
  const [n, p, b] = await Promise.all([api('/notifications'), api('/cliente/promocoes'), lojaId ? api(`/cliente/bonus-adesao/disponivel/${lojaId}`) : null]);
  const a = b?.d?.data;
  return {
    ntf: n.d?.data?.data || n.d?.data || [],
    promos: (p.d?.data || []).filter((x) => x.viewer_status !== 'redeemed').map((x) => Number(x.id)),
    bonus: a?.bonus?.status === 'available' && a.status === 'available',
  };
}
// Enquanto o QR está na tela, percebe o ponto, a promoção ou o bônus validado no balcão e atualiza o app.
async function esperarBalcao(d) {
  const lojaId = S.view === 'loja' ? S.arg : '';
  const ultimo = Math.max(0, ...S.ntf.map((n) => Number(n.id) || 0));
  const antes = await retratoDoBalcao(lojaId);
  for (;;) {
    await new Promise((ok) => setTimeout(ok, 4000));
    if (!d.isConnected) { await atualizarTudo(); return; }
    if (document.hidden) continue;
    const agora = await retratoDoBalcao(lojaId);
    const ponto = agora.ntf.find((n) => ehPonto(n) && Number(n.id) > ultimo && !n.read_at);
    const usouPromo = antes.promos.some((id) => !agora.promos.includes(id));
    const usouBonus = antes.bonus && !agora.bonus;
    if (!d.isConnected) { await atualizarTudo(); return; }
    if (!ponto && !usouPromo && !usouBonus) continue;
    d.remove();
    if (ponto) {
      const vistos = JSON.parse(localStorage.getItem('prime_avisos_vistos') || '[]');
      localStorage.setItem('prime_avisos_vistos', JSON.stringify([...vistos, Number(ponto.id)].slice(-200)));
    }
    if (usouPromo && S.view === 'promo') { history.back(); await new Promise((ok) => setTimeout(ok, 400)); }
    await atualizarTudo();
    if (ponto) ntfPop(ponto); else toast(usouBonus ? 'Bônus de adesão usado. Aproveite!' : 'Promoção validada no balcão. Aproveite!');
    return;
  }
}
function cartSheet() {
  const itens = S.cart.itens;
  const tot = itens.reduce((a, c) => a + c.q * c.pr, 0);
  const lj = S.cart.empresa ? lojaPorId(S.cart.empresa) : null;
  const d = layer('sheet', `<div><h3>Seu carrinho</h3><p>${lj ? esc(lj.nome) : 'Nenhum item ainda'}</p>${itens.map((c, i) => `<div class="cline"><span style="flex:1">${esc(c.n)}</span><span class="qty"><button data-q="${i}|-1" aria-label="Menos">−</button>${c.q}<button data-q="${i}|1" aria-label="Mais">+</button></span><b style="width:80px;text-align:right">${brl(c.q * c.pr)}</b></div>`).join('')}
 ${itens.length ? `<div class="cline" style="border:0;font-weight:700"><span>Total</span><span>${brl(tot)}</span></div><label class="fl" style="margin-top:8px">Receber como<select><option>Retirar no local</option></select></label><label class="fl">Observação<textarea id="cobs" rows="2" maxlength="280" placeholder="Ex.: sem cebola"></textarea></label><button class="btn" id="buy">Finalizar pedido</button>` : '<p class="empty" style="padding:20px">Adicione produtos pelo cardápio da loja.</p>'}</div>`);
  d.querySelectorAll('[data-q]').forEach((b) => { b.onclick = () => { const [i, dl] = b.dataset.q.split('|').map(Number); S.cart.itens[i].q += dl; if (S.cart.itens[i].q < 1) S.cart.itens.splice(i, 1); if (!S.cart.itens.length) S.cart.empresa = null; salvar(); d.remove(); cartSheet(); render(true); }; });
  const by = d.querySelector('#buy');
  if (by) by.onclick = async () => {
    by.disabled = true;
    const { ok, d: r } = await api('/cliente/pedidos', { method: 'POST', body: { empresa_id: S.cart.empresa, itens: S.cart.itens.map((c) => ({ produto_id: c.id, quantidade: c.q })), observacao: d.querySelector('#cobs').value.trim() } });
    if (!ok) { by.disabled = false; toast(esc(r?.message || 'Não foi possível enviar o pedido.')); return; }
    S.cart = { empresa: null, itens: [] }; salvar(); d.remove(); render(true);
    toast(`Pedido #${Number(r.data?.id)} enviado! Acompanhe em <b>Meus pedidos</b>.`);
  };
}

/* ---------- navegação ---------- */
function render(keep) {
  const pos = keep ? scr.querySelector('.body')?.scrollTop : 0;
  scr.innerHTML = (V[S.view] || V.home)();
  scr.dataset.v = V[S.view] ? S.view : 'home';
  if (keep && scr.querySelector('.body')) scr.querySelector('.body').scrollTop = pos;
  const sl = $('#sl');
  if (sl) sl.addEventListener('scroll', () => { const i = Math.round(sl.scrollLeft / sl.clientWidth); document.querySelectorAll('#dots i').forEach((d, k) => d.classList.toggle('on', k === i)); });
  if (S.view === 'home' || S.view === 'loja') sugerirPassos();
  if (S.view === 'home') mostrarAvisoNovo();
}
function go(v, arg = '') { const h = '#' + v + (arg !== '' ? '/' + arg : ''); if (location.hash === h) rota(); else location.hash = h; }
async function rota() {
  const [v, arg = ''] = location.hash.replace(/^#/, '').split('/');
  const publicas = ['splash', 'cad', 'login'];
  if (!token() && !publicas.includes(v)) { S.view = 'splash'; render(); return; }
  if (token() && publicas.includes(v)) { location.replace('#home'); return; }
  const desligada = (v === 'pedidos' && !S.recursos.pedidos) || (v === 'agendamentos' && !S.recursos.agenda);
  S.view = V[v] && !desligada ? v : (token() ? 'home' : 'splash');
  S.arg = arg;
  closeLayers();
  render();
  scr.querySelector('.body')?.scrollTo(0, 0);
  if (S.view === 'loja') abrirLoja(arg);
  if (S.view === 'lojas') carregarPerto();
  if (['home', 'lojas', 'loja', 'msgs'].includes(S.view)) atualizarSeAntigo();
  if (S.view === 'busca' && !S.cats) api('/categorias').then(({ d }) => { S.cats = d?.data || []; if (S.view === 'busca') render(true); });
  if (S.view === 'pedidos') api('/cliente/pedidos').then(({ d }) => { S.pedidos = d?.data || []; if (S.view === 'pedidos') render(true); });
  if (S.view === 'agendamentos') api('/cliente/agendamentos').then(({ d }) => { S.agendamentos = d?.data || []; if (S.view === 'agendamentos') render(true); });
  if (S.view === 'hist') api('/pontos/historico').then(({ d }) => { S.hist = d?.data?.data || d?.data || []; if (S.view === 'hist') render(true); });
}
async function abrirLoja(id) {
  if (!id) return;
  if (!S.loja[id]) {
    const [info, promos, produtos, aval, adesao] = await Promise.all([api(`/empresas/${id}`), api(`/empresas/${id}/promocoes`), api(`/empresas/${id}/produtos`), api(`/empresas/${id}/avaliacoes`), api(`/cliente/bonus-adesao/disponivel/${id}`)]);
    if (!info.ok) { toast('Loja indisponível.'); go('home'); return; }
    S.loja[id] = { info: info.d.data, promos: (promos.d?.data || []).filter((p) => p.viewer_status !== 'redeemed'), produtos: produtos.d?.data || [], secoes: produtos.d?.secoes || [], vitrine: produtos.d?.vitrine, aval: aval.d?.data || { summary: {}, items: [] } };
    const a = adesao.d?.data;
    if (a?.bonus?.status === 'available' && ['available', 'not_linked'].includes(a.status)) {
      S.loja[id].bonus = { ...a.bonus, vinculado: a.status === 'available' };
    }
  }
  if (S.view !== 'loja' || String(S.arg) !== String(id)) return;
  render(true);
  const bonus = S.loja[id].bonus;
  const visto = `prime_bonus_${S.user?.id}_${id}`;
  if (bonus && !localStorage.getItem(visto)) { localStorage.setItem(visto, '1'); bonusPop(S.loja[id].info, bonus, bonus.vinculado); } else mostrarAvisoNovo();
}

const lerLocalizacao = () => new Promise((ok) => {
  if (!navigator.geolocation) { ok(null); return; }
  const prazo = setTimeout(() => ok(null), 9000);
  navigator.geolocation.getCurrentPosition((p) => { clearTimeout(prazo); ok({ lat: p.coords.latitude, lng: p.coords.longitude }); }, () => { clearTimeout(prazo); ok(null); }, { timeout: 8000, maximumAge: 600000 });
});

async function carregarPerto() {
  const aqui = await lerLocalizacao();
  if (!aqui) S.perto = { semLocal: true };
  else {
    const qs = new URLSearchParams({ lat: aqui.lat, lng: aqui.lng, raio_km: 4 });
    const [lojas, promos] = await Promise.all([api('/descobrir?' + qs), api('/descobrir/promocoes?' + qs)]);
    S.perto = { lojas: (lojas.d?.data || []).map((x) => ({ ...x, ramo: x.categoria_slug })), promos: promos.d?.data || [] };
  }
  if (S.view === 'lojas') render(true);
}

async function buscar() {
  if (!S.q && !S.cat) { S.resultados = null; render(true); return; }
  if (!S.coords) S.coords = await lerLocalizacao() || { lat: -23.5505, lng: -46.6333 };
  const qs = new URLSearchParams({ lat: S.coords.lat, lng: S.coords.lng, raio_km: 50, ...(S.q ? { q: S.q } : {}), ...(S.cat ? { categoria: S.cat } : {}) });
  const { d } = await api('/descobrir?' + qs);
  S.resultados = (d?.data || []).map((x) => ({ ...x, ramo: S.cat || x.categoria_slug }));
  if (S.view === 'busca') render(true);
}

function sair(silencioso) {
  if (!silencioso) api('/logout', { method: 'POST' });
  localStorage.removeItem(TOKEN); localStorage.removeItem(USUARIO);
  S.user = null; S.lojas = []; location.replace('#splash'); if (silencioso) rota();
}

async function entrar(resposta) {
  const tk = resposta.token || resposta.data?.token;
  const u = resposta.user || resposta.data?.user;
  if (!tk || !u) return false;
  localStorage.setItem(TOKEN, tk);
  localStorage.setItem(USUARIO, JSON.stringify(u));
  const perfil = String(u.perfil || '').toLowerCase();
  if (DESTINO_POR_PERFIL[perfil]) { location.href = DESTINO_POR_PERFIL[perfil]; return true; }
  const pendente = (localStorage.getItem('tem_de_tudo_pending_company_qr') || '').trim();
  if (pendente) { location.href = '/vincular_empresa.html?code=' + encodeURIComponent(pendente); return true; }
  await carregarBase();
  ativarPush(false);
  pedirNovoAceite();
  location.replace('#home');
  return true;
}

/* ---------- ações ---------- */
scr.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (e.target.id === 'fLog') {
    const erro = $('#lErro'); erro.textContent = '';
    const { d } = await api('/auth/login', { method: 'POST', body: { email: $('#le').value.trim(), password: $('#ls').value } });
    if (!(await entrar(d))) erro.textContent = d?.message || 'E-mail ou senha incorretos.';
  }
  if (e.target.id === 'fCad') {
    const erro = $('#cErro'); erro.textContent = '';
    const senha = $('#cs').value;
    const { d } = await api('/auth/register', { method: 'POST', body: { perfil: 'cliente', name: $('#cn').value.trim(), telefone: $('#ct').value.trim(), email: $('#ce').value.trim(), data_nascimento: $('#cd').value || null, password: senha, password_confirmation: senha, terms: true } });
    if (await entrar(d)) return;
    if (d?.success) { const l = await api('/auth/login', { method: 'POST', body: { email: $('#ce').value.trim(), password: senha } }); if (await entrar(l.d)) return; }
    erro.textContent = d?.errors ? Object.values(d.errors).flat().join(' ') : (d?.message || 'Não foi possível criar a conta.');
  }
});

scr.addEventListener('keydown', (e) => { if (e.target.id === 'q' && e.key === 'Enter') { S.q = e.target.value.trim(); S.cat = ''; S.catNome = ''; buscar(); } });
scr.addEventListener('change', async (e) => {
  if (e.target.id === 'agData' && e.target.value) { S.ag.data = e.target.value; S.ag.automatico = false; carregarHorarios(); render(true); return; }
  if (e.target.id === 'niv' && e.target.value) {
    const { ok, d } = await api('/perfil', { method: 'PUT', body: { data_nascimento: e.target.value } });
    toast(ok ? 'Aniversário salvo!' : esc(d?.message || 'Não foi possível salvar.'));
    if (ok) { S.user = { ...S.user, data_nascimento: e.target.value }; render(true); }
  }
});

scr.addEventListener('click', async (e) => {
  const t = e.target.closest('[data-go],[data-open],[data-act],[data-cat],[data-tab],[data-promo],[data-add],[data-fav],[data-ntf],[data-link],[data-cancelar],[data-servico],[data-hora],[data-ics],[data-desmarcar],[data-sec]');
  if (!t) return;
  const D = t.dataset;
  if (D.go) { go(D.go); return; }
  if (D.open) { S.tab = null; go('loja', D.open); return; }
  if (D.link) { location.href = D.link; return; }
  if (D.promo) { go('promo', D.promo); return; }
  if (D.tab) { S.tab = D.tab; render(true); return; }
  if (D.sec !== undefined) { scr.querySelector('#sec' + Number(D.sec))?.scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
  if (D.cat !== undefined) { S.cat = D.cat; S.catNome = D.catnome || ''; S.q = ''; buscar(); return; }
  if (D.fav) { S.fav = S.fav.includes(D.fav) ? S.fav.filter((x) => x !== D.fav) : [...S.fav, D.fav]; salvar(); render(true); return; }
  if (D.ntf) {
    const n = S.ntf.find((x) => Number(x.id) === Number(D.ntf));
    if (n && !n.read_at) { n.read_at = new Date().toISOString(); api(`/notifications/${Number(n.id)}/read`, { method: 'POST' }); }
    const url = String(n?.payload?.url || '');
    const m = url.match(/detalhe_do_parceiro\.html\?id=(\d+)/);
    if (m) { go('loja', m[1]); return; }
    if (url.startsWith('/') && !url.startsWith('//')) { location.href = url; return; }
    render(true);
    return;
  }
  if (D.servico) { S.ag.servico = Number(D.servico); S.ag.automatico = true; carregarHorarios(); render(true); return; }
  if (D.hora) { S.ag.hora = D.hora; render(true); return; }
  if (D.ics) { baixarCalendario(D.ics); return; }
  if (D.desmarcar) {
    if (!confirm('Cancelar este horário?')) return;
    const { ok, d } = await api(`/cliente/agendamentos/${D.desmarcar}`, { method: 'DELETE' });
    toast(ok ? 'Horário cancelado.' : esc(d?.message || 'Não foi possível cancelar.'));
    const r = await api('/cliente/agendamentos'); S.agendamentos = r.d?.data || []; render(true);
    return;
  }
  if (D.cancelar) {
    if (!confirm('Cancelar este pedido?')) return;
    const { ok, d } = await api(`/cliente/pedidos/${D.cancelar}/cancelar`, { method: 'POST' });
    toast(ok ? 'Pedido cancelado.' : esc(d?.message || 'Não foi possível cancelar.'));
    const r = await api('/cliente/pedidos'); S.pedidos = r.d?.data || []; render(true);
    return;
  }
  if (D.add) {
    if (!S.recursos.pedidos) return;
    const L = S.loja[S.arg]; const x = L?.produtos.find((p) => Number(p.id) === Number(D.add));
    if (!x) return;
    if (S.cart.empresa && S.cart.empresa !== L.info.id) { if (!confirm('Seu carrinho tem itens de outra loja. Começar um novo carrinho?')) return; S.cart = { empresa: null, itens: [] }; }
    S.cart.empresa = L.info.id;
    const linha = S.cart.itens.find((c) => c.id === x.id);
    if (linha) linha.q = Math.min(50, linha.q + 1); else S.cart.itens.push({ id: x.id, n: x.nome, pr: Number(x.preco), q: 1 });
    salvar(); render(true); toast(`<b>${esc(x.nome)}</b> no carrinho`);
    return;
  }
  const L = S.loja[S.arg]?.info || {};
  const so = (v) => String(v || '').replace(/\D/g, '');
  switch (D.act) {
    case 'fb': { const { d } = await api('/auth/facebook/status'); if (d?.enabled) location.href = '/api/auth/facebook/redirect'; else toast('Entrar com Facebook estará disponível em breve.'); break; }
    case 'scan': location.href = '/validar_resgate.html?modo=vinculo-empresa'; break;
    case 'myqr': myQR(); break;
    case 'back': history.length > 1 ? history.back() : go('home'); break;
    case 'cart': cartSheet(); break;
    case 'avaliar': rateSheet(S.arg); break;
    case 'favs': toast(`Você tem ${S.fav.length} favorito(s). Toque no coração dos produtos e promoções para guardar.`); break;
    case 'sair': sair(); break;
    case 'push': ativarPush(true); break;
    case 'passos': passosSheet(); break;
    case 'agendar': agendar(); break;
    case 'perto': carregarPerto(); break;
    case 'tel': if (telefoneDe(L)) location.href = 'tel:' + so(telefoneDe(L)); else toast('Telefone não informado.'); break;
    case 'bio': t.classList.toggle('aberta'); break;
    case 'map': if (enderecoDe(L)) window.open('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(enderecoDe(L)), '_blank', 'noopener'); else toast('Endereço não informado.'); break;
    case 'share': { const url = location.origin + '/app.html#loja/' + (L.id || ''); if (navigator.share) navigator.share({ title: L.nome || 'Prime Clube', url }).catch(() => null); else { navigator.clipboard?.writeText(url); toast('Link copiado!'); } break; }
    case 'wa': if (L.whatsapp) window.open('https://wa.me/55' + so(L.whatsapp).replace(/^55/, ''), '_blank', 'noopener'); else toast('WhatsApp não informado.'); break;
    case 'fbk': if (L.facebook) window.open('https://facebook.com/' + encodeURIComponent(String(L.facebook).replace(/^@/, '')), '_blank', 'noopener'); else toast('Facebook não informado.'); break;
    case 'igm': if (L.instagram) window.open('https://instagram.com/' + encodeURIComponent(String(L.instagram).replace(/^@/, '')), '_blank', 'noopener'); else toast('Instagram não informado.'); break;
    case 'vincular': {
      const { ok, d } = await api(`/cliente/empresas/${S.arg}/vincular`, { method: 'POST' });
      if (!ok) { toast(esc(d?.message || 'Não foi possível entrar no clube agora.')); break; }
      await carregarBase(); welcome(L); render(true);
      break;
    }
    default: break;
  }
});

/* ---------- início ---------- */
(async function iniciar() {
  window.addEventListener('hashchange', rota);
  const rec = await api('/recursos');
  if (rec.ok) S.recursos = { pedidos: Boolean(rec.d?.data?.pedidos), agenda: Boolean(rec.d?.data?.agenda) };
  navigator.serviceWorker?.register('/sw-push.js').catch(() => null);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) atualizarSeAntigo(); });
  if (token()) {
    let u = null; try { u = JSON.parse(localStorage.getItem(USUARIO) || 'null'); } catch { u = null; }
    const perfil = String(u?.perfil || '').toLowerCase();
    if (DESTINO_POR_PERFIL[perfil]) { location.replace(DESTINO_POR_PERFIL[perfil]); return; }
    await carregarBase();
    ativarPush(false);
    pedirNovoAceite();
  }
  if (!location.hash) location.replace(token() ? '#home' : '#splash');
  rota();
})();

})();
