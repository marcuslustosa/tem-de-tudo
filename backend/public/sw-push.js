/* global self, clients, caches */

self.addEventListener('push', (event) => {
  const data = event.data ? event.data.json() : {};
  const inner = data.data || {};
  const title = data.title || 'Prime Clube';
  const image = data.image || inner.image || null;
  const options = {
    body: data.body || 'Você recebeu uma nova notificação.',
    icon: data.icon || '/img/icon-192.png?v=pt2',
    badge: data.badge || '/img/icon-96.png?v=pt2',
    data: {
      url: data.url || inner.url || '/index.html',
      empresa_id: data.empresa_id || inner.empresa_id || null,
      tipo: data.tipo || inner.tipo || 'push',
    },
  };

  // Push com imagem: exibe a imagem enviada pela empresa quando houver.
  if (image) {
    options.image = image;
  }

  event.waitUntil(self.registration.showNotification(title, options));
});

// A loja do cliente vive no app novo; a página antiga só continua para agendamento.
const destinoNoApp = (url) => String(url || '/app.html').replace(/^\/detalhe_do_parceiro\.html\?id=(\d+)$/, '/app.html#loja/$1');

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = destinoNoApp(event.notification.data?.url);

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if ('focus' in client) {
          client.focus();
          if ('navigate' in client) {
            return client.navigate(targetUrl).catch(() => clients.openWindow(targetUrl));
          }
          return undefined;
        }
      }

      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }

      return undefined;
    })
  );
});

/* Cache offline. Regras que nao mudam:
   - requisicao com Authorization nunca e guardada nem lida do cache;
   - da API so entram as consultas publicas listadas abaixo;
   - paginas sao as "cascas" estaticas; os dados da pessoa vem sempre da API. */
const VERSAO = 'prime-tela-v4';
const CACHE_ESTATICO = VERSAO + '-estatico';
const CACHE_PAGINAS = VERSAO + '-paginas';
const CACHE_API = VERSAO + '-api';
const OFFLINE = '/offline.html';
// Busca por perto fica de fora de proposito: a URL carrega coordenadas.
const API_PUBLICA = ['/api/categorias', '/api/mapa/config'];
const ESTATICOS = ['/dist/', '/css/', '/fonts/', '/img/', '/js/'];
const LIMITE_POR_CACHE = 120;

async function limitar(nome) {
  const cache = await caches.open(nome);
  const chaves = await cache.keys();
  for (let i = 0; i < chaves.length - LIMITE_POR_CACHE; i += 1) {
    await cache.delete(chaves[i]);
  }
}

async function guardar(nome, req, res) {
  const cache = await caches.open(nome);
  await cache.put(req, res);
  await limitar(nome);
}

async function redePrimeiro(req, nome, esperaMs) {
  try {
    const res = await Promise.race([
      fetch(req),
      new Promise((_, rejeita) => setTimeout(() => rejeita(new Error('lento')), esperaMs)),
    ]);
    if (res.ok) guardar(nome, req, res.clone());
    return res;
  } catch (erro) {
    return (await caches.match(req)) || Response.error();
  }
}

async function velhoEAtualiza(req) {
  const guardado = await caches.match(req);
  const atualiza = fetch(req).then((res) => {
    if (res.ok && res.type === 'basic') guardar(CACHE_ESTATICO, req, res.clone());
    return res;
  }).catch(() => null);
  return guardado || (await atualiza) || Response.error();
}

async function paginaOuOffline(req) {
  try {
    const res = await fetch(req);
    if (res.ok && res.type === 'basic' && (res.headers.get('content-type') || '').includes('text/html')) {
      guardar(CACHE_PAGINAS, req, res.clone());
    }
    return res;
  } catch (erro) {
    return (await caches.match(req)) || (await caches.match(OFFLINE)) || Response.error();
  }
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_ESTATICO).then((cache) => cache.addAll([OFFLINE, '/img/icon-192.png?v=pt2'])).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((chaves) => Promise.all(chaves.filter((c) => !c.startsWith(VERSAO)).map((c) => caches.delete(c))))
      .then(() => clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET' || req.headers.has('Authorization')) return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  if (url.pathname.startsWith('/api/')) {
    if (API_PUBLICA.includes(url.pathname)) event.respondWith(redePrimeiro(req, CACHE_API, 3000));
    return;
  }

  if (req.mode === 'navigate') {
    event.respondWith(paginaOuOffline(req));
    return;
  }

  if (ESTATICOS.some((prefixo) => url.pathname.startsWith(prefixo))) {
    event.respondWith(velhoEAtualiza(req));
  }
});
