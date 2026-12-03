/* Prime Clube - app do cliente. Telas e ilustracoes reproduzem o prototipo aprovado; os dados vem da API. */
(function () {
'use strict';
const OBJ={
burger:`<path d="M6 26C6 12 54 12 54 26z" fill="#F4A340"/><circle cx="20" cy="18" r="1.2" fill="#fff8"/><circle cx="30" cy="15" r="1.2" fill="#fff8"/><circle cx="40" cy="18" r="1.2" fill="#fff8"/><path d="M4 28c4 3 8-2 12 1s8-2 12 1 8-2 12 1 8-2 14 0v3H4z" fill="#5DBB46"/><path d="M6 31h48l-10 9-6-6z" fill="#FFC928"/><rect x="5" y="33" width="50" height="9" rx="4.5" fill="#6B3A1E"/><path d="M6 44h48c0 7-6 9-10 9H16c-4 0-10-2-10-9z" fill="#E89536"/>`,
fries:`<path d="M20 22l-3-16 4 15M26 21l-1-17 3 16M32 21l1-16 2 16M38 22l3-15-1 16M23 22l-6-12 7 11M36 22l5-11-3 12" stroke="#FFD23F" stroke-width="5" stroke-linecap="round"/><path d="M14 22h32l-4 32H18z" fill="#E63A2E"/><path d="M14 22h32l-1 6H15z" fill="#B82A21"/><circle cx="30" cy="38" r="6" fill="#FFD23F"/>`,
soda:`<path d="M34 4l-4 12" stroke="#fff" stroke-width="3" stroke-linecap="round"/><path d="M16 14h28l-4 42H20z" fill="#FF6500"/><rect x="14" y="12" width="32" height="6" rx="3" fill="#fff"/><path d="M19 30h22l-1 10H20z" fill="#fff9"/>`,
dog:`<path d="M12 18c-6 0-8 14-4 18l8-6z" fill="#8A5A3B"/><path d="M48 18c6 0 8 14 4 18l-8-6z" fill="#8A5A3B"/><ellipse cx="30" cy="32" rx="18" ry="20" fill="#E8B887"/><ellipse cx="30" cy="42" rx="10" ry="8" fill="#F6DCC0"/><circle cx="23" cy="28" r="2.6" fill="#1b1630"/><circle cx="37" cy="28" r="2.6" fill="#1b1630"/><ellipse cx="30" cy="38" rx="4" ry="3" fill="#1b1630"/><path d="M30 41v4M26 46c2 2 6 2 8 0" stroke="#1b1630" stroke-width="1.6" fill="none" stroke-linecap="round"/>`,
bowl:`<path d="M8 34h44l-5 16H13z" fill="#7022E8"/><ellipse cx="30" cy="34" rx="22" ry="5" fill="#9b6bff"/><path d="M20 30c-3-3 1-7 4-4l12-6c0-4 6-4 5 0 4 0 4 6 0 5l-12 6c1 4-4 6-5 2-4 1-6-1-4-3z" fill="#fff"/>`,
veg:`<circle cx="22" cy="26" r="11" fill="#E63A2E"/><path d="M22 15c0-4 3-6 5-6" stroke="#5DBB46" stroke-width="3" fill="none" stroke-linecap="round"/><path d="M34 34l14-26c3 1 4 3 3 6L40 38z" fill="#FF8A1F"/><path d="M48 8c2-4 6-4 8-2-3 0-5 2-6 4" fill="#5DBB46"/><circle cx="40" cy="22" r="7" fill="#9BCB3C"/><path d="M8 34h44l-4 20H12z" fill="#C98A4A"/><path d="M10 40h40M12 46h36" stroke="#A86C33" stroke-width="2"/>`,
lipstick:`<rect x="12" y="30" width="14" height="24" rx="2" fill="#1b1630"/><rect x="14" y="20" width="10" height="12" fill="#C9A13B"/><path d="M14 20V10l10-5v15z" fill="#E6305A"/><rect x="32" y="22" width="18" height="32" rx="5" fill="#ffffffcc"/><rect x="36" y="14" width="10" height="9" rx="2" fill="#C9A13B"/><path d="M36 34h10" stroke="#FF6500" stroke-width="3" stroke-linecap="round"/>`,
dumbbell:`<rect x="4" y="22" width="8" height="18" rx="2" fill="#1b1630"/><rect x="12" y="18" width="8" height="26" rx="2" fill="#FF6500"/><rect x="40" y="18" width="8" height="26" rx="2" fill="#FF6500"/><rect x="48" y="22" width="8" height="18" rx="2" fill="#1b1630"/><rect x="20" y="28" width="20" height="6" rx="3" fill="#cfc6e4"/>`,
book:`<path d="M6 14c8-3 16-3 24 2v36c-8-5-16-5-24-2z" fill="#fff"/><path d="M54 14c-8-3-16-3-24 2v36c8-5 16-5 24-2z" fill="#f1eaff"/><path d="M10 22h14M10 28h14M10 34h10M36 22h14M36 28h14M36 34h10" stroke="#7022E8" stroke-width="2" stroke-linecap="round"/><path d="M42 6l4 8 8 1-6 6 2 8-8-4-8 4 2-8-6-6 8-1z" fill="#FF6500"/>`,
bbq:`<path d="M6 46L54 14" stroke="#9a90b4" stroke-width="3" stroke-linecap="round"/><rect x="12" y="34" width="12" height="12" rx="3" transform="rotate(-34 18 40)" fill="#8B3A1E"/><rect x="24" y="27" width="10" height="10" rx="2" transform="rotate(-34 29 32)" fill="#E63A2E"/><rect x="33" y="20" width="12" height="12" rx="3" transform="rotate(-34 39 26)" fill="#8B3A1E"/><path d="M14 56c2-6 6-6 4-12 6 4 6 8 4 12M34 56c2-5 6-5 4-10 5 3 5 7 3 10" fill="#FF6500"/>`,
shirt:`<path d="M20 6l-14 9 5 10 6-3v32h26V22l6 3 5-10-14-9c0 5-5 8-10 8S20 11 20 6z" fill="#fff"/><path d="M24 30h12M24 36h12" stroke="#FF6500" stroke-width="2.5" stroke-linecap="round"/><rect x="38" y="40" width="12" height="10" rx="2" fill="#FF6500" transform="rotate(12 44 45)"/>`,
sushi:`<circle cx="18" cy="34" r="12" fill="#1b1630"/><circle cx="18" cy="34" r="9" fill="#fff"/><circle cx="18" cy="34" r="4" fill="#FF8A5B"/><circle cx="42" cy="34" r="12" fill="#1b1630"/><circle cx="42" cy="34" r="9" fill="#fff"/><circle cx="42" cy="34" r="4" fill="#5DBB46"/><path d="M8 52h44" stroke="#C98A4A" stroke-width="4" stroke-linecap="round"/>`,
icecream:`<path d="M20 30l10 26 10-26z" fill="#E8B060"/><path d="M22 34l16 0M24 40h12" stroke="#c78a3a" stroke-width="1.5"/><circle cx="24" cy="24" r="9" fill="#FF9EC0"/><circle cx="36" cy="24" r="9" fill="#9BE3C5"/><circle cx="30" cy="15" r="9" fill="#FFF1C1"/>`,
beer:`<rect x="14" y="18" width="26" height="36" rx="4" fill="#FFB52E"/><path d="M40 26h6a5 5 0 0 1 0 10h-6" stroke="#fff" stroke-width="4" fill="none"/><path d="M12 18c0-8 10-8 12-4 2-5 12-5 14 0 4-2 6 2 4 6H12z" fill="#fff"/><path d="M20 28v20M27 28v20M34 28v20" stroke="#ffffff66" stroke-width="2"/>`,
scissors:`<circle cx="16" cy="44" r="7" stroke="#fff" stroke-width="4" fill="none"/><circle cx="44" cy="44" r="7" stroke="#fff" stroke-width="4" fill="none"/><path d="M20 39L44 8M40 39L16 8" stroke="#fff" stroke-width="4" stroke-linecap="round"/>`,
cake:`<rect x="10" y="30" width="40" height="22" rx="4" fill="#FF9EC0"/><path d="M10 38c5 4 8-4 13 0s8-4 14 0 8-4 13 0" stroke="#fff" stroke-width="3" fill="none"/><rect x="28" y="16" width="4" height="14" fill="#fff"/><path d="M30 8c3 4 3 6 0 8-3-2-3-4 0-8z" fill="#FFC928"/>`
};
const PAL={o:['#FF6500','#ff9a3d'],r:['#3A0E8C','#7022E8'],p:['#7022E8','#b085ff'],d:['#16101f','#3A0E8C'],m:['#FF6500','#7022E8'],l:['#EFE8FD','#d8c8fb'],c:['#FFE7D6','#ffc9a3']};
let uid=0;
function art(obj,pal='m',w=160,h=100,opt={}){const [a,b]=PAL[pal]||PAL.m;const id='g'+(uid++);const s=Math.min(w,h)*(opt.sc||.62)/60;const x=(w-60*s)/2+(opt.dx||0)*w,y=(h-60*s)/2+(opt.dy||0)*h;
 return `<svg viewBox="0 0 ${w} ${h}" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="${id}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient><pattern id="${id}p" width="8" height="8" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#fff" opacity=".18"/></pattern><radialGradient id="${id}r"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient></defs><rect width="${w}" height="${h}" fill="url(#${id})"/><rect width="${w}" height="${h}" fill="url(#${id}p)"/><circle cx="${w/2+(opt.dx||0)*w}" cy="${h/2+(opt.dy||0)*h}" r="${Math.min(w,h)*.48}" fill="url(#${id}r)"/><ellipse cx="${w/2+(opt.dx||0)*w}" cy="${y+60*s*.98}" rx="${26*s}" ry="${3.5*s}" fill="#000" opacity=".18"/><g transform="translate(${x} ${y}) scale(${s})">${OBJ[obj]||''}</g></svg>`}
/* fundo com ícones de linha, como o vídeo do Vipus */
function pattern(w=360,h=760){const ks=['burger','fries','dog','sushi','beer','scissors','icecream','cake','bbq','book'];let g='';let k=0;
 for(let yy=20;yy<h;yy+=78)for(let xx=(yy/78%2?40:4);xx<w;xx+=86){g+=`<g transform="translate(${xx} ${yy}) scale(.7)" opacity=".16">${OBJ[ks[k++%ks.length]].replace(/fill="#[0-9A-Fa-f]{3,8}"/g,'fill="none"').replace(/<path /g,'<path stroke="#fff" stroke-width="2" ').replace(/<(circle|rect|ellipse) /g,'<$1 stroke="#fff" stroke-width="2" ')}</g>`}
 return `<svg viewBox="0 0 ${w} ${h}" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="spg" x1="0" y1="0" x2=".6" y2="1"><stop offset="0" stop-color="#3A0E8C"/><stop offset=".55" stop-color="#7022E8"/><stop offset="1" stop-color="#FF6500"/></linearGradient></defs><rect width="${w}" height="${h}" fill="url(#spg)"/>${g}</svg>`}
/* logo tipográfica para lojas sem logo enviada */


/* ---------- utilidades (iguais às do protótipo) ---------- */
const $ = (s) => document.querySelector(s);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const ic = (n) => `<svg class="i"><use href="#${n}"/></svg>`;
const brl = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
const stars = (n) => `<span class="st">${'<i>★</i>'.repeat(Math.round(n || 0))}${'★'.repeat(5 - Math.round(n || 0))}</span>`;
const scr = $('#scr');
const CATEGORIA_ARTE = {
  restaurantes: ['bowl', 'o'], 'lanchonetes-e-hamburguerias': ['burger', 'o'], pizzarias: ['fries', 'm'], padarias: ['cake', 'c'], cafeterias: ['soda', 'r'],
  'docerias-e-sorveterias': ['icecream', 'p'], 'bares-e-conveniencias': ['beer', 'd'], 'mercados-e-hortifruti': ['veg', 'c'], 'acougues-e-peixarias': ['bbq', 'o'], farmacias: ['lipstick', 'l'],
  'moda-e-acessorios': ['shirt', 'c'], calcados: ['shirt', 'p'], 'eletronicos-e-celulares': ['book', 'd'], 'casa-e-decoracao': ['cake', 'l'], 'material-de-construcao': ['dumbbell', 'o'],
  'papelaria-e-livraria': ['book', 'r'], 'floriculturas-e-presentes': ['cake', 'm'], 'saloes-e-barbearias': ['scissors', 'p'], 'estetica-e-spa': ['lipstick', 'p'], 'clinicas-e-consultorios': ['book', 'l'],
  dentistas: ['lipstick', 'l'], 'academias-e-esportes': ['dumbbell', 'd'], 'pet-shops-e-veterinarios': ['dog', 'l'], oticas: ['book', 'c'], 'postos-de-combustivel': ['soda', 'd'],
  'oficinas-e-autopecas': ['dumbbell', 'r'], 'lava-jato': ['soda', 'p'], 'corretores-e-imobiliarias': ['book', 'm'], 'reparos-e-manutencao': ['scissors', 'o'], 'educacao-e-cursos': ['book', 'r'],
};
const arteDe = (slug) => CATEGORIA_ARTE[slug] || ['bowl', 'm'];
const imgOk = (u) => typeof u === 'string' && (u.startsWith('/') && !u.startsWith('//') || u.startsWith('https://'));
const imagem = (u, fallback) => (imgOk(u) ? `<img src="${esc(u)}" alt="" loading="lazy">` : fallback);
const DESTINO_POR_PERFIL = { empresa: '/painel.html', admin: '/dashboard_admin_master.html', revenda: '/revenda_painel.html' };

/* ---------- estado ---------- */
const TOKEN = 'tem_de_tudo_token';
const USUARIO = 'tem_de_tudo_user';
const S = {
  view: 'splash', arg: '', user: null, lojas: [], destaque: [], prog: {}, promos: [], ntf: [], cats: null, banners: [],
  loja: {}, q: '', cat: '', resultados: null, coords: null, tab: null,
  fav: JSON.parse(localStorage.getItem('prime_fav') || '[]'),
  cart: JSON.parse(localStorage.getItem('prime_cart') || '{"empresa":null,"itens":[]}'),
  popShown: sessionStorage.getItem('prime_pop') === '1',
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
}

/* ---------- partes de tela ---------- */
function logoDe(p) {
  const [obj] = arteDe(p.ramo || p.categoria_slug);
  return imagem(p.logo, art(obj, 'm', 100, 100, { sc: 0.7 }));
}
const hdr = () => `<div class="hdr"><img class="sym" src="/img/winvo-anel.svg" alt="Prime Clube"><div class="hi">Olá,<b>${esc((S.user?.name || 'Cliente').split(' ')[0])}</b></div><button class="kb" data-go="msgs" aria-label="Notificações">${ic('bell')}${naoLidas() ? `<span class="bd">${naoLidas()}</span>` : ''}</button><button class="kb" data-go="perfil" aria-label="Menu">${ic('dots')}</button></div>`;
function nav() {
  const t = [['home', 'home'], ['lojas', 'bag'], ['msgs', 'mail'], ['busca', 'srch'], ['perfil', '']];
  const un = naoLidas();
  const atual = S.view === 'loja' || S.view === 'promo' ? '' : S.view;
  return `<nav class="nav">${t.map(([v, i]) => `<button data-go="${v}" aria-label="${v}" ${atual === v ? 'aria-current="page"' : ''}>${i ? ic(i) : `<span class="av">${esc((S.user?.name || 'C')[0].toUpperCase())}</span>`}${v === 'msgs' && un ? `<span class="kb" style="position:absolute;inset:0;pointer-events:none"><span class="bd" style="top:2px;right:18px">${un}</span></span>` : ''}</button>`).join('')}</nav>`;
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
V.splash = () => `<div class="spl"><div class="bgp">${pattern()}</div>
 <img class="lgo" src="/img/winvo-anel.svg" alt="Prime Clube"><h1>prime clube</h1><div class="sub">Vantagens nos comércios perto de você</div>
 <button class="b fb" data-act="fb">${ic('fb')} Entrar com Facebook</button><div class="ou">ou</div>
 <button class="b wt" data-go="cad">Criar uma conta</button><div class="ou">ou</div>
 <button class="b wt" data-go="login">Já sou cadastrado</button>
 <a href="/criar_conta.html" style="margin-top:22px;color:#fff;opacity:.85;font-size:12.5px">Tem um comércio? Cadastre sua loja</a></div>`;
const ptopLogo = () => `<div class="ptop"><button class="kb" data-go="splash" aria-label="Voltar">${ic('back')}</button><img src="/img/winvo-anel.svg" alt="" style="width:34px;border-radius:9px"><span style="width:40px"></span></div>`;
V.cad = () => ptopLogo() + `<div class="body"><form class="frm" id="fCad"><h2>Cadastro rápido</h2><p>Leva menos de 1 minuto.</p>
 <label class="fl">Nome<input id="cn" required autocomplete="name"></label>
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
 <div class="body"><div class="lst">${vazio}${lojas.slice(0, 4).map((p, i) => row(p, i)).join('')}${anuncio()}${lojas.slice(4).map((p, i) => row(p, i + 4)).join('')}${outras.map((p, i) => row(p, lojas.length + i + 10, false)).join('')}</div></div>` + nav();
};

function cartaoPromo(pr, p) {
  const slug = p?.categoria_slug || pr?.empresa?.categoria_slug || p?.ramo;
  const [obj, pal] = arteDe(slug);
  const pg = pontosDe(pr.empresa_id || p?.id);
  return `<button class="pcard" data-promo="${Number(pr.id)}">${imgOk(pr.imagem_url) ? `<img class="bg" src="${esc(pr.imagem_url)}" alt="" loading="lazy">` : art(obj, pal, 340, 118, { sc: 0.8, dx: 0.3 })}${pg ? `<span class="pt">${pg.current_points}/${pg.required_points} pts</span>` : ''}<span class="ov"><b>${esc(pr.titulo)}</b><small>${esc(pr.empresa?.nome || p?.nome || '')}</small></span></button>`;
}
V.lojas = () => hdr() + `<div class="ttl">Promoções perto de você</div><div class="body">${S.promos.map((pr) => cartaoPromo(pr)).join('') || '<p class="empty">Nenhuma promoção agora. Entre no clube das lojas para receber as ofertas.</p>'}<div style="height:16px"></div></div>` + nav();

V.busca = () => {
  const l = S.resultados;
  const cats = S.cats || [];
  return `<div class="hdr"><img class="sym" src="/img/winvo-anel.svg" alt=""><div class="hi">Buscar<b>novo comércio</b></div></div>
 <label class="srch">${ic('srch')}<input id="q" placeholder="Digite o nome ou código do comércio" value="${esc(S.q)}" aria-label="Buscar comércio" enterkeyhint="search"></label>
 <div class="body">${l ? `<div style="padding:0 18px 4px;display:flex;justify-content:space-between;align-items:center"><b style="font-size:14px">${esc(S.catNome || 'Resultados')}</b><button data-cat="" style="color:var(--o);font-size:13px;font-weight:600">Limpar</button></div><div class="lst">${l.map((p, i) => row(p, i + 10, S.lojas.some((x) => Number(x.id) === Number(p.id)))).join('') || '<p class="empty">Nenhum comércio encontrado.</p>'}</div>`
    : `<div class="cats">${cats.map((c) => `<button class="cat" data-cat="${esc(c.slug)}" data-catnome="${esc(c.name)}"><span class="im"><img src="/img/categorias/${esc(c.slug)}.svg" alt="" loading="lazy"></span>${esc(c.name)}</button>`).join('') || '<p class="carregando">Carregando categorias…</p>'}</div>`}</div>` + nav();
};

V.loja = () => {
  const L = S.loja[S.arg];
  if (!L) return `<div class="body"><p class="carregando">Carregando loja…</p></div>` + nav();
  const p = L.info;
  const [obj, pal] = arteDe(p.ramo || p.categoria_slug);
  const grupos = {};
  L.produtos.filter((x) => x.tipo !== 'servico').forEach((x) => { (grupos[x.categoria || 'Cardápio'] = grupos[x.categoria || 'Cardápio'] || []).push(x); });
  const servicos = L.produtos.filter((x) => x.tipo === 'servico');
  const tabs = ['Promoções', ...Object.keys(grupos), ...(servicos.length ? ['Agendar'] : []), 'Avaliações'];
  const t = S.tab && tabs.includes(S.tab) ? S.tab : 'Promoções';
  const cn = S.cart.empresa === p.id ? S.cart.itens.reduce((a, c) => a + c.q, 0) : 0;
  const vinculada = S.lojas.some((x) => Number(x.id) === Number(p.id));
  const pg = pontosDe(p.id);
  const card = L.info.cartao_fidelidade;
  let inner = '';
  if (t === 'Promoções') {
    inner = L.promos.map((pr) => cartaoPromo({ ...pr, empresa: { nome: p.nome, categoria_slug: p.ramo } }, p)).join('')
      + (card ? `<div class="card" style="margin-bottom:6px"><h4>${esc(card.regra_ganho || 'Ganhe 1 ponto a cada visita')}</h4><small>${vinculada ? `${pg ? `${pg.current_points}/${pg.required_points} pontos · ` : ''}Prêmio: ${esc(card.recompensa_descricao)}` : `Leia o QR Code no balcão da ${esc(p.nome)} ou entre no clube agora.`}</small><div class="mini"><i style="width:${pg ? Math.min(100, pg.percentage || 0) : 0}%"></i></div>${vinculada ? '' : `<button class="btn" data-act="vincular" style="margin-top:12px">Entrar no clube</button>`}</div>` : '')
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
  <div style="display:flex;justify-content:space-between"><b style="font-size:13px">Avaliações dos usuários</b><small style="color:#a69fb9">Mais recentes ▾</small></div>
  ${r.items.filter((x) => x !== mine).map((x, i) => `<div class="ritem"><span class="a" style="background:${['#FF6500', '#7022E8', '#3A0E8C', '#E8590C'][i % 4]}">${esc((x.cliente?.nome || 'C')[0])}</span><div><b style="font-size:13px">${esc(x.cliente?.nome || 'Cliente')}</b> ${stars(x.estrelas)}<small>${esc(x.comentario || '')}</small></div></div>`).join('') || '<p class="empty" style="padding:20px">Ainda sem avaliações.</p>'}</div>`;
  } else if (t === 'Agendar') {
    inner = servicos.map((s) => `<div class="prod"><span class="ph">${art(obj, 'c', 64, 64, { sc: 0.78 })}</span><span class="tx"><b>${esc(s.nome)}</b><small>${esc(s.duracao_min ? s.duracao_min + ' min' : '')}</small><span class="pr">${brl(s.preco)}</span></span></div>`).join('')
      + `<div style="padding:12px 16px"><a class="btn" style="display:grid;place-items:center;text-decoration:none" href="/detalhe_do_parceiro.html?id=${Number(p.id)}&agendar=1">Escolher dia e horário</a></div>`;
  } else {
    inner = grupos[t].map((x) => { const k = 'p' + x.id; return `<div class="prod"><button class="ph" data-add="${Number(x.id)}" aria-label="Adicionar ${esc(x.nome)}">${imagem(x.imagem, art(obj, x.id % 2 ? 'c' : pal, 64, 64, { sc: 0.78 }))}</button><button class="tx" data-add="${Number(x.id)}" style="text-align:left"><b>${esc(x.nome)}</b><small>${esc(x.descricao || '')}</small><span class="pr">${brl(x.preco)}</span></button><button class="hrt ${S.fav.includes(k) ? 'on' : ''}" data-fav="${k}" aria-label="Favoritar">${ic('heart')}</button></div>`; }).join('')
      + `<p style="font-size:12px;color:#a69fb9;padding:10px 16px">Toque no produto para adicionar ao carrinho.</p>`;
  }
  const capas = [p.banner, ...L.promos.map((x) => x.imagem_url)].filter(imgOk).slice(0, 3);
  const slides = capas.length ? capas.map((u) => `<img src="${esc(u)}" alt="">`) : [art(obj, pal, 360, 230, { sc: 0.5, dy: -0.08 })];
  return `<div class="ltop"><div style="display:flex;gap:8px"><button class="kb" data-act="back" aria-label="Voltar">${ic('back')}</button><button class="kb o" data-act="cart" aria-label="Carrinho">${ic('cart')}${cn ? `<span class="bd">${cn}</span>` : ''}</button></div><span class="rt">${ic('star')}${Number(p.avaliacao_media || 0).toFixed(1)}</span></div>
 <div class="body"><div class="cov"><div class="sl" id="sl">${slides.join('')}</div><div class="logo">${logoDe(p)}</div><div class="dots" id="dots">${slides.map((_, i) => `<i class="${i ? '' : 'on'}"></i>`).join('')}</div></div>
 <div class="lnm"><h2>${esc(p.nome)}</h2><small>${esc(p.categoria || '')}${p.endereco ? ' · ' + esc(p.endereco) : ''}</small></div>
 <div class="tabs" role="tablist">${tabs.map((x) => `<button role="tab" data-tab="${esc(x)}" aria-selected="${x === t}">${esc(x)}</button>`).join('')}</div>${inner}<div style="height:12px"></div></div>
 <div class="icr"><div><button data-act="tel" aria-label="Telefone">${ic('phone')}</button><button data-act="map" aria-label="Endereço">${ic('pin')}</button><button data-act="share" aria-label="Compartilhar">${ic('share')}</button></div><div><button class="wa" data-act="wa" aria-label="WhatsApp">${ic('wa')}</button><button class="fb" data-act="fbk" aria-label="Facebook">${ic('fb')}</button><button class="ig" data-act="igm" aria-label="Instagram">${ic('ig')}</button></div></div>` + nav();
};

V.promo = () => {
  const pr = S.promos.find((x) => Number(x.id) === Number(S.arg)) || Object.values(S.loja).flatMap((l) => l.promos).find((x) => Number(x.id) === Number(S.arg));
  if (!pr) return `<div class="body"><p class="carregando">Promoção não encontrada.</p></div>` + nav();
  const empresaId = pr.empresa_id;
  const p = lojaPorId(empresaId) || pr.empresa || {};
  const [obj] = arteDe(p.ramo || pr.empresa?.categoria_slug);
  const pg = pontosDe(empresaId);
  const k = 'r' + pr.id;
  const pc = pg ? Math.min(100, pg.percentage || 0) : 0;
  const grande = pr.destaque || pr.texto_curto || (Number(pr.desconto) ? `${Number(pr.desconto)}% OFF` : pr.titulo);
  return `<div class="ptop"><button class="kb" data-act="back" aria-label="Voltar">${ic('back')}</button><button class="hrt ${S.fav.includes(k) ? 'on' : ''}" data-fav="${k}" aria-label="Favoritar">${ic('heart')}</button><button class="kb o" data-act="share" aria-label="Compartilhar">${ic('share')}</button></div>
 <div class="body"><div class="pimg">${imgOk(pr.imagem_url) ? `<img src="${esc(pr.imagem_url)}" alt="">` : art(obj, 'd', 360, 342, { sc: 0.55, dy: -0.16 })}<div class="tt">${esc(grande)}</div></div>
 <div class="pinfo"><h3>${esc(pr.titulo)}</h3><p>${esc(pr.descricao || '')}</p><p style="font-size:12px;color:#a69fb9">${esc(p.nome || '')} · válido até ${esc(pr.validade ? pr.validade.split('-').reverse().join('/') : 'enquanto durar')}</p></div>
 ${pg ? `<div class="prog ${pc < 30 ? 'lowf' : ''}"><span class="fill" style="width:${pc}%"></span><span class="lb"><b>${pg.current_points}</b>/${pg.required_points} Pontos acumulados</span></div>` : ''}
 <div style="padding:0 18px 18px">${pg?.reward_available ? '<button class="btn" data-act="myqr">Resgatar prêmio</button>' : '<button class="btn" data-act="myqr">Usar no balcão</button>'}<p style="font-size:12px;color:#a69fb9;text-align:center;margin-top:8px">Mostre seu QR Code no caixa para validar.</p></div></div>` + nav();
};

V.msgs = () => `<div class="hdr"><img class="sym" src="/img/winvo-anel.svg" alt=""><div class="hi">Suas<b>Notificações</b></div></div><div class="body">${S.ntf.map((n) => {
  const img = n.payload?.imagem;
  return `<button class="msg ${n.read_at ? '' : 'un'}" data-ntf="${Number(n.id)}"><span class="th">${imgOk(img) ? `<img src="${esc(img)}" alt="" style="width:100%;height:100%;object-fit:cover">` : art('cake', 'm', 54, 54, { sc: 0.75 })}</span><span><b>${esc(n.title)}</b><small>${esc(n.message || '')}</small></span></button>`;
}).join('') || '<p class="empty">Sem notificações por enquanto.</p>'}</div>` + nav();

V.perfil = () => {
  const u = S.user || {};
  const niver = u.data_nascimento ? String(u.data_nascimento).slice(0, 10) : '';
  return `<div class="pfh"><span class="a">${esc((u.name || 'C')[0].toUpperCase())}</span><div><h3 style="font-size:20px">${esc(u.name || '')}</h3><small>${esc(u.email || '')}</small></div></div>
 <div class="body"><div class="card o"><h4>${ic('gift')} Bônus de aniversário</h4><small>${niver ? `Seu aniversário: ${niver.split('-').reverse().slice(0, 2).join('/')}. No mês, os parceiros liberam presentes.` : 'Informe sua data de nascimento para ganhar presentes no seu mês.'}</small></div>
 <div class="card"><h4>Meus pontos</h4>${S.lojas.map((p) => `<div style="display:flex;justify-content:space-between;font-size:13px;margin-top:8px"><span>${esc(p.nome)}</span><b>${pontosDe(p.id)?.current_points ?? p.meus_pontos ?? 0} pts</b></div>`).join('') || '<small>Entre no clube de uma loja para começar.</small>'}</div>
 <button class="mi" data-act="myqr">${ic('qr')}Meu QR Code</button><button class="mi" data-go="msgs">${ic('bell')}Notificações</button><button class="mi" data-go="pedidos">${ic('cart')}Meus pedidos</button><button class="mi" data-go="hist">${ic('chart')}Histórico de pontos</button><button class="mi" data-act="favs">${ic('heart')}Favoritos (${S.fav.length})</button>
 <label class="mi" style="cursor:default">${ic('cake')}<span style="flex:1">Aniversário</span><input type="date" id="niv" value="${esc(niver)}" ${niver ? 'disabled' : ''} style="font:14px Poppins;border:1px solid #ebe6f4;border-radius:8px;padding:4px"></label>
 <a class="mi" href="/privacidade.html" style="text-decoration:none;color:inherit">${ic('user')}Privacidade e termos</a>
 <button class="mi" data-act="sair">${ic('out')}Sair</button></div>` + nav();
};

V.pedidos = () => `<div class="ptop"><button class="kb" data-go="perfil" aria-label="Voltar">${ic('back')}</button><b style="font:600 16px Fredoka">Meus pedidos</b><span style="width:40px"></span></div><div class="body">${(S.pedidos || []).map((p) => `<div class="msg"><span class="th" style="display:grid;place-items:center;background:var(--lav);color:var(--r)">${ic('cart')}</span><span style="flex:1"><b>${esc(p.empresa?.nome || 'Loja')} · ${brl(p.total_centavos / 100)}</b><small>${esc({ recebido: 'Recebido', preparando: 'Em preparo', pronto: 'Pronto para retirar', entregue: 'Entregue', cancelado: 'Cancelado' }[p.status] || p.status)} · ${esc((p.itens || []).map((i) => `${i.quantidade}× ${i.nome}`).join(', '))}</small></span>${p.status === 'recebido' ? `<button class="chip o" data-cancelar="${Number(p.id)}">Cancelar</button>` : ''}</div>`).join('') || (S.pedidos ? '<p class="empty">Você ainda não fez pedidos.</p>' : '<p class="carregando">Carregando…</p>')}</div>` + nav();

V.hist = () => `<div class="ptop"><button class="kb" data-go="perfil" aria-label="Voltar">${ic('back')}</button><b style="font:600 16px Fredoka">Histórico de pontos</b><span style="width:40px"></span></div><div class="body">${(S.hist || []).map((h) => `<div class="msg"><span class="th" style="display:grid;place-items:center;background:var(--lav);color:var(--r)">${ic('star')}</span><span style="flex:1"><b>${esc(h.empresa?.nome || h.empresa_nome || 'Loja')}</b><small>${esc(h.descricao || '')}</small></span><b style="color:${Number(h.pontos) < 0 ? '#c92a2a' : 'var(--o)'}">${Number(h.pontos) > 0 ? '+' : ''}${Number(h.pontos || 0)}</b></div>`).join('') || (S.hist ? '<p class="empty">Ainda sem movimentação.</p>' : '<p class="carregando">Carregando…</p>')}</div>` + nav();

/* ---------- popups ---------- */
function ntfPop(n) {
  const img = n.payload?.imagem;
  const d = layer('pop', `<div role="dialog" aria-modal="true"><div class="ban">${imgOk(img) ? `<img src="${esc(img)}" alt="">` : art('cake', 'm', 340, 150, { sc: 0.85, dx: 0.3 })}<div class="bt"><small>NOVIDADE</small><b>${esc((n.title || '').split(' ').slice(0, 3).join(' '))}</b></div></div>
 <div class="nh"><h4>Notificações</h4>${ic('bell')}</div>
 <div class="pb"><h3>${esc(n.title)}</h3><p>${esc(n.message || '')}</p></div>
 <div class="pf"><label class="ck"><input type="checkbox" id="nx"> Não exibir novamente</label><button class="ok">OK</button></div></div>`);
  d.querySelector('.ok').onclick = () => { if (d.querySelector('#nx').checked) api('/notifications/read', { method: 'POST' }).then(() => { S.ntf.forEach((x) => { x.read_at = x.read_at || new Date().toISOString(); }); render(true); }); d.remove(); };
}
function welcome(p) {
  const d = layer('pop', `<div role="dialog" aria-modal="true"><div class="wl"><div>${logoDe(p)}</div></div>
 <div class="pb" style="padding-top:16px"><h3>Bem-vindo ao programa de fidelidade ${esc(p.nome)}</h3><p>Pronto! A cada visita você ganha pontos. Mostre seu QR Code no caixa.</p></div>
 <div class="pf"><span></span><button class="ok">OK</button></div></div>`);
  d.querySelector('.ok').onclick = () => d.remove();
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
  const d = layer('sheet', `<div><h3>Meu QR Code</h3><p>Mostre no caixa para o lojista registrar sua visita.</p><div class="qrw"><div id="qrc" style="width:180px;height:180px;display:grid;place-items:center;color:#a69fb9">Gerando…</div><b id="qcod" style="margin-top:10px;font:600 18px Fredoka;color:#3A0E8C"></b></div><button class="btn w" id="qx">Fechar</button></div>`);
  d.querySelector('#qx').onclick = () => d.remove();
  const { ok, d: r } = await api('/cliente/meu-qrcode');
  if (!ok) { d.querySelector('#qrc').textContent = 'QR indisponível agora.'; return; }
  const svg = r.data?.qrcode_svg || '';
  d.querySelector('#qrc').innerHTML = svg.startsWith('<svg') || svg.startsWith('<?xml') ? svg : (svg ? `<img src="${esc(svg)}" alt="QR Code">` : '');
  d.querySelector('#qcod').textContent = r.data?.codigo || '';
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
  if (keep && scr.querySelector('.body')) scr.querySelector('.body').scrollTop = pos;
  const sl = $('#sl');
  if (sl) sl.addEventListener('scroll', () => { const i = Math.round(sl.scrollLeft / sl.clientWidth); document.querySelectorAll('#dots i').forEach((d, k) => d.classList.toggle('on', k === i)); });
  if (S.view === 'home' && !S.popShown) {
    const n = S.ntf.find((x) => !x.read_at);
    if (n) { S.popShown = true; sessionStorage.setItem('prime_pop', '1'); setTimeout(() => { if (S.view === 'home') ntfPop(n); }, 500); }
  }
}
function go(v, arg = '') { const h = '#' + v + (arg !== '' ? '/' + arg : ''); if (location.hash === h) rota(); else location.hash = h; }
async function rota() {
  const [v, arg = ''] = location.hash.replace(/^#/, '').split('/');
  const publicas = ['splash', 'cad', 'login'];
  if (!token() && !publicas.includes(v)) { S.view = 'splash'; render(); return; }
  if (token() && publicas.includes(v)) { location.replace('#home'); return; }
  S.view = V[v] ? v : (token() ? 'home' : 'splash');
  S.arg = arg;
  closeLayers();
  render();
  scr.querySelector('.body')?.scrollTo(0, 0);
  if (S.view === 'loja') abrirLoja(arg);
  if (S.view === 'busca' && !S.cats) api('/categorias').then(({ d }) => { S.cats = d?.data || []; if (S.view === 'busca') render(true); });
  if (S.view === 'pedidos') api('/cliente/pedidos').then(({ d }) => { S.pedidos = d?.data || []; if (S.view === 'pedidos') render(true); });
  if (S.view === 'hist') api('/pontos/historico').then(({ d }) => { S.hist = d?.data?.data || d?.data || []; if (S.view === 'hist') render(true); });
}
async function abrirLoja(id) {
  if (!id) return;
  if (!S.loja[id]) {
    const [info, promos, produtos, aval] = await Promise.all([api(`/empresas/${id}`), api(`/empresas/${id}/promocoes`), api(`/empresas/${id}/produtos`), api(`/empresas/${id}/avaliacoes`)]);
    if (!info.ok) { toast('Loja indisponível.'); go('home'); return; }
    S.loja[id] = { info: info.d.data, promos: (promos.d?.data || []).filter((p) => p.viewer_status !== 'redeemed'), produtos: produtos.d?.data || [], aval: aval.d?.data || { summary: {}, items: [] } };
  }
  if (S.view === 'loja' && String(S.arg) === String(id)) render(true);
}

async function buscar() {
  if (!S.q && !S.cat) { S.resultados = null; render(true); return; }
  if (!S.coords) {
    const padrao = { lat: -23.5505, lng: -46.6333 };
    S.coords = await new Promise((ok) => {
      const prazo = setTimeout(() => ok(padrao), 5000);
      if (!navigator.geolocation) { clearTimeout(prazo); ok(padrao); return; }
      navigator.geolocation.getCurrentPosition((p) => { clearTimeout(prazo); ok({ lat: p.coords.latitude, lng: p.coords.longitude }); }, () => { clearTimeout(prazo); ok(padrao); }, { timeout: 4000, maximumAge: 600000 });
    });
  }
  const qs = new URLSearchParams({ lat: S.coords.lat, lng: S.coords.lng, raio: 50, ...(S.q ? { q: S.q } : {}), ...(S.cat ? { categoria: S.cat } : {}) });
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
  if (e.target.id === 'niv' && e.target.value) {
    const { ok, d } = await api('/perfil', { method: 'PUT', body: { data_nascimento: e.target.value } });
    toast(ok ? 'Aniversário salvo!' : esc(d?.message || 'Não foi possível salvar.'));
    if (ok) { S.user = { ...S.user, data_nascimento: e.target.value }; render(true); }
  }
});

scr.addEventListener('click', async (e) => {
  const t = e.target.closest('[data-go],[data-open],[data-act],[data-cat],[data-tab],[data-promo],[data-add],[data-fav],[data-ntf],[data-link],[data-cancelar]');
  if (!t) return;
  const D = t.dataset;
  if (D.go) { go(D.go); return; }
  if (D.open) { S.tab = null; go('loja', D.open); return; }
  if (D.link) { location.href = D.link; return; }
  if (D.promo) { go('promo', D.promo); return; }
  if (D.tab) { S.tab = D.tab; render(true); return; }
  if (D.cat !== undefined) { S.cat = D.cat; S.catNome = D.catnome || ''; S.q = ''; buscar(); return; }
  if (D.fav) { S.fav = S.fav.includes(D.fav) ? S.fav.filter((x) => x !== D.fav) : [...S.fav, D.fav]; salvar(); render(true); return; }
  if (D.ntf) {
    const n = S.ntf.find((x) => Number(x.id) === Number(D.ntf));
    const url = String(n?.payload?.url || '');
    const m = url.match(/detalhe_do_parceiro\.html\?id=(\d+)/);
    if (m) { go('loja', m[1]); return; }
    if (url.startsWith('/') && !url.startsWith('//')) location.href = url;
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
    case 'tel': if (L.telefone) location.href = 'tel:' + so(L.telefone); else toast('Telefone não informado.'); break;
    case 'map': if (L.endereco) window.open('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(L.endereco), '_blank', 'noopener'); break;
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
  if (token()) {
    let u = null; try { u = JSON.parse(localStorage.getItem(USUARIO) || 'null'); } catch { u = null; }
    const perfil = String(u?.perfil || '').toLowerCase();
    if (DESTINO_POR_PERFIL[perfil]) { location.replace(DESTINO_POR_PERFIL[perfil]); return; }
    await carregarBase();
  }
  if (!location.hash) location.replace(token() ? '#home' : '#splash');
  rota();
})();

})();
