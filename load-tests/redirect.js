import http from 'k6/http';
import { check, sleep } from 'k6';

const baseUrl = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const hotCode = __ENV.HOT_CODE || 'abcdefgh';
const codes = (__ENV.SHORT_CODES || hotCode).split(',').map((code) => code.trim()).filter(Boolean);

export const options = {
    scenarios: {
        hot_url: {
            executor: 'ramping-vus',
            startVUs: 1,
            stages: [
                { duration: '10s', target: 3 },
                { duration: '30s', target: 3 },
                { duration: '10s', target: 0 },
            ],
            exec: 'hotUrl',
        },
        many_codes: {
            executor: 'constant-vus',
            vus: 2,
            duration: '1m',
            exec: 'manyCodes',
            startTime: '30s',
        },
        cold_misses: {
            executor: 'constant-vus',
            vus: 1,
            duration: '1m',
            exec: 'coldMisses',
            startTime: '30s',
        },
    },
};

function checkRedirect(response, expectedStatus, label) {
    check(response, {
        [`${label} status is ${expectedStatus}`]: (result) => result.status === expectedStatus,
    });
}

export function hotUrl() {
    const response = http.get(`${baseUrl}/${hotCode}`, { redirects: 0 });
    checkRedirect(response, 302, 'hot URL');
}

export function manyCodes() {
    const code = codes[__ITER % codes.length];
    const response = http.get(`${baseUrl}/${code}`, { redirects: 0 });
    checkRedirect(response, 302, 'known code');
}

export function coldMisses() {
    const code = `x${__VU.toString(36).padStart(3, '0')}${__ITER.toString(36).padStart(4, '0')}`;
    const response = http.get(`${baseUrl}/${code}`, { redirects: 0 });
    checkRedirect(response, 404, 'unknown code');
    sleep(1);
}
