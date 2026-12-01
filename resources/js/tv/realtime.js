import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// WebSocket (Reverb) com reconexão automática. Se cair, quem chama este módulo
// recebe onStatus(false) e passa a usar polling HTTP como reserva.
export function connect({ api, reverb, channel, onCall, onStatus }) {
    window.Pusher = Pusher;

    const echo = new Echo({
        broadcaster: 'reverb',
        key: reverb.key,
        wsHost: reverb.host,
        wsPort: reverb.port,
        wssPort: reverb.port,
        forceTLS: reverb.scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authorizer: (ch) => ({
            authorize: (socketId, callback) => {
                api.authorize(socketId, ch.name)
                    .then((data) => callback(null, data))
                    .catch((err) => callback(err, null));
            },
        }),
    });

    echo.private(channel).listen('.patient.called', onCall);

    const conn = echo.connector.pusher.connection;
    conn.bind('state_change', ({ current }) => onStatus(current === 'connected'));
    onStatus(conn.state === 'connected');

    return echo;
}
