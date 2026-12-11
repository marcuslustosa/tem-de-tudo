/* Prime Clube - painel do lojista. Layout reproduz o prototipo aprovado; os dados vem da API da loja. */
(function () {
  'use strict';

  const $ = (s) => document.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const ic = (n) => `<svg class="i"><use href="#${n}"/></svg>`;
  const brl = (v) => 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',');
  const imgOk = (u) => typeof u === 'string' && ((u.startsWith('/') && !u.startsWith('//')) || u.startsWith('https://') || u.startsWith('data:image/'));
  const pn = $('#pn');
  const TOKEN = 'tem_de_tudo_token';
  const token = () => localStorage.getItem(TOKEN) || '';
  const STATUS_PEDIDO = { recebido: 'Recebido', preparando: 'Em preparo', pronto: 'Pronto', entregue: 'Entregue', cancelado: 'Cancelado' };
  const ACAO_PEDIDO = { preparando: 'Começar preparo', pronto: 'Marcar pronto', entregue: 'Entregue', cancelado: 'Cancelar' };
  const S = { view: (location.hash || '#dash').slice(1), empresa: null, cache: {}, recursos: { pedidos: false, agenda: false } };

  const hojeLocal = () => new Date().toLocaleDateString('en-CA', { timeZone: 'America/Sao_Paulo' });
  const semEndereco = (v) => (/^n[aã]o informado$/i.test(v || '') ? '' : v);

  async function api(caminho, opcoes = {}) {
    const formulario = opcoes.body instanceof FormData;
    const corpo = opcoes.body && !formulario && typeof opcoes.body !== 'string' ? JSON.stringify(opcoes.body) : opcoes.body;
    const r = await fetch('/api' + caminho, {
      method: opcoes.method || 'GET',
      body: corpo,
      headers: { Accept: 'application/json', ...(corpo && !formulario ? { 'Content-Type': 'application/json' } : {}), Authorization: 'Bearer ' + token() },
    }).catch(() => null);
    if (!r) return { ok: false, status: 0, d: {} };
    let d = {};
    try { d = await r.json(); } catch { d = {}; }
    if (r.status === 401) { location.replace('/app.html#login'); }
    return { ok: r.ok && d.success !== false, status: r.status, d };
  }
  const erroDe = (d, padrao) => (d?.errors ? Object.values(d.errors).flat().join(' ') : (d?.message || padrao));
  function ptoast(t) { const d = document.createElement('div'); d.className = 'toast'; d.textContent = t; document.body.appendChild(d); setTimeout(() => d.remove(), 3000); }

  const ITENS = [
    ['dash', 'chart', 'Painel'], ['ler', 'qr', 'Ler QR do cliente'], ['cli', 'users', 'Clientes'], ['qr', 'qr', 'QR do balcão'],
    ['camp', 'send', 'Campanhas'], ['fid', 'card', 'Cartão fidelidade'], ['adesao', 'gift', 'Bônus de adesão'], ['aniv', 'cake', 'Aniversariantes'],
    ['menu', 'menu', 'Cardápio'], ['ped', 'cart', 'Pedidos'], ['agenda', 'bell', 'Agenda e serviços'], ['aval', 'star', 'Avaliações'], ['loja', 'store', 'Minha loja'],
  ];
  const GRUPOS = { ler: 'Atendimento', cli: 'Atendimento', qr: 'Atendimento', camp: 'Funcionalidades', fid: 'Funcionalidades', adesao: 'Funcionalidades', aniv: 'Funcionalidades', menu: 'Funcionalidades', ped: 'Funcionalidades', agenda: 'Funcionalidades', aval: 'Funcionalidades', loja: 'Funcionalidades' };
  const comTitulos = (lista, fazer, titulo) => { let ult = ''; return lista.map((x) => { const g = GRUPOS[x[0]] || ''; const cab = g && g !== ult ? titulo(g) : ''; ult = g || ult; return cab + fazer(x); }).join(''); };
  const catalogo = () => S.empresa?.vitrine?.catalogo || 'Cardápio';
  const soServico = () => S.empresa?.vitrine?.tipo === 'servico';
  // Loja só de serviço não vê Pedidos até cadastrar algum produto.
  const semPedidos = () => soServico() && !S.empresa?.tem_produtos;
  function itens() {
    const lista = ITENS.filter(([k]) => !((k === 'ped' && (semPedidos() || !S.recursos.pedidos)) || (k === 'agenda' && !S.recursos.agenda))).map(([k, i, l]) => [k, i, k === 'menu' ? catalogo() : l]);
    const agenda = lista.find(([k]) => k === 'agenda');
    if (!soServico() || !agenda) return lista;
    const resto = lista.filter((x) => x !== agenda);
    resto.splice(resto.findIndex(([k]) => k === 'menu'), 0, agenda);
    return resto;
  }

  const carregar = async (chave, caminho) => {
    if (!S.cache[chave]) { const { d } = await api(caminho); S.cache[chave] = d?.data ?? null; }
    return S.cache[chave];
  };
  // O servidor entrega no máximo 50 clientes por página; junta todas.
  async function todosOsClientes() {
    if (S.cache.cli) return S.cache.cli;
    const primeira = (await api('/empresa/clientes?per_page=50&page=1')).d?.data || {};
    const paginas = Array.from({ length: Math.max(0, Number(primeira.last_page || 1) - 1) }, (_, i) => i + 2);
    const resto = await Promise.all(paginas.map((n) => api(`/empresa/clientes?per_page=50&page=${n}`)));
    S.cache.cli = { ...primeira, data: [...(primeira.data || []), ...resto.flatMap((r) => r.d?.data?.data || [])] };
    return S.cache.cli;
  }
  const limpar = (...chaves) => chaves.forEach((c) => delete S.cache[c]);
  const DIAS_SEMANA = [[1, 'Segunda'], [2, 'Terça'], [3, 'Quarta'], [4, 'Quinta'], [5, 'Sexta'], [6, 'Sábado'], [0, 'Domingo']];
  function formHorarios(lista) {
    const linhas = DIAS_SEMANA.map(([dia, nome]) => {
      const f = (lista || []).filter((h) => Number(h.dia_semana) === dia);
      const v = (i, k) => esc(f[i]?.[k] || '');
      return `<div class="hrow" data-dia="${dia}" data-nome="${nome}"><label class="ck"><input type="checkbox" ${f.length ? 'checked' : ''}> ${nome}</label><input type="time" value="${v(0, 'abre')}" aria-label="${nome}: abre"><input type="time" value="${v(0, 'fecha')}" aria-label="${nome}: fecha"><input type="time" value="${v(1, 'abre')}" aria-label="${nome}: abre de novo"><input type="time" value="${v(1, 'fecha')}" aria-label="${nome}: fecha de novo"></div>`;
    }).join('');
    return `<form id="fH" class="box"><h3>Horário de funcionamento</h3><p class="lead">Aparece na página da loja no app, com o aviso de aberto ou fechado. Se fecha no meio do dia, use o segundo horário (ex.: 11:00 às 15:00 e 18:00 às 23:00).</p><div class="hgrid"><span></span><small>Abre</small><small>Fecha</small><small>Abre de novo</small><small>Fecha</small>${linhas}</div><button class="btn" style="max-width:240px;margin-top:12px">Salvar horários</button></form>`;
  }

  const sem = (s) => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const POR_PAGINA = 20;
  function aplicarBuscaCli() {
    const termo = sem($('#bCli')?.value).trim();
    const limite = S.cliLimite || POR_PAGINA;
    let achados = 0;
    document.querySelectorAll('tr[data-busca]').forEach((tr) => {
      const bate = !termo || tr.dataset.busca.includes(termo);
      if (bate) achados += 1;
      tr.style.display = bate && achados <= limite ? '' : 'none';
    });
    const mais = $('#maisCli');
    if (mais) { mais.style.display = achados > limite ? '' : 'none'; mais.textContent = `Mostrar mais (${achados - limite})`; }
    const vazio = $('#vazioCli');
    if (vazio) vazio.style.display = achados ? 'none' : '';
  }
  const dataBr = (iso) => (iso ? String(iso).slice(0, 10).split('-').reverse().join('/') : '—');
  const diaMes = (iso) => (iso ? String(iso).slice(5, 10).split('-').reverse().join('/') : '—');
  function relativo(iso) {
    if (!iso) return '—';
    const dias = Math.floor((Date.now() - new Date(iso).getTime()) / 86400000);
    if (dias <= 0) return 'hoje';
    if (dias === 1) return 'ontem';
    if (dias < 7) return `${dias} dias`;
    if (dias < 14) return '1 semana';
    return `${Math.floor(dias / 7)} semanas`;
  }

  // Foto retangular (2:1) com prévia; usada nos bônus de adesão e de aniversário.
  const campoFoto = (id, url) => `<label class="fl">Foto (retangular, opcional)<input id="${id}" type="file" data-recorte="2:1200" accept="image/jpeg,image/png,image/webp"></label>${imgOk(url) ? `<div class="fotoatual"><img src="${esc(url)}" alt=""><label><input type="checkbox" id="${id}x"> Tirar a foto</label></div>` : ''}`;
  function formularioComFoto(campos, idFoto, editando) {
    const fd = new FormData();
    Object.entries(campos).forEach(([k, v]) => fd.append(k, v == null ? '' : v));
    const foto = $('#' + idFoto)?.files[0];
    if (foto) fd.append('imagem', foto); else if ($('#' + idFoto + 'x')?.checked) fd.append('remover_imagem', '1');
    if (editando) fd.append('_method', 'PUT');
    return fd;
  }
  function secoesDoCardapio(produtos, ordem = []) {
    const grupos = new Map((ordem || []).map((nome) => [nome, []]));
    produtos.forEach((x) => { const nome = x.categoria || catalogo(); if (!grupos.has(nome)) grupos.set(nome, []); grupos.get(nome).push(x); });
    return [...grupos];
  }

  async function darPonto(cartaoId, clienteId, nome) {
    const base = `/empresa/cartao-fidelidade/${cartaoId}/clientes/${clienteId}`;
    const { ok, d } = await api(`${base}/adicionar-ponto`, { method: 'POST' });
    if (!ok) { ptoast(erroDe(d, 'Não foi possível registrar.')); return false; }
    limpar('vis', 'cli');
    const foto = d.data?.cartao_fidelidade;
    const p = (foto?.cartoes?.find((c) => Number(c.card?.id) === Number(cartaoId)) || foto)?.progress;
    if (p?.reward_available && confirm(`${nome} completou o cartão. Entregar o prêmio agora?`)) {
      const premio = await api(`${base}/resgatar`, { method: 'POST' });
      ptoast(premio.ok ? 'Prêmio entregue.' : erroDe(premio.d, 'Não foi possível entregar o prêmio.'));
      return true;
    }
    ptoast(p ? `Ponto registrado: ${nome} tem ${p.current_points}/${p.required_points}.` : `Ponto registrado para ${nome}.`);
    return true;
  }

  const SECOES = {
    async dash() {
      const [vis, cli, aval, ped] = await Promise.all([carregar('vis', '/empresa/visitas'), todosOsClientes(), carregar('aval', '/empresa/avaliacoes'), S.recursos.pedidos ? carregar('ped', '/empresa/pedidos?filtro=abertos') : null]);
      const dias = vis?.dias || [];
      const nomes = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
      const mx = Math.max(1, ...dias.map((d) => d.visitas));
      const clientes = cli?.data || [];
      const resgatados = clientes.reduce((a, c) => a + Number(c.total_recompensas_resgatadas || 0) + Number(c.total_promocoes_resgatadas || 0), 0);
      const avg = Number(aval?.summary?.average || 0).toFixed(1);
      const itens = aval?.items || [];
      const abertos = (ped || []).length;
      return `<h2>Olá, ${esc(S.empresa.nome)}</h2><p class="lead">Resumo da semana do seu programa de fidelidade.</p>
  <div class="kp"><div><small>Visitas na semana</small><b>${vis?.visitas_semana ?? 0}</b></div><div><small>Clientes no clube</small><b>${cli?.total ?? clientes.length}</b></div><div><small>Prêmios resgatados</small><b>${resgatados}</b></div><div><small>Nota média</small><b>${avg} ★</b></div></div>
  <div class="g2"><div class="box"><h3>Visitas por dia</h3><div class="vb">${dias.map((d) => `<div><small>${d.visitas}</small><i style="height:${(d.visitas / mx) * 110}px"></i>${nomes[new Date(d.data + 'T12:00:00').getDay()]}</div>`).join('')}</div></div>
  <div class="box"><h3>Últimas avaliações</h3>${itens.slice(0, 4).map((x) => `<div style="padding:6px 0;border-bottom:1px solid light-dark(#f4f1f9,#251f2e);font-size:13.5px"><b>${esc(x.cliente?.nome || 'Cliente')}</b> <span style="color:var(--o)">${'★'.repeat(x.estrelas || 0)}</span><br><span style="color:var(--mut)">${esc(x.comentario || '')}</span></div>`).join('') || '<p class="vazio">Nenhuma avaliação ainda.</p>'}</div></div>
  ${!S.recursos.pedidos && !S.recursos.agenda ? '' : semPedidos() ? `<a class="box" href="#agenda" style="display:block;background:var(--g);color:#fff;border:0;text-decoration:none"><h3>Agenda e serviços</h3><p style="margin:0;font-size:14px;opacity:.9">Cadastre seus serviços e veja os próximos agendamentos.</p></a>` : `<a class="box" href="#ped" style="display:block;background:var(--g);color:#fff;border:0;text-decoration:none"><h3>${abertos ? `${abertos} pedido(s) em andamento` : `Pedidos pelo app`}</h3><p style="margin:0;font-size:14px;opacity:.9">${abertos ? 'Toque para preparar e avisar o cliente quando estiver pronto.' : 'Quando um cliente pedir pelo app, o pedido aparece aqui.'}</p></a>`}`;
    },

    async camp() {
      const promos = (await carregar('promos', '/empresa/promocoes')) || [];
      return `<h2>Nova campanha</h2><p class="lead">Dispare uma promoção com foto para todos os seus clientes em segundos.</p>
  <div class="g2"><form id="fC" class="box"><label class="fl">Título<input id="c1" required maxlength="40" placeholder="Somente hoje: 10% de desconto!"></label>
  <div class="g2" style="gap:10px"><label class="fl">Texto pequeno<input id="c2" maxlength="20" placeholder="VOCÊ GANHOU"></label><label class="fl">Destaque grande<input id="c3" required maxlength="12" placeholder="10%"></label></div>
  <label class="fl">Linha de baixo<input id="c4" maxlength="22" placeholder="DE DESCONTO"></label>
  <label class="fl">Mensagem<textarea id="c5" required maxlength="140" rows="2" placeholder="Use este voucher e ganhe 10% de desconto."></textarea></label>
  <div class="g2" style="gap:10px"><label class="fl">Começa em<input id="c8" type="date" required min="${hojeLocal()}" value="${hojeLocal()}"></label><label class="fl">Válida até<input id="c6" type="date" required min="${hojeLocal()}"></label></div>
  <label class="fl">Foto (opcional)<input id="c9" type="file" data-recorte="2:1200" accept="image/jpeg,image/png,image/webp"></label>
  <label class="fl">Público<select id="c7"><option>Todos os clientes do clube</option></select></label>
  <button class="btn">Disparar notificação</button></form>
  <div class="box"><h3>Enviadas</h3><table class="tb"><thead><tr><th>Campanha</th><th>Status</th><th></th></tr></thead><tbody>${promos.map((p) => `<tr><td>${esc(p.titulo)}</td><td><span class="chip ${p.status === 'active' ? '' : 'o'}">${p.enviada_em || p.data_envio ? 'Enviada' : (p.status === 'scheduled' ? 'Agendada' : (p.ativo ? 'Ativa' : 'Pausada'))}</span></td><td class="n">${p.enviada_em || p.data_envio || p.status === 'scheduled' ? '' : `<button class="mini-btn" data-enviar="${Number(p.id)}">Enviar</button>`} <button class="mini-btn" data-excluir-promo="${Number(p.id)}">Excluir</button></td></tr>`).join('') || '<tr><td colspan="3" style="color:var(--mut)">Nenhuma ainda.</td></tr>'}</tbody></table><p style="font-size:12.5px;color:var(--mut)">A notificação chega no celular de quem ativou os avisos.</p></div></div>`;
    },

    async ler() {
      const cartoes = (await carregar('cartoes', '/empresa/cartao-fidelidade')) || [];
      if (!cartoes.length) return `<h2>Ler QR do cliente</h2><p class="lead">Para dar pontos, crie primeiro o seu cartão fidelidade.</p><a class="btn" href="#fid" style="display:inline-grid;place-items:center;text-decoration:none;max-width:280px">Criar cartão fidelidade</a>`;
      return `<h2>Ler QR do cliente</h2><p class="lead">Leia o "Meu QR Code" do cliente para dar o ponto da visita.</p>
  <div class="box"><div id="camBox" style="display:none"><video id="camVideo" playsinline muted style="width:100%;border-radius:16px;background:#000"></video><p id="camMsg" style="color:var(--mut);font-size:14px;margin:8px 0">Aponte para o "Meu QR Code" do cliente.</p></div><button type="button" class="btn w" id="abrirCam">Abrir câmera</button></div>
  <form id="fR" class="box"><h3>Sem câmera?</h3><p style="color:var(--mut);font-size:14px;margin-top:0">Cole o código que aparece no "Meu QR Code" do cliente.</p><label class="fl">Código do cliente<input id="r1" required autocomplete="off"></label><button class="btn w">Abrir cliente</button></form>`;
    },

    async fid() {
      const cartoes = (await carregar('cartoes', '/empresa/cartao-fidelidade')) || [];
      return `<h2>Cartão fidelidade</h2><p class="lead">Prêmios da sua loja. Cada visita registrada vale 1 ponto; ao completar os pontos, o cliente ganha o prêmio.</p>
  ${cartoes.map((c) => `<form class="box fP" data-id="${Number(c.id)}"><div class="g2" style="gap:10px"><label class="fl">Nome do prêmio<input name="r" value="${esc(c.recompensa_descricao)}" maxlength="80" required></label><label class="fl">Destaque<input name="t" value="${esc(c.titulo)}" maxlength="80" required></label></div>
  <div class="g2" style="gap:10px"><label class="fl">Pontos necessários<input name="m" type="number" min="1" max="500" value="${Number(c.pontos_necessarios || 10)}"></label><label class="fl">Descrição<input name="d" value="${esc(c.descricao)}" maxlength="280"></label></div>${campoFoto(`cf${Number(c.id)}`, c.imagem_url)}<button class="btn">Salvar</button> <span class="chip ${c.ativo ? '' : 'o'}" style="margin-left:8px">${c.ativo ? 'Ativo' : 'Pausado'}</span><button type="button" class="btn w" data-excluir-cartao="${Number(c.id)}">Excluir cartão</button></form>`).join('') || '<p class="vazio">Nenhum prêmio ainda.</p>'}
  <button class="btn w" id="addP" style="margin-top:14px">+ Novo prêmio</button>`;
    },

    async adesao() {
      const b = ((await carregar('adesao', '/empresa/bonus-adesao')) || [])[0];
      return `<h2>Bônus de adesão</h2><p class="lead">Presente para quem entra no seu clube. Aparece quando o cliente abre a sua loja pela primeira vez e vale uma vez por pessoa.</p>
  <form id="fB" class="box" data-id="${b ? Number(b.id) : ''}"><label class="fl">O que o cliente ganha<input id="b1" value="${esc(b?.titulo)}" maxlength="80" placeholder="Ex.: Sobremesa grátis" required></label><label class="fl">Regras<input id="b2" value="${esc(b?.descricao)}" maxlength="280" placeholder="Ex.: Na primeira compra"></label>${campoFoto('b4', b?.imagem_url)}<label style="display:flex;gap:8px;align-items:center;margin:8px 0"><input type="checkbox" id="b3" ${!b || b.ativo ? 'checked' : ''}> Bônus ativo</label><button class="btn">Salvar bônus</button></form>`;
    },

    async menu() {
      if (!S.cache.produtos) { const { d } = await api('/empresa/produtos'); S.cache.produtos = { itens: d?.data || [], secoes: d?.secoes || [] }; }
      const { itens, secoes } = S.cache.produtos;
      const grupos = secoesDoCardapio(itens, secoes);
      S.secoes = grupos.map(([t]) => t);
      const ult = grupos.length - 1;
      const comida = catalogo() === 'Cardápio';
      const exemplo = comida ? 'Sobremesas' : soServico() ? 'Produtos de cabelo' : 'Acessórios';
      const lead = comida ? 'Crie as seções (Refeições, Bebidas, Drinks, Sobremesas…) e coloque os produtos em cada uma. No app, tudo aparece numa aba só, na ordem que você escolher aqui.'
        : soServico() ? 'Opcional: produtos que você vende além dos serviços. Os serviços ficam em "Agenda e serviços". No app, os produtos aparecem na aba "Produtos".'
          : 'Crie as seções (Camisetas, Calçados, Acessórios…) e coloque os produtos em cada uma. No app, tudo aparece na aba "Produtos", na ordem que você escolher aqui.';
      return `<h2>${comida ? 'Cardápio' : 'Produtos'}</h2><p class="lead">${lead}</p>
  <form id="fS" class="box"><h3>Nova seção</h3><div style="display:flex;gap:10px;align-items:end"><label class="fl" style="flex:1;margin:0">Nome da seção<input id="s1" required maxlength="60" placeholder="Ex.: ${esc(exemplo)}"></label><button class="btn" style="width:auto">Criar</button></div></form>
  ${grupos.map(([t, l], i) => `<div class="box"><div class="sechd"><h3>${esc(t)}</h3><div class="acoes"><button class="mini-btn" data-sobe="${i}" ${i ? '' : 'disabled'} aria-label="Subir seção">▲</button><button class="mini-btn" data-desce="${i}" ${i < ult ? '' : 'disabled'} aria-label="Descer seção">▼</button><button class="mini-btn" data-renomear="${i}">Renomear</button>${l.length ? '' : `<button class="mini-btn o" data-tirar-secao="${i}">Excluir</button>`}</div></div>${l.length ? `<table class="tb"><thead><tr><th>Produto</th><th>Descrição</th><th style="text-align:right">Preço</th><th></th></tr></thead><tbody>${l.map((x) => `<tr style="${x.ativo ? '' : 'opacity:.55'}"><td>${esc(x.nome)}</td><td style="color:var(--mut)">${esc(x.descricao || '')}</td><td class="n">${brl(x.preco)}</td><td><div class="acoes"><button class="mini-btn" data-pausar="${Number(x.id)}" data-ativo="${x.ativo ? 1 : 0}">${x.ativo ? 'Pausar' : 'Reativar'}</button><button class="mini-btn o" data-excluir="${Number(x.id)}">Excluir</button></div></td></tr>`).join('')}</tbody></table>` : '<p class="vazio">Nenhum produto nesta seção ainda.</p>'}<button class="mini-btn" data-nasecao="${i}" style="margin-top:10px">+ Produto em ${esc(t)}</button></div>`).join('') || '<p class="vazio">Nenhuma seção ainda. Crie a primeira acima.</p>'}
  <form id="fM" class="box"><h3>Adicionar produto</h3><div class="g2" style="gap:10px"><label class="fl">Nome<input id="m1" required maxlength="60"></label><label class="fl">Preço (R$)<input id="m2" required inputmode="decimal" placeholder="19,90"></label></div><div class="g2" style="gap:10px"><label class="fl">Descrição<input id="m3" maxlength="120"></label><label class="fl">Seção<select id="m4">${S.secoes.map((t) => `<option value="${esc(t)}">${esc(t)}</option>`).join('')}<option value="">+ Nova seção…</option></select></label></div><label class="fl" id="m6w" style="${S.secoes.length ? 'display:none' : ''}">Nome da nova seção<input id="m6" maxlength="60" placeholder="Ex.: ${esc(comida ? 'Refeições' : exemplo)}"></label><label class="fl">Foto (opcional)<input id="m5" type="file" data-recorte="1:800" accept="image/jpeg,image/png,image/webp"></label><button class="btn">Adicionar</button></form>`;
    },

    async ped() {
      const lista = (await carregar('ped', '/empresa/pedidos?filtro=abertos')) || [];
      const feitos = (await carregar('pedFeitos', '/empresa/pedidos?filtro=concluidos')) || [];
      const linha = (p) => `<tr><td><b>${esc(p.cliente?.nome || 'Cliente')}</b><br><small style="color:var(--mut)">#${Number(p.id)} · ${relativo(p.criado_em)}${p.cliente?.telefone ? ' · ' + esc(p.cliente.telefone) : ''}</small></td><td>${(p.itens || []).map((i) => `${Number(i.quantidade)}× ${esc(i.nome)}`).join('<br>')}${p.observacao ? `<br><small style="color:var(--mut)">“${esc(p.observacao)}”</small>` : ''}</td><td class="n">${brl(p.total_centavos / 100)}</td><td><span class="chip ${p.status === 'cancelado' ? 'o' : ''}">${STATUS_PEDIDO[p.status] || esc(p.status)}</span></td><td><div class="acoes">${(p.proximos || []).map((s) => `<button class="mini-btn ${s === 'cancelado' ? 'o' : ''}" data-pedido="${Number(p.id)}" data-status="${esc(s)}">${ACAO_PEDIDO[s] || esc(s)}</button>`).join('')}</div></td></tr>`;
      return `<h2>Pedidos</h2><p class="lead">Pedidos feitos pelo app. A lista atualiza sozinha.</p>
  <div class="box"><h3>Em andamento</h3><table class="tb"><thead><tr><th>Cliente</th><th>Itens</th><th style="text-align:right">Total</th><th>Status</th><th></th></tr></thead><tbody>${lista.map(linha).join('') || '<tr><td colspan="5" style="color:var(--mut)">Nenhum pedido em andamento.</td></tr>'}</tbody></table></div>
  <div class="box"><h3>Concluídos</h3><table class="tb"><tbody>${feitos.slice(0, 20).map(linha).join('') || '<tr><td style="color:var(--mut)">Nenhum ainda.</td></tr>'}</tbody></table></div>`;
    },

    async cli() {
      S.cliLimite = POR_PAGINA;
      const cli = await todosOsClientes();
      const lista = cli?.data || [];
      const wa = (t) => String(t || '').replace(/\D/g, '');
      return `<h2>Clientes</h2><p class="lead">${cli?.total ?? lista.length} clientes no clube. Toque no nome para ver a ficha.</p><div class="box"><label class="fl" style="margin-top:0">Buscar cliente<input id="bCli" type="search" placeholder="Nome completo, e-mail ou telefone" autocomplete="off"></label><table class="tb"><thead><tr><th>Cliente</th><th>E-mail</th><th>Telefone</th><th>Nascimento</th><th style="text-align:right">Pontos</th><th>Última visita</th><th></th></tr></thead><tbody>${lista.map((c, i) => `<tr data-busca="${esc(sem([c.nome, c.email, c.telefone].join(' ')))}" style="${i >= POR_PAGINA ? 'display:none' : ''}"><td><a href="#cliente/${Number(c.id)}" style="color:inherit;font-weight:700;text-decoration:underline;text-decoration-color:var(--r);text-underline-offset:3px">${esc(c.nome)}</a></td><td data-l="E-mail:" style="word-break:break-all">${esc(c.email || '—')}</td><td data-l="Telefone:">${esc(c.telefone || '—')}</td><td data-l="Nascimento:">${dataBr(c.data_nascimento)}</td><td class="n" data-l="Pontos:">${Number(c.pontos_atuais || 0)}</td><td data-l="Última visita:">${relativo(c.ultima_visita)}</td><td><div class="acoes"><a class="mini-btn" href="#cliente/${Number(c.id)}" style="display:inline-grid;place-items:center;text-decoration:none">Abrir</a>${wa(c.telefone) ? `<a class="mini-btn" href="https://wa.me/55${wa(c.telefone).replace(/^55/, '')}" target="_blank" rel="noopener" style="display:inline-grid;place-items:center;text-decoration:none">WhatsApp</a>` : ''}</div></td></tr>`).join('') || '<tr><td colspan="7" style="color:var(--mut)">Nenhum cliente ainda. Imprima o QR do balcão para começar.</td></tr>'}</tbody></table><p id="vazioCli" class="vazio" style="display:none">Nenhum cliente encontrado.</p><button type="button" class="btn w" id="maisCli" style="${lista.length > POR_PAGINA ? '' : 'display:none'};margin-top:12px">Mostrar mais (${Math.max(0, lista.length - POR_PAGINA)})</button></div>`;
    },

    async cliente() {
      const id = Number(S.view.split('/')[1]);
      const { ok, d } = await api(`/empresa/clientes/${id}`);
      const voltar = '<a href="#cli" style="display:inline-block;margin-bottom:10px;color:var(--r);font-weight:600;text-decoration:none">‹ Clientes</a>';
      if (!ok) return `${voltar}<p class="vazio">Cliente não encontrado no seu clube.</p>`;
      const c = d.data;
      const fone = String(c.telefone || '').replace(/\D/g, '');
      const linha = (rotulo, valor) => `<tr><td style="color:var(--mut)">${rotulo}</td><td>${valor || '—'}</td></tr>`;
      const tipo = { earned: 'Ponto', redeemed: 'Prêmio entregue', adjusted: 'Ajuste' };
      return `${voltar}<h2>${esc(c.nome)}</h2><p class="lead">No clube desde ${dataBr(c.data_vinculo)} · última visita: ${relativo(c.ultima_visita)}</p>
  <div class="kp"><div><small>Pontos no cartão</small><b>${(c.cartoes || []).reduce((t, k) => t + Number(k.pontos || 0), 0)}</b></div><div><small>Pontos já ganhos</small><b>${Number(c.total_pontos_distribuidos || 0)}</b></div><div><small>Prêmios resgatados</small><b>${Number(c.total_recompensas_resgatadas || 0)}</b></div><div><small>Promoções usadas</small><b>${Number(c.total_promocoes_resgatadas || 0)}</b></div></div>
  <div class="g2"><div class="box"><h3>Informações do cliente</h3><table class="tb"><tbody>${linha('Nome completo', esc(c.nome))}${linha('E-mail', c.email ? `<a href="mailto:${esc(c.email)}" style="color:var(--r)">${esc(c.email)}</a>` : '')}${linha('Telefone', fone ? `<a href="tel:${esc(fone)}" style="color:var(--r)">${esc(c.telefone)}</a>` : '')}${linha('Aniversário', c.data_nascimento ? dataBr(c.data_nascimento) : '')}${linha('Notificações', c.push_ativo ? 'Ativadas' : 'Desativadas')}</tbody></table><a class="btn" href="/validar_resgate.html?modo=beneficios" style="display:grid;place-items:center;text-decoration:none;margin-top:12px">Validar promoções e bônus</a>${fone ? `<a class="btn" href="https://wa.me/55${fone.replace(/^55/, '')}" target="_blank" rel="noopener" style="display:grid;place-items:center;text-decoration:none;margin-top:12px">Chamar no WhatsApp</a>` : ''}</div>
  <div class="box"><h3>Cartão fidelidade</h3>${(c.cartoes || []).map((k) => `<div style="padding:8px 0;border-bottom:1px solid light-dark(#f4f1f9,#251f2e)"><b>${esc(k.recompensa || 'Prêmio')}</b><div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><small style="color:var(--mut)">${Number(k.pontos)}/${Number(k.necessarios)} pontos${k.resgates ? ` · ${Number(k.resgates)} resgate(s)` : ''}</small><button type="button" class="btn" style="width:auto;padding:8px 14px" data-ponto="${Number(c.id)}" data-cartao="${Number(k.id)}" data-nome="${esc(c.nome)}">Registrar visita (+1 ponto)</button></div><div class="mini"><i style="width:${Math.min(100, (Number(k.pontos) / Math.max(1, Number(k.necessarios))) * 100)}%"></i></div></div>`).join('') || '<p class="vazio">Nenhum cartão ativo.</p>'}</div></div>
  <div class="box"><h3>Histórico</h3><table class="tb"><tbody>${(c.historico || []).map((h) => `<tr><td>${dataBr(h.created_at)}</td><td>${tipo[h.tipo] || esc(h.tipo)}</td><td style="color:var(--mut)">${esc(h.descricao || '')}</td></tr>`).join('') || '<tr><td style="color:var(--mut)">Nenhum movimento ainda.</td></tr>'}</tbody></table></div>`;
    },

    async aniv() {
      const [cli, bonus] = await Promise.all([todosOsClientes(), carregar('bonusAniv', '/empresa/bonus-aniversario')]);
      const mes = new Date().getMonth() + 1;
      const nomeMes = new Date().toLocaleDateString('pt-BR', { month: 'long' });
      const lista = (cli?.data || []).filter((c) => c.data_nascimento && Number(String(c.data_nascimento).slice(5, 7)) === mes).sort((a, b) => String(a.data_nascimento).slice(8, 10) - String(b.data_nascimento).slice(8, 10));
      const b = (bonus || [])[0];
      return `<h2>Aniversariantes de ${esc(nomeMes)}</h2><p class="lead">O bônus de aniversário é avisado automaticamente no dia, às 10h.</p><div class="box"><table class="tb"><thead><tr><th>Cliente</th><th>Dia</th><th>Status</th></tr></thead><tbody>${lista.map((c) => `<tr><td>${esc(c.nome)}</td><td>${diaMes(c.data_nascimento)}</td><td><span class="chip o">${Number(String(c.data_nascimento).slice(8, 10)) < new Date().getDate() ? 'Avisado' : 'Bônus agendado'}</span></td></tr>`).join('') || '<tr><td colspan="3" style="color:var(--mut)">Nenhum aniversariante este mês.</td></tr>'}</tbody></table></div>
  <form id="fA" class="box" data-id="${b ? Number(b.id) : ''}"><h3>Presente de aniversário</h3><p class="lead">A foto aparece no aviso que o cliente recebe no dia.</p><label class="fl">O que o aniversariante ganha<input id="a1" value="${esc(b?.descricao || 'Uma sobremesa grátis')}" maxlength="280" required></label>${campoFoto('a2', b?.imagem_url)}<button class="btn">Salvar presente</button></form>`;
    },

    async aval() {
      const aval = await carregar('aval', '/empresa/avaliacoes');
      const itens = aval?.items || [];
      return `<h2>Avaliações</h2><p class="lead">Nota média ${Number(aval?.summary?.average || 0).toFixed(1)} de ${aval?.summary?.total ?? itens.length} avaliações.</p><div class="box">${itens.map((x) => `<div style="padding:10px 0;border-bottom:1px solid light-dark(#f4f1f9,#251f2e)"><b>${esc(x.cliente?.nome || 'Cliente')}</b> <span style="color:var(--o)">${'★'.repeat(x.estrelas || 0)}${'☆'.repeat(5 - (x.estrelas || 0))}</span><br><span style="color:var(--mut);font-size:14px">${esc(x.comentario || '')}</span><br><small style="color:var(--mut)">${dataBr(x.updated_at || x.created_at)}</small></div>`).join('') || '<p class="vazio">Nenhuma avaliação ainda.</p>'}</div>`;
    },

    async agenda() {
      return `<h2>Agenda e serviços</h2><p class="lead">Horários de funcionamento, serviços e próximos agendamentos.</p><div class="box"><p style="margin-top:0;color:var(--mut)">Cadastre seus serviços. Com duração, o cliente agenda pelo app; sem duração (ex.: avaliação de imóvel, matrícula), aparece só o preço na aba "Serviços".</p><a class="btn" href="/agenda_loja.html" style="display:inline-grid;place-items:center;text-decoration:none;max-width:280px">Abrir agenda</a></div>`;
    },

    async loja() {
      const e = S.empresa;
      const horarios = await carregar('hor', '/empresa/horarios');
      return `<h2>Minha loja</h2><p class="lead">Logo e capa aparecem na lista, na página da loja e nos pop-ups. Use fotos reais do seu estabelecimento.</p>
  <div class="box"><h3>Logo</h3><div class="upl"><span class="pv">${imgOk(e.logo) ? `<img src="${esc(e.logo)}" alt="">` : ''}</span><label class="btn">Enviar logo<input type="file" accept="image/jpeg,image/png,image/webp" data-up="logo" data-recorte="1:600"></label>${e.logo ? '<button class="btn w" data-rm="logo" style="width:auto">Remover</button>' : ''}</div></div>
  <div class="box"><h3>Imagem de capa</h3><div class="upl"><span class="pv wide">${imgOk(e.banner) ? `<img src="${esc(e.banner)}" alt="">` : ''}</span><label class="btn">Enviar capa<input type="file" accept="image/jpeg,image/png,image/webp" data-up="banner" data-recorte="1.667:1200"></label>${e.banner ? '<button class="btn w" data-rm="banner" style="width:auto">Remover</button>' : ''}</div></div>
  <form id="fL" class="box"><h3>Dados</h3><div class="g2" style="gap:10px"><label class="fl">Nome<input id="l1" value="${esc(e.nome)}" maxlength="255" required></label><label class="fl">Endereço<input id="l2" value="${esc(semEndereco(e.endereco))}" maxlength="500" placeholder="Rua, número, bairro, cidade - UF" required></label></div><div class="g2" style="gap:10px"><label class="fl">Telefone<input id="l7" value="${esc(e.telefone)}" maxlength="30" inputmode="tel" placeholder="(11) 4002-8922"></label><label class="fl">WhatsApp<input id="l4" value="${esc(e.whatsapp)}" maxlength="30" inputmode="tel"></label></div><div class="g2" style="gap:10px"><label class="fl">Instagram<input id="l3" value="${esc(e.instagram)}" maxlength="120" placeholder="@sualoja"></label><label class="fl">Facebook<input id="l8" value="${esc(e.facebook)}" maxlength="120" placeholder="sualoja"></label></div><p style="margin:4px 0 8px;font-size:13px;color:var(--mut)">Links da sua loja nos apps de delivery. Aparecem como botões na página da loja no app. Deixe em branco o que não usa.</p><div class="g2" style="gap:10px;grid-template-columns:repeat(3,minmax(0,1fr))"><label class="fl">iFood<input id="l9" type="url" value="${esc(e.link_ifood)}" maxlength="500" placeholder="https://www.ifood.com.br/..."></label><label class="fl">99Food<input id="l10" type="url" value="${esc(e.link_99food)}" maxlength="500" placeholder="https://..."></label><label class="fl">Keeta<input id="l11" type="url" value="${esc(e.link_keeta)}" maxlength="500" placeholder="https://..."></label></div><label class="fl">Bio da loja<textarea id="l6" maxlength="1200" rows="4" placeholder="Como uma bio do Instagram: o que a loja oferece, horários, diferenciais.">${esc(e.descricao)}</textarea></label><label class="fl">Cor da marca<input id="l5" type="color" value="${esc(/^#[0-9a-f]{6}$/i.test(e.cor_marca || '') ? e.cor_marca : '#7022E8')}" style="height:46px;padding:4px"></label><button class="btn">Salvar dados</button></form>
  ${formHorarios(horarios)}
  <div class="box"><h3>Localização no mapa</h3><p class="lead">${e.latitude != null ? 'Localização salva. A loja aparece em "perto de você".' : 'Ainda sem localização: a loja não aparece em "perto de você".'} Toque no botão estando dentro da loja.</p><button type="button" class="btn" data-geo>Usar minha localização</button></div>`;
    },

    async conta() {
      const me = await api('/auth/me');
      const email = (me.d?.data?.user || me.d?.user || me.d?.data || {}).email || '';
      return `<h2>E-mail e senha</h2><p class="lead">Dados de acesso da sua conta.</p>
  <form id="fCE" class="box"><h3>E-mail de acesso</h3><label class="fl">E-mail<input name="e" type="email" value="${esc(email)}" required autocomplete="email"></label><label class="fl">Senha atual<input name="s" type="password" required autocomplete="current-password"></label><button class="btn">Salvar e-mail</button></form>
  <form id="fCS" class="box"><h3>Senha</h3><label class="fl">Senha atual<input name="a" type="password" required autocomplete="current-password"></label><label class="fl">Nova senha<input name="n" type="password" required minlength="6" autocomplete="new-password"></label><label class="fl">Repetir a nova senha<input name="r" type="password" required minlength="6" autocomplete="new-password"></label><button class="btn">Salvar senha</button></form>`;
    },

    async qr() {
      const qrs = (await carregar('qrs', '/empresa/qrcodes')) || [];
      const q = qrs[0];
      return `<h2>QR Code do balcão</h2><p class="lead">Imprima e deixe no caixa. O cliente lê com o app e entra no clube.</p><div class="g2"><div class="stand"><img src="/img/winvo-anel.svg?v=pc2" alt="" style="width:56px;border-radius:14px"><b>Ganhe pontos aqui!</b><span style="font-size:13px">Baixe o Prime Clube e leia o QR Code</span><div class="q">${q?.qr_image ? `<img class="qr" src="${esc(q.qr_image)}" alt="QR Code da loja">` : 'QR indisponível'}</div><span style="font-size:12px;opacity:.85">${esc(S.empresa.nome)} · QR exclusivo deste local</span></div>
  <div class="box"><h3>Como usar</h3><p style="color:var(--mut);font-size:14px;margin-top:0">Deixe o cartaz no caixa. O cliente lê o QR com o app e entra no clube. Para dar pontos, use "Ler QR do cliente".</p><button type="button" class="btn w" id="imprimirCartaz">Imprimir cartaz do balcão</button></div></div>`;
    },
  };

  async function salvarSecoes(lista, redesenhar = true) {
    const { ok, d } = await api('/empresa/cardapio/secoes', { method: 'PUT', body: { secoes: lista } });
    if (!ok) { ptoast(erroDe(d, 'Não foi possível salvar as seções.')); return false; }
    if (redesenhar) { limpar('produtos'); renderPanel(); }
    return true;
  }

  async function renderPanel() {
    const pedido = S.view;
    const desligada = (S.view === 'ped' && !S.recursos.pedidos) || (S.view === 'agenda' && !S.recursos.agenda);
    const v = SECOES[S.view] && S.view !== 'cliente' && !desligada ? S.view : (/^cliente\/\d+$/.test(S.view) ? 'cliente' : 'dash');
    const marcado = v === 'cliente' ? 'cli' : v;
    const menu = `<aside><div class="wmk"><img src="/img/winvo-claro.svg?v=pc2" alt="Prime Clube" style="width:110px"><span>Painel do lojista</span></div>${comTitulos(itens(), ([k, i, l]) => `<a href="#${k}" ${marcado === k ? 'aria-current="page"' : ''}>${ic(i)}${l}</a>`, (g) => `<h5 class="grp">${g}</h5>`)}
  <div class="ls">${esc(S.empresa.nome)}<a class="sair" href="#conta">E-mail e senha</a><a class="sair" href="#" data-tdt-theme-toggle>Mudar tema</a><a class="sair" href="#sair">${ic('out')}Sair</a></div></aside>`;
    const rotulo = (itens().find(([k]) => k === marcado) || ITENS.find(([k]) => k === marcado) || ITENS[0])[2];
    const topo = `<header class="ptopo"><img src="/img/winvo-anel.svg?v=pc2" alt=""><div><small>${esc(S.empresa.nome)}</small><b>${esc(rotulo)}</b></div></header>`;
    const atalhos = [['dash', 'chart', 'Painel'], !S.recursos.pedidos ? ['camp', 'send', 'Campanhas'] : semPedidos() ? ['agenda', 'bell', 'Agenda'] : ['ped', 'cart', 'Pedidos'], ['ler', 'qr', 'Ler QR'], ['cli', 'users', 'Clientes']];
    const barra = `<nav class="pnav">${atalhos.map(([k, i, l]) => `<a href="#${k}" class="${k === 'ler' ? 'centro' : ''}" ${marcado === k ? 'aria-current="page"' : ''}>${ic(i)}<span>${l}</span></a>`).join('')}<button type="button" data-menu ${atalhos.some(([k]) => k === marcado) ? '' : 'aria-current="page"'}>${ic('menu')}<span>Menu</span></button></nav>`;
    pn.innerHTML = menu + topo + '<div class="pm"><p class="carregando">Carregando…</p></div>' + barra;
    const html = await SECOES[v]();
    if (S.view === pedido) pn.querySelector('.pm').innerHTML = html;
    if (S.view === pedido && v === 'ler' && $('#abrirCam')) abrirCamera();
  }

  function abrirMenu() {
    const d = document.createElement('div');
    d.className = 'pmenu';
    d.innerHTML = `<div role="dialog" aria-modal="true" aria-label="Menu da loja"><h3>Menu da loja</h3><div class="pgrade">${comTitulos(itens(), ([k, i, l]) => `<a href="#${k}" ${S.view === k ? 'aria-current="page"' : ''}>${ic(i)}<span>${l}</span></a>`, (g) => `<h5 class="grp" style="grid-column:1/-1">${g}</h5>`)}<a href="#conta">${ic('users')}<span>E-mail e senha</span></a><a href="#" data-tdt-theme-toggle>${ic('star')}<span>Mudar tema</span></a><a href="#sair">${ic('out')}<span>Sair</span></a></div><button type="button" class="btn w" data-fechar>Fechar</button></div>`;
    d.addEventListener('click', (ev) => { if (ev.target === d || ev.target.closest('[data-fechar]') || ev.target.closest('a')) d.remove(); });
    document.body.appendChild(d);
  }

  function conferirLocalizacao() {
    setTimeout(async () => {
      const perfil = await api('/empresa/perfil'); S.empresa = perfil.d?.data?.empresa || S.empresa;
      if (S.empresa.latitude != null) { ptoast('Endereço localizado no mapa.'); renderPanel(); return; }
      ptoast('Não achei esse endereço no mapa. Confira rua, número e cidade ou use "Usar minha localização".');
    }, 8000);
  }

  function salvarLocalizacao() {
    if (!navigator.geolocation) { ptoast('Este aparelho não informa a localização.'); return; }
    ptoast('Buscando sua localização…');
    navigator.geolocation.getCurrentPosition(async ({ coords }) => {
      const { ok, d } = await api('/empresa/perfil', { method: 'PUT', body: { empresa_latitude: coords.latitude, empresa_longitude: coords.longitude } });
      if (!ok) { ptoast(erroDe(d, 'Não foi possível salvar a localização.')); return; }
      const perfil = await api('/empresa/perfil'); S.empresa = perfil.d?.data?.empresa || S.empresa;
      ptoast('Localização salva.'); renderPanel();
    }, (erro) => ptoast(erro.code === 1 ? 'Permita o acesso à localização no navegador.' : 'Não consegui obter a localização.'), { enableHighAccuracy: true, timeout: 15000 });
  }

  pn.addEventListener('click', async (e) => {
    if (e.target.closest('[data-menu]')) { abrirMenu(); return; }
    if (e.target.closest('[data-geo]')) { salvarLocalizacao(); return; }
    const b = e.target.closest('[data-rm],#addP,[data-enviar],[data-pausar],[data-excluir],[data-pedido],[data-excluir-promo],[data-excluir-cartao],[data-ponto],[data-sobe],[data-desce],[data-renomear],[data-tirar-secao],[data-nasecao]');
    if (!b) return;
    if (b.dataset.sobe || b.dataset.desce) {
      const i = Number(b.dataset.sobe ?? b.dataset.desce);
      const j = b.dataset.sobe ? i - 1 : i + 1;
      const lista = [...S.secoes];
      [lista[i], lista[j]] = [lista[j], lista[i]];
      await salvarSecoes(lista);
      return;
    }
    if (b.dataset.renomear) {
      const de = S.secoes[Number(b.dataset.renomear)];
      const para = (prompt('Novo nome da seção:', de) || '').trim();
      if (!para || para === de) return;
      await salvarSecoes(S.secoes, false);
      const { ok, d } = await api('/empresa/cardapio/secoes/renomear', { method: 'POST', body: { de, para } });
      ptoast(ok ? 'Seção renomeada.' : erroDe(d, 'Não foi possível renomear.'));
      limpar('produtos'); renderPanel();
      return;
    }
    if (b.dataset.tirarSecao) {
      await salvarSecoes(S.secoes.filter((_, k) => k !== Number(b.dataset.tirarSecao)));
      return;
    }
    if (b.dataset.nasecao) {
      const sel = $('#m4');
      sel.value = S.secoes[Number(b.dataset.nasecao)];
      $('#m6w').style.display = 'none';
      $('#fM').scrollIntoView({ behavior: 'smooth', block: 'center' });
      $('#m1').focus({ preventScroll: true });
      return;
    }
    if (b.dataset.ponto) {
      b.disabled = true;
      const ok = await darPonto(b.dataset.cartao || $('#pCartao').value, b.dataset.ponto, b.dataset.nome);
      b.disabled = false;
      if (ok && S.view.startsWith('cliente/')) renderPanel();
      return;
    }
    if (b.dataset.rm) {
      const { ok } = await api(`/empresa/perfil/${b.dataset.rm}`, { method: 'DELETE' });
      if (ok) { S.empresa[b.dataset.rm] = null; ptoast('Imagem removida.'); renderPanel(); }
    }
    if (b.id === 'addP') {
      const { ok, d } = await api('/empresa/cartao-fidelidade', { method: 'POST', body: { titulo: 'Cartão fidelidade', descricao: 'Ganhe 1 ponto a cada visita.', regra_ganho: 'Ganhe 1 ponto a cada visita', pontos_por_visita: 1, pontos_necessarios: 10, recompensa_descricao: 'Novo prêmio', ativo: true } });
      ptoast(ok ? 'Prêmio criado. Ajuste o nome e os pontos.' : erroDe(d, 'Não foi possível criar.'));
      limpar('cartoes'); renderPanel();
    }
    if (b.dataset.enviar) {
      b.disabled = true;
      const { ok, d } = await api(`/empresa/promocoes/${b.dataset.enviar}/enviar`, { method: 'POST' });
      ptoast(ok ? 'Campanha enviada aos clientes.' : erroDe(d, 'Não foi possível enviar agora.'));
      limpar('promos'); renderPanel();
    }
    if (b.dataset.excluirPromo || b.dataset.excluirCartao) {
      const promo = b.dataset.excluirPromo;
      if (!confirm(promo ? 'Excluir esta campanha? Ela some para os clientes.' : 'Excluir este cartão? Os clientes deixam de ver o cartão e os pontos juntados nele.')) return;
      const { ok, d } = await api(promo ? `/empresa/promocoes/${promo}` : `/empresa/cartao-fidelidade/${b.dataset.excluirCartao}`, { method: 'DELETE' });
      ptoast(ok ? (promo ? 'Campanha excluída.' : 'Cartão excluído.') : erroDe(d, 'Não foi possível excluir.'));
      if (ok) { limpar(promo ? 'promos' : 'cartoes'); renderPanel(); }
      return;
    }
    if (b.dataset.pausar) {
      await api(`/empresa/produtos/${b.dataset.pausar}`, { method: 'PUT', body: { ativo: b.dataset.ativo !== '1' } });
      limpar('produtos'); renderPanel();
    }
    if (b.dataset.excluir && confirm('Excluir este produto?')) {
      await api(`/empresa/produtos/${b.dataset.excluir}`, { method: 'DELETE' });
      limpar('produtos'); renderPanel();
    }
    if (b.dataset.pedido) {
      if (b.dataset.status === 'cancelado' && !confirm('Cancelar este pedido? O cliente será avisado.')) return;
      const { ok, d } = await api(`/empresa/pedidos/${b.dataset.pedido}/status`, { method: 'PATCH', body: { status: b.dataset.status } });
      if (!ok) ptoast(erroDe(d, 'Não foi possível atualizar.'));
      limpar('ped', 'pedFeitos'); renderPanel();
    }
  });

  pn.addEventListener('change', async (e) => {
    if (e.target.id === 'm4') { $('#m6w').style.display = e.target.value ? 'none' : ''; if (!e.target.value) $('#m6').focus(); return; }
    const kind = e.target.dataset?.up;
    if (!kind) return;
    const f = e.target.files[0];
    if (!f) return;
    const fd = new FormData();
    fd.append('image', f);
    const { ok, d } = await api(`/empresa/perfil/${kind}`, { method: 'POST', body: fd });
    if (!ok) { ptoast(erroDe(d, 'Envie JPG, PNG ou WEBP de até 4 MB.')); return; }
    const perfil = await api('/empresa/perfil');
    S.empresa = perfil.d?.data?.empresa || S.empresa;
    ptoast(kind === 'logo' ? 'Logo atualizada.' : 'Capa atualizada.');
    renderPanel();
  });

  pn.addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = e.target;
    const q = (s) => f.querySelector(s)?.value.trim() || '';
    const botao = f.querySelector('button.btn, button:not([type])');
    if (botao) botao.disabled = true;
    const fim = () => { if (botao) botao.disabled = false; };

    if (f.id === 'fC') {
      const fd = new FormData();
      fd.append('titulo', q('#c1')); fd.append('texto_curto', q('#c2')); fd.append('destaque', q('#c3')); fd.append('linha_inferior', q('#c4'));
      fd.append('descricao', q('#c5')); fd.append('notification_title', q('#c1')); fd.append('notification_body', q('#c5').slice(0, 120));
      const inicio = q('#c8');
      const agendada = inicio > hojeLocal();
      if (q('#c6') < inicio) { fim(); ptoast('A data final precisa ser igual ou depois do início.'); return; }
      if (agendada) fd.append('inicio_em', inicio + 'T09:00');
      fd.append('fim_em', q('#c6') + 'T23:59'); fd.append('ativo', '1');
      const foto = f.querySelector('#c9').files[0];
      if (foto) fd.append('imagem', foto); else fd.append('imagem_url', `/img/categorias/faixa/${/^[a-z-]+$/.test(S.empresa.ramo || '') ? S.empresa.ramo : 'oferta'}.svg`);
      const { ok, d } = await api('/empresa/promocoes', { method: 'POST', body: fd });
      if (!ok) { fim(); ptoast(erroDe(d, 'Não foi possível criar a campanha.')); return; }
      const id = d?.data?.id || d?.promocao?.id;
      if (agendada) { ptoast(`Campanha agendada. O aviso sai em ${inicio.split('-').reverse().join('/')} às 9h.`); limpar('promos'); renderPanel(); return; }
      const envio = id ? await api(`/empresa/promocoes/${id}/enviar`, { method: 'POST' }) : { ok: false, d: {} };
      ptoast(envio.ok ? 'Campanha criada e enviada aos clientes.' : `Campanha criada. ${erroDe(envio.d, 'O envio não saiu agora.')}`);
      limpar('promos'); renderPanel();
      return;
    }
    if (f.classList.contains('fP')) {
      const corpo = formularioComFoto({ recompensa_descricao: f.r.value.trim(), titulo: f.t.value.trim(), pontos_necessarios: Math.max(1, Number(f.m.value) || 10), descricao: f.d.value.trim() }, `cf${f.dataset.id}`, true);
      const { ok, d } = await api(`/empresa/cartao-fidelidade/${f.dataset.id}`, { method: 'POST', body: corpo });
      fim(); ptoast(ok ? 'Prêmio salvo.' : erroDe(d, 'Não foi possível salvar.'));
      limpar('cartoes');
      if (ok) renderPanel();
      return;
    }
    if (f.id === 'fS') {
      const nome = q('#s1');
      if (S.secoes.some((t) => t.toLowerCase() === nome.toLowerCase())) { fim(); ptoast('Essa seção já existe.'); return; }
      const ok = await salvarSecoes([...S.secoes, nome]);
      fim(); if (ok) ptoast('Seção criada. Agora adicione os produtos dela.');
      return;
    }
    if (f.id === 'fM') {
      const preco = parseFloat(q('#m2').replace(',', '.'));
      const secao = q('#m4') || q('#m6');
      if (!secao) { fim(); ptoast('Escolha a seção do produto.'); return; }
      if (!S.secoes.includes(secao)) await salvarSecoes([...S.secoes, secao], false);
      const { ok, d } = await api('/empresa/produtos', { method: 'POST', body: { nome: q('#m1'), preco: Number.isFinite(preco) ? preco : 0, descricao: q('#m3') || null, categoria: secao, tipo: 'produto' } });
      if (!ok) { fim(); ptoast(erroDe(d, 'Não foi possível adicionar.')); return; }
      const foto = f.querySelector('#m5').files[0];
      if (foto && d?.produto?.id) { const fd = new FormData(); fd.append('image', foto); await api(`/empresa/produtos/${d.produto.id}/imagem`, { method: 'POST', body: fd }); }
      S.empresa.tem_produtos = true;
      ptoast(`Produto adicionado em ${secao}.`); limpar('produtos'); renderPanel();
      return;
    }
    if (f.id === 'fB') {
      const corpo = formularioComFoto({ titulo: q('#b1'), descricao: q('#b2'), ativo: f.querySelector('#b3').checked ? '1' : '0' }, 'b4', Boolean(f.dataset.id));
      const { ok, d } = await api(`/empresa/bonus-adesao${f.dataset.id ? `/${f.dataset.id}` : ''}`, { method: 'POST', body: corpo });
      fim();
      if (!ok) { ptoast(erroDe(d, 'Não foi possível salvar o bônus.')); return; }
      ptoast('Bônus de adesão salvo.'); limpar('adesao'); renderPanel();
      return;
    }
    if (f.id === 'fH') {
      const horarios = [];
      for (const r of f.querySelectorAll('.hrow')) {
        if (!r.querySelector('[type=checkbox]').checked) continue;
        const t = [...r.querySelectorAll('[type=time]')].map((i) => i.value);
        const faixas = [[t[0], t[1]], [t[2], t[3]]].filter(([abre, fecha]) => abre && fecha);
        if (!faixas.length) { fim(); ptoast(`Preencha o horário de ${r.dataset.nome} ou desmarque o dia.`); return; }
        faixas.forEach(([abre, fecha]) => horarios.push({ dia_semana: Number(r.dataset.dia), abre, fecha }));
      }
      const { ok, d } = await api('/empresa/horarios', { method: 'PUT', body: { horarios } });
      fim();
      if (!ok) { ptoast(erroDe(d, 'Não foi possível salvar os horários.')); return; }
      limpar('hor'); ptoast('Horários salvos.'); renderPanel();
      return;
    }
    if (f.id === 'fL') {
      const { ok, d } = await api('/empresa/perfil', { method: 'PUT', body: { empresa_nome: q('#l1'), empresa_endereco: q('#l2'), empresa_instagram: q('#l3') || null, empresa_whatsapp: q('#l4') || null, empresa_telefone: q('#l7') || null, empresa_facebook: q('#l8') || null, empresa_link_ifood: q('#l9') || null, empresa_link_99food: q('#l10') || null, empresa_link_keeta: q('#l11') || null, empresa_descricao: q('#l6') || null, empresa_cor: f.querySelector('#l5').value } });
      fim();
      if (!ok) { ptoast(erroDe(d, 'Não foi possível salvar.')); return; }
      const perfil = await api('/empresa/perfil'); S.empresa = perfil.d?.data?.empresa || S.empresa;
      ptoast('Dados salvos.'); renderPanel();
      if (q('#l2') && S.empresa.latitude == null) conferirLocalizacao();
      return;
    }
    if (f.id === 'fA') {
      const campos = { titulo: 'Feliz aniversário!', descricao: q('#a1'), ...(f.dataset.id ? {} : { ativo: '1' }) };
      const { ok, d } = await api(`/empresa/bonus-aniversario${f.dataset.id ? `/${f.dataset.id}` : ''}`, { method: 'POST', body: formularioComFoto(campos, 'a2', Boolean(f.dataset.id)) });
      fim(); ptoast(ok ? 'Presente de aniversário salvo.' : erroDe(d, 'Não foi possível salvar.'));
      if (ok) { limpar('bonusAniv'); renderPanel(); }
      return;
    }
    if (f.id === 'fCE' || f.id === 'fCS') {
      const corpo = f.id === 'fCE' ? { email: f.e.value.trim(), current_password: f.s.value } : { current_password: f.a.value, password: f.n.value, password_confirmation: f.r.value };
      const { ok, d } = await api(f.id === 'fCE' ? '/perfil' : '/auth/change-password', { method: f.id === 'fCE' ? 'PUT' : 'POST', body: corpo });
      fim(); ptoast(ok ? (f.id === 'fCE' ? 'E-mail atualizado.' : 'Senha atualizada.') : erroDe(d, 'Não foi possível salvar.'));
      if (ok) f.querySelectorAll('input[type=password]').forEach((i) => { i.value = ''; });
      return;
    }
    if (f.id === 'fR') {
      const consulta = await api('/empresa/clientes/qrcode/consultar', { method: 'POST', body: { qrcode: q('#r1') } });
      const dados = consulta.d?.data;
      if (!consulta.ok || !dados?.cliente?.id) { fim(); ptoast(erroDe(consulta.d, 'Código inválido ou expirado.')); return; }
      fim(); f.reset();
      location.hash = `#cliente/${Number(dados.cliente.id)}`;
    }
  });

  document.addEventListener('input', (e) => {
    if (e.target.id !== 'bCli') return;
    S.cliLimite = POR_PAGINA;
    aplicarBuscaCli();
  });
  document.addEventListener('click', (e) => {
    if (e.target.id !== 'maisCli') return;
    S.cliLimite = (S.cliLimite || POR_PAGINA) + POR_PAGINA;
    aplicarBuscaCli();
  });

  window.addEventListener('hashchange', () => {
    const v = location.hash.slice(1);
    if (v === 'sair') { api('/logout', { method: 'POST' }).finally(() => { localStorage.removeItem(TOKEN); localStorage.removeItem('tem_de_tudo_user'); location.replace('/app.html#splash'); }); return; }
    S.view = v || 'dash';
    renderPanel();
    window.scrollTo(0, 0);
  });

  // Termos ou política mudaram: pede o aceite de novo; "Agora não" adia até a próxima vez que abrir o painel.
  async function pedirNovoAceite() {
    if (sessionStorage.getItem('prime_aceite_adiado')) return;
    const { ok, d } = await api('/consentimentos');
    const pendentes = ok ? d?.data?.pendentes || [] : [];
    if (!pendentes.length) return;
    const c = document.createElement('div');
    c.className = 'pmenu';
    c.innerHTML = `<div role="dialog" aria-modal="true" aria-label="Atualização dos termos"><h3>Atualizamos a política de privacidade</h3><p class="lead">Ela agora mostra com clareza o que a loja vê dos clientes do clube (nome, e-mail, telefone, aniversário e pontos). Para continuar usando o Prime Clube, precisamos do seu aceite.</p><p><a href="/privacidade.html" target="_blank" rel="noopener" style="color:var(--r);font-weight:700">Política de privacidade</a> · <a href="/termos_empresa.html" target="_blank" rel="noopener" style="color:var(--r);font-weight:700">Termos para lojas</a></p><button type="button" class="btn" data-aceito>Li e aceito</button><button type="button" class="btn w" data-depois style="margin-top:8px">Agora não</button></div>`;
    c.querySelector('[data-depois]').onclick = () => { sessionStorage.setItem('prime_aceite_adiado', '1'); c.remove(); };
    c.querySelector('[data-aceito]').onclick = async () => {
      const r = await Promise.all(pendentes.map((tipo) => api('/consentimentos', { method: 'POST', body: { tipo } })));
      if (r.every((x) => x.ok)) c.remove(); else ptoast('Não foi possível registrar agora. Tente de novo.');
    };
    document.body.appendChild(c);
  }

  let camStream = null;
  const pararCam = () => { camStream?.getTracks().forEach((t) => t.stop()); camStream = null; const box = $('#camBox'); if (box) box.style.display = 'none'; };
  const carregarJsQr = () => window.jsQR ? Promise.resolve() : new Promise((ok, erro) => { const sc = document.createElement('script'); sc.src = '/js/lib/jsQR.min.js?v=1.4.0'; sc.onload = ok; sc.onerror = erro; document.head.appendChild(sc); });
  async function abrirCamera() {
    const msg = $('#camMsg');
    try {
      await carregarJsQr();
      camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1280 } } });
    } catch (e) { ptoast(e?.name === 'NotAllowedError' ? 'Permita o acesso à câmera para ler o QR.' : 'Câmera indisponível. Use o campo "Sem câmera?".'); return; }
    const video = $('#camVideo'); video.srcObject = camStream; await video.play(); $('#camBox').style.display = '';
    const tela = document.createElement('canvas'); let ocupado = false;
    const varrer = async () => {
      if (!camStream) return;
      if (!ocupado && video.videoWidth) {
        tela.width = video.videoWidth; tela.height = video.videoHeight;
        const cx = tela.getContext('2d', { willReadFrequently: true }); cx.drawImage(video, 0, 0);
        const img = cx.getImageData(0, 0, tela.width, tela.height);
        const achou = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
        if (achou?.data) {
          ocupado = true; if (msg) msg.textContent = 'QR lido. Abrindo o cliente…';
          const r = await api('/empresa/clientes/qrcode/consultar', { method: 'POST', body: { qrcode: achou.data } });
          const id = r.d?.data?.cliente?.id;
          if (r.ok && id) { pararCam(); location.hash = `#cliente/${Number(id)}`; return; }
          if (msg) msg.textContent = erroDe(r.d, 'Código inválido ou expirado.');
          setTimeout(() => { ocupado = false; if (msg) msg.textContent = 'Aponte para o "Meu QR Code" do cliente.'; }, 2000);
        }
      }
      requestAnimationFrame(varrer);
    };
    requestAnimationFrame(varrer);
  }
  document.addEventListener('click', (e) => {
    if (e.target.id === 'abrirCam') abrirCamera();
    if (e.target.id === 'imprimirCartaz') { document.body.classList.add('imprimindo-cartaz'); window.addEventListener('afterprint', () => document.body.classList.remove('imprimindo-cartaz'), { once: true }); window.print(); }
    if (e.target.id === 'fecharCam') pararCam();
  });
  window.addEventListener('hashchange', pararCam);

  setInterval(() => { if (!document.hidden && (S.view === 'ped' || S.view === 'dash')) { limpar('ped', 'pedFeitos'); renderPanel(); } }, 30000);

  (async function iniciar() {
    if (!token()) { location.replace('/app.html#login'); return; }
    const perfil = await api('/empresa/perfil');
    if (!perfil.ok || !perfil.d?.data?.empresa) { location.replace('/dashboard_parceiro.html'); return; }
    S.empresa = perfil.d.data.empresa;
    const rec = await api('/recursos');
    if (rec.ok) S.recursos = { pedidos: Boolean(rec.d?.data?.pedidos), agenda: Boolean(rec.d?.data?.agenda) };
    renderPanel();
    pedirNovoAceite();
  })();
})();
