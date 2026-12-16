import http from 'k6/http';
import { check, group, sleep } from 'k6';

export const options = {
  stages: [
    { duration: '10s', target: 10 },
    { duration: '20s', target: 25 },
    { duration: '10s', target: 0 },
  ],
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800', 'p(99)<1500'],
    'http_req_duration{endpoint:health}': ['p(95)<400'],
    'http_req_duration{endpoint:catalogo}': ['p(95)<800'],
  },
};

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8080';
const EMAIL = __ENV.TEST_EMAIL || '';
const PASS = __ENV.TEST_PASS || '';

export default function () {
  group('API pública y salud', () => {
    const h = http.get(`${BASE}/api.php/v1/health`, { tags: { endpoint: 'health' } });
    check(h, { 'health status 200': (r) => r.status === 200 });

    const o = http.get(`${BASE}/api.php/v1/openapi.json`, { tags: { endpoint: 'openapi' } });
    check(o, { 'openapi status 200': (r) => r.status === 200 });
  });

  group('Portal Web SSR login', () => {
    const p = http.get(`${BASE}/index.php?p=login`, { tags: { endpoint: 'login_ssr' } });
    check(p, { 'login page 200': (r) => r.status === 200 });
  });

  if (EMAIL && PASS) {
    group('Flujo autenticado API v1', () => {
      const login = http.post(
        `${BASE}/api.php/v1/auth/login`,
        JSON.stringify({ correo: EMAIL, clave: PASS }),
        { headers: { 'Content-Type': 'application/json' }, tags: { endpoint: 'auth_login' } }
      );
      if (check(login, { 'api login 200': (r) => r.status === 200 })) {
        const cat = http.get(`${BASE}/api.php/v1/materiales?q=a`, { tags: { endpoint: 'catalogo' } });
        check(cat, { 'api catalogo 200': (r) => r.status === 200 });

        const me = http.get(`${BASE}/api.php/v1/auth/me`, { tags: { endpoint: 'auth_me' } });
        check(me, { 'api me 200': (r) => r.status === 200 });
      }
    });
  }

  sleep(0.2);
}
