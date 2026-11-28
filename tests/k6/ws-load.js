// k6 WebSocket load test for Kallimna Pro (part 15).
// Opens concurrent WebSocket connections to Reverb, subscribes to a
// conversation channel, and measures message round trips.
//
// Run: k6 run tests/k6/ws-load.js
//
// Honest scope: this measures YOUR machine and environment. Numbers are
// evidence for capacity planning, not a performance promise.

import ws from 'k6/ws';
import { check, sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';

export const options = {
    scenarios: {
        chat_load: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 50 },
                { duration: '1m', target: 200 },
                { duration: '30s', target: 0 },
            ],
        },
    },
};

const messagesReceived = new Counter('messages_received');
const roundTrip = new Trend('message_round_trip_ms');

const REVERB_URL = __ENV.REVERB_URL || 'ws://localhost:8081/app/local-key?protocol=7&client=js&version=8.0.0';
const CHANNEL = __ENV.CHANNEL || 'private-conversations.1';
const TOKEN = __ENV.API_TOKEN || '';

export default function () {
    const res = ws.connect(REVERB_URL, {}, function (socket) {
        socket.on('open', function () {
            socket.send(JSON.stringify({
                event: 'pusher:subscribe',
                data: { auth: TOKEN, channel: CHANNEL },
            }));
        });

        socket.on('message', function (raw) {
            const msg = JSON.parse(raw);
            if (msg.event === 'message.sent') {
                messagesReceived.add(1);
                const payload = JSON.parse(msg.data);
                if (payload.sent_at) {
                    roundTrip.add(Date.now() - payload.sent_at);
                }
            }
        });

        socket.setTimeout(function () {
            socket.close();
        }, 60000);
    });

    check(res, { 'ws handshake ok': (r) => r && r.status === 101 });
    sleep(1);
}
