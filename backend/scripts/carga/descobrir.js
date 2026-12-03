// Teste de carga k6: usuarios abrindo o app, buscando lojas por perto e carregando arquivos estaticos.
// Uso: k6 run -e BASE_URL=https://winvo.up.railway.app -e VUS=15000 scripts/carga/descobrir.js
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8765';
const VUS = Number(__ENV.VUS || 15000);

export const options = {
  stages: [
    { duration: '2m', target: VUS },
    { duration: '5m', target: VUS },
    { duration: '1m', target: 0 },
  ],
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{kind:descobrir}': ['p(95)<500'],
    'http_req_duration{kind:estatico}': ['p(95)<500'],
  },
};

// Sao Paulo e arredores, como no comando app:seed-carga.
const ponto = () => ({ lat: -23.55 + (Math.random() - 0.5) * 0.4, lng: -46.63 + (Math.random() - 0.5) * 0.4 });

export default function () {
  const sorteio = Math.random();

  if (sorteio < 0.6) {
    const { lat, lng } = ponto();
    const raio = [1, 3, 5, 10][Math.floor(Math.random() * 4)];
    const res = http.get(`${BASE}/api/descobrir?lat=${lat.toFixed(4)}&lng=${lng.toFixed(4)}&raio_km=${raio}`, { tags: { kind: 'descobrir' } });
    check(res, { 'descobrir 200': (r) => r.status === 200 });
  } else if (sorteio < 0.75) {
    const res = http.get(`${BASE}/api/categorias`, { tags: { kind: 'api-publica' } });
    check(res, { 'categorias 200': (r) => r.status === 200 });
  } else {
    const res = http.batch([
      ['GET', `${BASE}/explorar.html`, null, { tags: { kind: 'estatico' } }],
      ['GET', `${BASE}/css/tdt-ui.css`, null, { tags: { kind: 'estatico' } }],
      ['GET', `${BASE}/dist/stitch-app.min.js`, null, { tags: { kind: 'estatico' } }],
    ]);
    check(res[0], { 'pagina 200': (r) => r.status === 200 });
  }

  sleep(1 + Math.random() * 3);
}
