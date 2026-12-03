/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

import axios from 'axios';

window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// ==========================================
// ДОБАВЛЕНА ПОДДЕРЖКА CSRF ТОКЕНА
// ==========================================
// Ищем стандартный тег csrf-token, если его нет — ищем ваш тег token
let token = document.head.querySelector('meta[name="csrf-token"]');
if (!token) {
    token = document.head.querySelector('meta[name="token"]');
}

if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
} else {
    console.error('CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token');
}
// ==========================================

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

// import Echo from 'laravel-echo';

// import Pusher from 'pusher-js';
// window.Pusher = Pusher;

// window.Echo = new Echo({
//     broadcaster: 'pusher',
//     key: import.meta.env.VITE_PUSHER_APP_KEY,
//     cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
//     wsHost: import.meta.env.VITE_PUSHER_HOST ? import.meta.env.VITE_PUSHER_HOST : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
//     wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
//     wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
//     forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
//     enabledTransports: ['ws', 'wss'],
// });

let deferredPrompt = null

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault()
    deferredPrompt = e

    // Показываем кнопку "Установить"
    const modalElement = document.getElementById('installPwaModal')
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement)
        modal.show()
    }
})

window.installPWA = ()=> {
    if (!deferredPrompt) return

    deferredPrompt.prompt()

    deferredPrompt.userChoice.then(() => {
        deferredPrompt = null

        // Закрываем модалку после установки
        const modalElement = document.getElementById('installPwaModal')
        if (modalElement) {
            const modal = bootstrap.Modal.getInstance(modalElement)
            if (modal) {
                modal.hide()
            }
        }
    })
}
