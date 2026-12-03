
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: null,
    },
    boardUuid: {
        type: String,
        default: null,
    },
    loginUrl: {
        type: String,
        default: '/login',
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(props.loginUrl || route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head :title="boardUuid ? 'Вход для доступа к доске' : 'Вход в систему'"  />

        <div class="auth-page">
            <div class="auth-decoration decoration-one"></div>
            <div class="auth-decoration decoration-two"></div>
            <div class="auth-decoration decoration-three"></div>

            <div class="auth-wrapper pt-5">
                <div class="auth-brand pt-5">
                    <div class="brand-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="3" width="8" height="8" rx="2" fill="currentColor"/>
                            <rect x="13" y="3" width="8" height="8" rx="2" fill="currentColor" opacity=".65"/>
                            <rect x="3" y="13" width="8" height="8" rx="2" fill="currentColor" opacity=".65"/>
                            <rect x="13" y="13" width="8" height="8" rx="2" fill="currentColor"/>
                        </svg>
                    </div>
                    <span>WORKSPACE</span>
                </div>

                <div class="auth-card">
                    <div class="auth-card-header">
                        <div class="auth-eyebrow">
                            <span class="status-dot"></span>
                            БЕЗОПАСНЫЙ ДОСТУП
                        </div>

                        <h1>
                            {{ boardUuid ? 'Добро пожаловать' : 'С возвращением' }}
                        </h1>

                        <p>
                            {{ boardUuid
                            ? 'Войдите в аккаунт, чтобы продолжить работу с доской.'
                            : 'Войдите в систему, чтобы продолжить работу.' }}
                        </p>
                    </div>

                    <div v-if="boardUuid" class="board-notice">
                        <div class="notice-icon">
                            <svg viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="4" width="18" height="16" rx="3" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M9 4V20M15 4V20" stroke="currentColor" stroke-width="1.5"/>
                            </svg>
                        </div>
                        <div>
                            <strong>Закрытая доска</strong>
                            <span>Для доступа необходимо авторизоваться.</span>
                        </div>
                    </div>

                    <div v-if="status" class="auth-success">
                        <span>✓</span>
                        {{ status }}
                    </div>

                    <form @submit.prevent="submit" class="auth-form">
                        <div class="form-group">
                            <label for="email">Электронная почта</label>

                            <div class="input-wrapper" :class="{ 'has-error': form.errors.email }">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="5" width="18" height="14" rx="3" stroke="currentColor" stroke-width="1.7"/>
                                    <path d="M4 7L12 13L20 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                </svg>

                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    placeholder="name@example.com"
                                    autocomplete="username"
                                    autofocus
                                    required
                                />
                            </div>

                            <div v-if="form.errors.email" class="field-error">
                                {{ form.errors.email }}
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="label-row">
                                <label for="password">Пароль</label>

                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="forgot-link"
                                >
                                    Забыли пароль?
                                </Link>
                            </div>

                            <div class="input-wrapper" :class="{ 'has-error': form.errors.password }">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <rect x="4" y="10" width="16" height="11" rx="3" stroke="currentColor" stroke-width="1.7"/>
                                    <path d="M8 10V7a4 4 0 118 0v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                    <circle cx="12" cy="15" r="1.2" fill="currentColor"/>
                                </svg>

                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Введите пароль"
                                    autocomplete="current-password"
                                    required
                                />

                                <button
                                    type="button"
                                    class="password-toggle"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Скрыть пароль' : 'Показать пароль'"
                                >
                                    <svg v-if="!showPassword" viewBox="0 0 24 24" fill="none">
                                        <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7"/>
                                        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/>
                                    </svg>
                                    <svg v-else viewBox="0 0 24 24" fill="none">
                                        <path d="M3 3L21 21M10.6 10.7A2 2 0 0013.4 13.4M9.9 5.8A10 10 0 0112 5.5c6 0 9.5 6.5 9.5 6.5a15 15 0 01-3 3.8M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.5 6.5 9.5 6.5a9.5 9.5 0 004.1-.9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                    </svg>
                                </button>
                            </div>

                            <div v-if="form.errors.password" class="field-error">
                                {{ form.errors.password }}
                            </div>
                        </div>

                        <label class="remember-row">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                name="remember"
                            />
                            <span class="custom-checkbox"></span>
                            <span>Запомнить меня</span>
                        </label>

                        <button
                            type="submit"
                            class="submit-button"
                            :disabled="form.processing"
                        >
                            <span v-if="!form.processing">Войти в систему</span>
                            <span v-else class="loading-content">
                                <span class="spinner"></span>
                                Выполняется вход...
                            </span>

                            <svg v-if="!form.processing" viewBox="0 0 24 24" fill="none">
                                <path d="M5 12H19M12 5L19 12L12 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </form>

                    <div class="auth-footer">
                        <span class="footer-lock">
                            <svg viewBox="0 0 24 24" fill="none">
                                <rect x="5" y="10" width="14" height="11" rx="2.5" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M8 10V7a4 4 0 118 0v3" stroke="currentColor" stroke-width="1.6"/>
                            </svg>
                        </span>
                        Ваши данные защищены и доступны только вам.
                    </div>
                </div>

                <div class="auth-bottom">
                    <span>WORKSPACE</span>
                    <span class="bottom-separator">•</span>
                    <span>Платформа управления проектами</span>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
.auth-page {
    position: fixed;
    inset: 0;
    z-index: 9999;

    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;

    display: flex;
    align-items: center;
    justify-content: center;

    overflow-x: hidden;
    overflow-y: auto;

    padding: 45px 20px;
    box-sizing: border-box;

    background:
        radial-gradient(
            ellipse at 10% 10%,
            rgba(80, 90, 220, .22),
            transparent 40%
        ),
        radial-gradient(
            ellipse at 90% 90%,
            rgba(125, 75, 220, .18),
            transparent 40%
        ),
        linear-gradient(135deg, #15192a 0%, #10131d 55%, #171426 100%);

    color: #f5f6fc;
}

.auth-page *,
.auth-page *::before,
.auth-page *::after {
    box-sizing: border-box;
}
.auth-wrapper {
    width: 100%;
    max-width: 440px;
    position: relative;
    z-index: 2;
}

.auth-brand {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 11px;
    margin-bottom: 27px;
    color: #e7e9ff;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 3px;
}

.brand-icon {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    color: #a5aaff;
}

.brand-icon svg {
    width: 30px;
    height: 30px;
}

.auth-card {
    padding: 38px;
    border: 1px solid rgba(255,255,255,.09);
    border-radius: 23px;
    background: rgba(26, 30, 44, .91);
    box-shadow: 0 25px 80px rgba(0,0,0,.35);
    backdrop-filter: blur(20px);
}

.auth-card-header {
    margin-bottom: 29px;
}

.auth-eyebrow {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 17px;
    color: #9299bb;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #7d8cff;
    box-shadow: 0 0 12px rgba(125,140,255,.7);
}

.auth-card h1 {
    margin: 0 0 10px;
    color: #fff;
    font-size: 29px;
    line-height: 1.25;
    font-weight: 750;
    letter-spacing: -.8px;
}

.auth-card-header p {
    margin: 0;
    color: #9da3b8;
    font-size: 13px;
    line-height: 1.7;
}

.board-notice {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px;
    margin-bottom: 23px;
    border: 1px solid rgba(120,139,255,.2);
    border-radius: 12px;
    background: rgba(105,119,255,.08);
}

.notice-icon {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    border-radius: 10px;
    background: rgba(120,139,255,.15);
    color: #a9b2ff;
}

.notice-icon svg {
    width: 20px;
    height: 20px;
}

.board-notice strong,
.board-notice span {
    display: block;
}

.board-notice strong {
    margin-bottom: 3px;
    color: #e0e4ff;
    font-size: 12px;
}

.board-notice span {
    color: #a5abc4;
    font-size: 11px;
}

.auth-success {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 12px 14px;
    margin-bottom: 20px;
    border: 1px solid rgba(66, 190, 135, .2);
    border-radius: 10px;
    background: rgba(66, 190, 135, .08);
    color: #82e0b2;
    font-size: 12px;
}

.auth-form {
    display: flex;
    flex-direction: column;
    gap: 21px;
}

.form-group label,
.label-row label {
    display: block;
    margin-bottom: 9px;
    color: #dce0f0;
    font-size: 12px;
    font-weight: 650;
}

.label-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.label-row label {
    margin-bottom: 9px;
}

.forgot-link {
    margin-bottom: 9px;
    color: #9da8ff;
    font-size: 11px;
    text-decoration: none;
    transition: color .2s;
}

.forgot-link:hover {
    color: #c4caff;
}

.input-wrapper {
    height: 52px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 14px;
    border: 1px solid #373d52;
    border-radius: 11px;
    background: #171b28;
    transition: border-color .2s, box-shadow .2s;
}

.input-wrapper:focus-within {
    border-color: #818bff;
    background: #171b28;
    box-shadow: 0 0 0 3px rgba(129,139,255,.13);
}

.input-wrapper input::placeholder {
    color: #626a83;
    opacity: 1;
}

.input-wrapper:focus-within {
    border-color: #818bff;
    background: #1a1e2d;
    box-shadow: 0 0 0 3px rgba(129,139,255,.12);
}

.input-wrapper.has-error {
    border-color: #ef737e;
}

.input-wrapper > svg {
    width: 19px;
    height: 19px;
    flex-shrink: 0;
    color: #858ca8;
}

.input-wrapper input {
    flex: 1 1 0;
    width: 0;
    min-width: 0;
    height: 100%;
    padding: 0;
    margin: 0;
    border: none !important;
    outline: none !important;
    background: transparent !important;
    color: #f4f5ff !important;
    font-size: 13px;
    font-family: inherit;
    box-shadow: none !important;
    appearance: none;
    -webkit-appearance: none;
}

.input-wrapper input:focus,
.input-wrapper input:active {
    background: transparent !important;
    color: #f4f5ff !important;
    outline: none !important;
    box-shadow: none !important;
}

.input-wrapper input:-webkit-autofill,
.input-wrapper input:-webkit-autofill:hover,
.input-wrapper input:-webkit-autofill:focus,
.input-wrapper input:-webkit-autofill:active {
    -webkit-text-fill-color: #f4f5ff !important;
    caret-color: #f4f5ff !important;
    -webkit-box-shadow: 0 0 0 1000px #171b28 inset !important;
    box-shadow: 0 0 0 1000px #171b28 inset !important;
    transition: background-color 999999s ease-in-out 0s;
}


.password-toggle {
    display: grid;
    place-items: center;
    padding: 5px;
    border: 0;
    background: transparent;
    color: #858ca8;
    cursor: pointer;
}

.password-toggle:hover {
    color: #c0c6ff;
}

.password-toggle svg {
    width: 19px;
    height: 19px;
}

.field-error {
    margin-top: 7px;
    color: #ff8992;
    font-size: 11px;
}

.remember-row {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #aeb4c9;
    font-size: 12px;
    cursor: pointer;
    width: fit-content;
}

.remember-row input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.custom-checkbox {
    width: 17px;
    height: 17px;
    display: inline-block;
    position: relative;
    flex-shrink: 0;
    border: 1px solid #505873;
    border-radius: 5px;
    background: #171b28;
    transition: .2s;
}

.remember-row input:checked + .custom-checkbox {
    border-color: #818bff;
    background: #737ff0;
}

.remember-row input:checked + .custom-checkbox::after {
    content: '';
    position: absolute;
    left: 5px;
    top: 2px;
    width: 5px;
    height: 9px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.submit-button {
    width: 100%;
    min-height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-top: 2px;
    border: 0;
    border-radius: 11px;
    background: linear-gradient(110deg, #6676ed, #8870e8);
    color: white;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    box-shadow: 0 8px 22px rgba(104,116,237,.22);
    transition: transform .2s, box-shadow .2s, opacity .2s;
}

.submit-button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(104,116,237,.32);
}

.submit-button:disabled {
    opacity: .65;
    cursor: not-allowed;
}

.submit-button svg {
    width: 19px;
    height: 19px;
}

.loading-content {
    display: flex;
    align-items: center;
    gap: 10px;
}

.spinner {
    width: 15px;
    height: 15px;
    border: 2px solid rgba(255,255,255,.35);
    border-top-color: white;
    border-radius: 50%;
    animation: spin .7s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.auth-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 27px;
    padding-top: 21px;
    border-top: 1px solid rgba(255,255,255,.07);
    color: #777f99;
    font-size: 10px;
    text-align: center;
}

.footer-lock svg {
    width: 14px;
    height: 14px;
    display: block;
}

.auth-bottom {
    display: flex;
    justify-content: center;
    gap: 9px;
    margin-top: 24px;
    color: #737991;
    font-size: 10px;
}

.auth-bottom span:first-child {
    color: #a0a7c7;
    font-weight: 800;
    letter-spacing: 1.2px;
}

.bottom-separator {
    color: #565e78;
}

.auth-decoration {
    position: absolute;
    border-radius: 50%;
    filter: blur(2px);
    pointer-events: none;
}

.decoration-one {
    width: 320px;
    height: 320px;
    top: -150px;
    left: -100px;
    border: 1px solid rgba(126,139,255,.12);
    box-shadow: 0 0 100px rgba(91,105,235,.08);
}

.decoration-two {
    width: 450px;
    height: 450px;
    right: -260px;
    bottom: -240px;
    border: 1px solid rgba(160,115,255,.1);
}

.decoration-three {
    width: 7px;
    height: 7px;
    top: 20%;
    right: 18%;
    background: #818bff;
    box-shadow: 0 0 25px 5px rgba(129,139,255,.3);
}

@media (max-width: 520px) {
    .auth-page {
        padding: 25px 14px;
    }

    .auth-card {
        padding: 27px 21px;
        border-radius: 18px;
    }

    .auth-card h1 {
        font-size: 25px;
    }

    .auth-brand {
        margin-bottom: 20px;
    }

    .auth-bottom {
        flex-wrap: wrap;
        font-size: 9px;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }
}
</style>
