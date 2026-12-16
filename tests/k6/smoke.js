import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 5,
  duration: '15s',
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800'],
  },
};

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8080';

export default function () {
  const health = http.get(`${BASE}/api.php/v1/health`);
  check(health, {
    'health 200': (r) => r.status === 200,
    'bd conectada': (r) => r.json('bd') === 'conectada',
  });

  const spec = http.get(`${BASE}/api.php/v1/openapi.json`);
  check(spec, {
    'openapi 200': (r) => r.status === 200,
    'openapi 3.0.3': (r) => r.json('openapi') === '3.0.3',
  });

  const loginPage = http.get(`${BASE}/index.php?p=login`);
  check(loginPage, {
    'login SSR 200': (r) => r.status === 200,
    'contiene formulario': (r) => r.body.includes('Iniciar sesión'),
  });

  sleep(0.3);
}
