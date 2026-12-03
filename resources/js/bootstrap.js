
import axios from 'axios';

// ==========================================
// AXIOS
// ==========================================

window.axios = axios;

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Работа с Laravel Session / Sanctum
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

// Не устанавливаем X-CSRF-TOKEN вручную из meta.
// Axios самостоятельно передаёт X-XSRF-TOKEN из cookie.

// ==========================================
// ИНИЦИАЛИЗАЦИЯ CSRF
// ==========================================

// Получаем CSRF-cookie до отправки изменяющих запросов.
window.csrfReady = axios.get('/sanctum/csrf-cookie')
    .then(() => {
        console.info('CSRF cookie successfully initialized');
    })
    .catch((error) => {
        console.error(
            'Failed to initialize CSRF cookie:',
            error.response?.status,
            error.message
        );
    });

// Ждём инициализации перед POST / PUT / PATCH / DELETE.
axios.interceptors.request.use(async (config) => {
    const method = (config.method || 'get').toLowerCase();

    const modifyingMethods = ['post', 'put', 'patch', 'delete'];

    if (modifyingMethods.includes(method)) {
        await window.csrfReady;
    }

    return config;
});

// ==========================================
// PWA INSTALLATION
// ==========================================

let deferredPrompt = null;

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;

    const modalElement = document.getElementById('installPwaModal');

    if (modalElement && window.bootstrap) {
        const modal = new window.bootstrap.Modal(modalElement);
        modal.show();
    }
});

window.installPWA = () => {
    if (!deferredPrompt) return;

    deferredPrompt.prompt();

    deferredPrompt.userChoice.then(() => {
        deferredPrompt = null;

        const modalElement = document.getElementById('installPwaModal');

        if (modalElement && window.bootstrap) {
            const modal = window.bootstrap.Modal.getInstance(modalElement);

            if (modal) {
                modal.hide();
            }
        }
    });
};

// ==========================================
// LARAVEL ECHO (OPTIONAL)
// ==========================================

// import Echo from 'laravel-echo';
// import Pusher from 'pusher-js';

// window.Pusher = Pusher;

// window.Echo = new Echo({
//     broadcaster: 'pusher',
//     key: import.meta.env.VITE_PUSHER_APP_KEY,
//     cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
//     wsHost: import.meta.env.VITE_PUSHER_HOST
//         ? import.meta.env.VITE_PUSHER_HOST
//         : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
//     wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
//     wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
//     forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
//     enabledTransports: ['ws', 'wss'],
// });
