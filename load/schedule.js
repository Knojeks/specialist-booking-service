import http from 'k6/http';
import { check } from 'k6';

const baseUrl = __ENV.BASE_URL || 'http://app:8000';
const doctorId = __ENV.DOCTOR_ID || '1';
const date = __ENV.TEST_DATE || '2026-12-09';

export const options = {
    scenarios: {
        schedule: {
            executor: 'constant-arrival-rate',
            rate: Number(__ENV.RATE || 50),
            timeUnit: '1s',
            duration: __ENV.DURATION || '60s',
            preAllocatedVUs: 50,
            maxVUs: 100,
        },
    },

    summaryTrendStats: ['avg', 'min', 'med', 'p(95)', 'p(99)', 'max'],

    thresholds: {
        http_req_duration: ['p(95)<300'],
        http_req_failed: ['rate<0.01'],
        checks: ['rate==1'],
        dropped_iterations: ['count==0'],
    },
};

export default function () {
    const response = http.get(
        `${baseUrl}/doctors/${doctorId}/schedule?date=${date}`,
        {
            timeout: '10s',
            redirects: 0,
        },
    );

    check(response, {
        'Ответ 200': (r) => r.status === 200,
        'Показано расписание нужного врача': (r) =>
            typeof r.body === 'string'
            && r.body.includes(`Нагрузочный врач ${doctorId}`),
    });
}