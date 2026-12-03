<template>
    <section class="access-settings">
        <div class="access-intro">
            <div class="intro-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <div>
                <h4>Управление доступом</h4>
                <p>Закройте доску и выдавайте доступ сотрудникам по email. Для установки пароля отправляется одноразовая ссылка.</p>
            </div>
        </div>

        <div v-if="claimable && !isOwner" class="claim-panel">
            <div class="claim-heading">
                <div class="claim-icon"><i class="fa-solid fa-lock"></i></div>
                <div>
                    <h5>Сохранить доску за собой</h5>
                    <p>Создайте аккаунт или войдите в существующий — доска будет закреплена за вами.</p>
                </div>
            </div>
            <form class="claim-form" @submit.prevent="claimBoard">
                <label>Email
                    <input v-model.trim="claim.email" type="email" autocomplete="email" required placeholder="you@example.com">
                </label>
                <label>Пароль
                    <input v-model="claim.password" type="password" autocomplete="new-password" minlength="8" required placeholder="Не менее 8 символов">
                </label>
                <label>Повторите пароль
                    <input v-model="claim.password_confirmation" type="password" autocomplete="new-password" minlength="8" required placeholder="Повторите пароль">
                </label>
                <button class="primary-btn claim-submit" type="submit" :disabled="busy || !claim.email || !claim.password || claim.password !== claim.password_confirmation">
                    <i class="fa-solid fa-shield-check"></i> {{ busy ? 'Сохраняем…' : 'Сохранить доску за собой' }}
                </button>
            </form>
            <small class="claim-warning">Важно: пока доска открыта и не закреплена, её может сохранить любой, у кого есть ссылка.</small>
        </div>

        <div v-else-if="accessDenied || (ownerId && !isOwner)" class="empty-state">
            Эта доска уже закреплена за владельцем. Для управления доступом войдите в свой аккаунт.
        </div>

        <div v-if="!accessDenied && !claimable && (isOwner || !ownerId)" class="access-switch-row">
            <div>
                <strong>Закрытая доска</strong>
                <small>При открытии ссылки потребуется войти в аккаунт и иметь доступ к этой доске.</small>
            </div>
            <label class="switch">
                <input type="checkbox" v-model="closed" @change="saveClosed">
                <span></span>
            </label>
        </div>

        <div v-if="!accessDenied && !claimable && (isOwner || !ownerId)" class="invite-panel">
            <h5><i class="fa-solid fa-user-plus"></i> Добавить сотрудников</h5>
            <div class="invite-row">
                <input v-model.trim="email" type="email" placeholder="employee@example.com" @keyup.enter="inviteOne">
                <select v-model="role"><option value="admin">Администратор</option><option value="manager">Менеджер</option><option value="viewer">Наблюдатель</option></select>
                <button class="primary-btn" :disabled="!email || busy" @click="inviteOne"><i class="fa-solid fa-paper-plane"></i> Пригласить</button>
            </div>
            <details class="bulk-details">
                <summary>Массовая отправка приглашений</summary>
                <textarea v-model="bulkEmails" rows="3" placeholder="Вставьте email через запятую, пробел или с новой строки"></textarea>
                <div class="bulk-actions"><span>Роль для всех: {{ roleLabel(role) }}</span><button class="secondary-btn" :disabled="!parsedEmails.length || busy" @click="inviteBulk">Отправить {{ parsedEmails.length }} приглашений</button></div>
            </details>
        </div>

        <div v-if="!accessDenied && !claimable && (isOwner || !ownerId)" class="members-heading"><h5>Сотрудники</h5><span>{{ members.length }}</span></div>
        <div v-if="!accessDenied && !claimable && (isOwner || !ownerId) && loading" class="empty-state">Загружаем список сотрудников…</div>
        <div v-else-if="!accessDenied && !claimable && (isOwner || !ownerId) && !members.length" class="empty-state">Пока никому не выдан доступ.</div>
        <div v-else-if="!accessDenied && !claimable && (isOwner || !ownerId)" class="member-list">
            <article v-for="member in members" :key="member.user_id" class="member-card">
                <div class="member-main">
                    <div class="avatar">{{ initials(member.name || member.email) }}</div>
                    <div class="member-info"><strong>{{ member.name || 'Сотрудник' }}</strong><small>{{ member.email }}</small><span class="invite-status" :class="member.invitation_status">{{ invitationStatus(member.invitation_status) }}</span></div>
                    <select :value="member.role" @change="changeRole(member, $event.target.value)">
                        <option value="admin">Администратор</option><option value="manager">Менеджер</option><option value="viewer">Наблюдатель</option>
                    </select>
                    <button class="icon-btn" title="Повторно отправить ключ доступа" @click="resend(member)"><i class="fa-solid fa-key"></i></button>
                    <button class="icon-btn danger" title="Удалить доступ" @click="remove(member)"><i class="fa-solid fa-user-minus"></i></button>
                </div>
                <details class="permissions-details">
                    <summary>Индивидуальные права</summary>
                    <div class="permissions-grid">
                        <label v-for="permission in permissionOptions" :key="permission.key" class="permission-option">
                            <input type="checkbox" :checked="effectivePermissions(member).includes(permission.key)" @change="togglePermission(member, permission.key, $event.target.checked)">
                            {{ permission.label }}
                        </label>
                    </div>
                    <button class="reset-permissions" @click="resetPermissions(member)">Использовать права роли</button>
                </details>
            </article>
        </div>
        <p v-if="message" class="feedback" :class="{ error: isError }">{{ message }}</p>
    </section>
</template>

<script>
import axios from 'axios'

export default {
    name: 'BoardAccessSettings',
    props: { boardUuid: { type: String, required: true } },
    data() {
        return {
            closed: false, members: [], loading: true, busy: false,
            claimable: false, ownerId: null, isOwner: false, accessDenied: false,
            claim: { email: '', password: '', password_confirmation: '' },
            email: '', role: 'manager', bulkEmails: '', message: '', isError: false,
            roles: {},
            permissionOptions: [
                { key: 'view', label: 'Просмотр доски' }, { key: 'create', label: 'Создание' },
                { key: 'update', label: 'Редактирование' }, { key: 'delete', label: 'Удаление' },
                { key: 'manage_members', label: 'Управление сотрудниками' }, { key: 'manage_settings', label: 'Настройки доски' },
            ],
        }
    },
    computed: {
        parsedEmails() { return [...new Set(this.bulkEmails.split(/[\s,;]+/).map(x => x.trim()).filter(Boolean))] },
    },
    mounted() { this.load() },
    methods: {
        url(suffix = '') { return `/api/boards/${this.boardUuid}/access${suffix}` },
        async load() {
            this.loading = true
            try {
                const { data } = await axios.get(this.url())
                this.closed = !!data.closed; this.members = data.members || []; this.roles = data.roles || {};
                this.claimable = !!data.claim_required; this.ownerId = data.owner_id || null; this.isOwner = !!data.is_owner; this.accessDenied = !!data.access_denied
            } catch (e) { this.accessDenied = true; this.notify(e.response?.data?.message || 'Нет прав для управления этой доской', true) }
            finally { this.loading = false }
        },
        async claimBoard() {
            this.busy = true
            try {
                const { data } = await axios.post(`/board/${this.boardUuid}/claim`, this.claim)
                this.notify(data.message || 'Доска закреплена за вами')
                window.location.href = data.redirect_url || `/board/${this.boardUuid}`
            } catch (e) {
                const errors = e.response?.data?.errors
                const firstError = errors ? Object.values(errors).flat()[0] : null
                this.notify(firstError || e.response?.data?.message || 'Не удалось закрепить доску', true)
                if (e.response?.status === 409) await this.load()
            } finally { this.busy = false }
        },
        async saveClosed() {
            try { await axios.put(this.url(), { closed: this.closed }); this.notify(this.closed ? 'Доска закрыта. Теперь доступ есть только у сотрудников.' : 'Доска снова доступна по ссылке.') }
            catch (e) { this.closed = !this.closed; this.notify(e.response?.data?.message || 'Не удалось изменить режим доступа', true) }
        },
        async inviteOne() {
            this.busy = true
            try {
                const { data } = await axios.post(this.url('/members'), { email: this.email, role: this.role })
                if (data.member) this.upsertMember(data.member)
                this.notify(data.message || 'Сотрудник добавлен', !data.mail_sent)
                this.email = ''
            } catch (e) {
                this.notify(e.response?.data?.message || 'Не удалось добавить сотрудника', true)
                await this.load()
            } finally { this.busy = false }
        },
        async inviteBulk() {
            this.busy = true
            try {
                const { data } = await axios.post(this.url('/members/bulk'), { emails: this.parsedEmails, role: this.role })
                const failed = data.mail_failed || 0
                this.notify(`Добавлено: ${data.processed}. Письма отправлены: ${data.mail_sent}. Ошибки отправки: ${failed}.`, failed > 0)
                this.bulkEmails = ''
                await this.load()
            } catch (e) {
                this.notify(e.response?.data?.message || 'Не удалось выполнить массовое добавление', true)
                await this.load()
            } finally { this.busy = false }
        },
        async resend(member) {
            this.busy = true
            try {
                const { data } = await axios.post(this.url('/members'), { email: member.email, role: member.role, permissions: member.permissions })
                if (data.member) this.upsertMember(data.member)
                this.notify(data.message || `Приглашение обработано: ${member.email}`, !data.mail_sent)
            } catch (e) {
                this.notify(e.response?.data?.message || 'Не удалось отправить ссылку', true)
                await this.load()
            } finally { this.busy = false }
        },
        async changeRole(member, role) { await this.updateMember(member, { role }) },
        effectivePermissions(member) { return member.permissions ?? this.roles[member.role] ?? [] },
        async togglePermission(member, key, enabled) {
            const permissions = [...this.effectivePermissions(member)]
            const next = enabled ? [...new Set([...permissions, key])] : permissions.filter(x => x !== key)
            await this.updateMember(member, { permissions: next })
        },
        async resetPermissions(member) { await this.updateMember(member, { permissions: null }) },
        async updateMember(member, payload) {
            try {
                await axios.patch(this.url(`/members/${member.user_id}`), payload)
                const { data } = await axios.get(this.url()); this.members = data.members || []; this.roles = data.roles || this.roles
                this.notify('Права сотрудника обновлены')
            } catch (e) { this.notify(e.response?.data?.message || 'Не удалось обновить права', true); await this.load() }
        },
        async remove(member) {
            if (!window.confirm(`Удалить доступ для ${member.email}?`)) return
            try { await axios.delete(this.url(`/members/${member.user_id}`)); this.members = this.members.filter(x => x.user_id !== member.user_id); this.notify('Доступ сотрудника удалён') }
            catch (e) { this.notify(e.response?.data?.message || 'Не удалось удалить сотрудника', true) }
        },
        upsertMember(member) {
            const index = this.members.findIndex(x => x.user_id === member.user_id)
            if (index === -1) this.members.unshift(member)
            else this.members.splice(index, 1, { ...this.members[index], ...member })
        },
        invitationStatus(status) { return ({ sent: 'Письмо отправлено', failed: 'Письмо не отправлено — доступ сохранён', pending: 'Ожидает отправки' })[status] || 'Доступ выдан' },
        roleLabel(role) { return ({ admin: 'Администратор', manager: 'Менеджер', viewer: 'Наблюдатель' })[role] || role },
        initials(value) { return String(value || '?').split(/[\s@._-]+/).filter(Boolean).slice(0, 2).map(x => x[0].toUpperCase()).join('') },
        notify(text, error = false) { this.message = text; this.isError = error; window.clearTimeout(this._noticeTimer); this._noticeTimer = window.setTimeout(() => this.message = '', 5000) },
    },
    beforeUnmount() { window.clearTimeout(this._noticeTimer) },
}
</script>

<style scoped>
.access-settings {
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-width: 0;
    width: 100%;
    color: var(--bs-body-color, #263247);
}
.access-intro, .claim-panel, .access-switch-row, .invite-panel, .member-card {
    box-sizing: border-box;
    min-width: 0;
    max-width: 100%;
}
.access-intro {
    display: flex; gap: 13px; padding: 15px;
    border: 1px solid #dce5f0; border-radius: 13px; background: #f7faff;
}
.intro-icon, .claim-icon {
    width: 42px; height: 42px; flex: 0 0 42px;
    display: grid; place-items: center; border-radius: 11px;
    background: #e5efff; color: #2864c5; font-size: 18px;
}
.access-intro h4 { font-size: 15px; font-weight: 700; margin: 0 0 4px; }
.access-intro p, .access-switch-row small {
    display: block; color: #718096; font-size: 12px; line-height: 1.5; margin: 0;
}
.claim-panel {
    padding: 17px; border: 1px solid #cfe0fb; border-radius: 13px;
    background: linear-gradient(135deg, #f7faff, #eef5ff);
}
.claim-heading { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
.claim-icon { background: #dceaff; font-size: 17px; }
.claim-heading h5 { font-size: 14px; font-weight: 700; margin: 0 0 4px; }
.claim-heading p { font-size: 12px; color: #718096; margin: 0; line-height: 1.5; }
.claim-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.claim-form label { display: flex; flex-direction: column; gap: 5px; font-size: 11px; font-weight: 600; color: #526176; }
.claim-form input {
    box-sizing: border-box; width: 100%; min-width: 0; border: 1px solid #d5dfec;
    border-radius: 8px; padding: 10px 11px; background: #fff; font-size: 12px; color: #263247;
}
.claim-submit { grid-column: 1 / -1; padding: 11px; }
.claim-warning { display: block; margin-top: 10px; color: #8a6d3b; font-size: 10px; line-height: 1.45; }
.access-switch-row {
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
    padding: 15px; border: 1px solid #e3e9f1; border-radius: 12px;
}
.access-switch-row strong { display: block; font-size: 13px; margin-bottom: 4px; }
.switch { position: relative; width: 44px; height: 25px; flex: 0 0 44px; }
.switch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
.switch span { position: absolute; inset: 0; border-radius: 20px; background: #cbd5e1; cursor: pointer; transition: .2s; }
.switch span:before { content: ''; position: absolute; width: 19px; height: 19px; left: 3px; top: 3px; border-radius: 50%; background: #fff; transition: .2s; }
.switch input:checked + span { background: #2563eb; }
.switch input:checked + span:before { transform: translateX(19px); }
.invite-panel { padding: 15px; border: 1px solid #e3e9f1; border-radius: 12px; }
.invite-panel h5, .members-heading h5 { font-size: 14px; font-weight: 700; margin: 0 0 12px; }
.invite-panel h5 i { color: #2563eb; margin-right: 7px; }
.invite-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(130px, 160px) auto; gap: 8px; }
.invite-row input, .invite-row select, .member-main select, .bulk-details textarea {
    box-sizing: border-box; min-width: 0; max-width: 100%; border: 1px solid #dce3ec;
    border-radius: 8px; padding: 9px 11px; background: #fff; font-size: 12px; color: #263247;
}
.primary-btn, .secondary-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 7px;
    box-sizing: border-box; min-height: 36px; border: 0; border-radius: 8px;
    padding: 9px 12px; font-size: 12px; line-height: 1.25; font-weight: 600;
    white-space: normal; background: #2563eb; color: #fff; cursor: pointer;
}
.primary-btn:disabled, .secondary-btn:disabled { opacity: .5; cursor: not-allowed; }
.bulk-details { margin-top: 12px; font-size: 12px; color: #526176; }
.bulk-details summary, .permissions-details summary { cursor: pointer; font-weight: 600; padding: 5px 0; }
.bulk-details textarea { display: block; width: 100%; margin-top: 8px; resize: vertical; }
.bulk-actions { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 8px; }
.secondary-btn { background: #eaf1ff; color: #2459b5; }
.members-heading { display: flex; align-items: center; justify-content: space-between; }
.members-heading h5 { margin: 0; }
.members-heading span { font-size: 11px; padding: 3px 8px; border-radius: 20px; background: #eef2f7; color: #526176; }
.member-list { display: flex; flex-direction: column; gap: 10px; min-width: 0; }
.member-card { border: 1px solid #e3e9f1; border-radius: 11px; padding: 12px; overflow: hidden; }
.member-main {
    display: grid;
    grid-template-columns: 36px minmax(100px, 1fr) minmax(130px, 165px) 36px 36px;
    align-items: center; gap: 9px; min-width: 0;
}
.avatar {
    width: 34px; height: 34px; display: grid; place-items: center;
    border-radius: 10px; background: #eaf1ff; color: #2459b5; font-size: 11px; font-weight: 700;
}
.member-info { display: flex; flex-direction: column; min-width: 0; }
.member-info strong { font-size: 12px; overflow-wrap: anywhere; }
.member-info small { font-size: 11px; color: #8491a3; overflow-wrap: anywhere; }
.invite-status { font-size: 10px; line-height: 1.35; color: #64748b; margin-top: 3px; overflow-wrap: anywhere; }
.invite-status.sent { color: #16834b; }
.invite-status.failed { color: #c0263d; }
.member-main select { width: 100%; min-height: 34px; padding: 7px 8px; }
.icon-btn {
    display: inline-grid; place-items: center; width: 36px; height: 36px;
    padding: 0; border: 1px solid #e2e8f0; border-radius: 8px;
    background: #fff; color: #526176; cursor: pointer;
}
.icon-btn.danger { color: #dc3545; }
.permissions-details { margin: 9px 0 0 45px; font-size: 11px; color: #64748b; min-width: 0; }
.permissions-grid {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 7px; padding: 8px 0;
}
.permissions-grid .permission-option {
    box-sizing: border-box; display: flex; align-items: center; gap: 9px;
    width: 100%; min-width: 0; min-height: 36px; margin: 0;
    padding: 8px 10px; border: 1px solid #e2e8f0; border-radius: 8px;
    background: #f8fafc; color: #475569; font-size: 11px; line-height: 1.3;
    cursor: pointer; overflow-wrap: anywhere;
}
.permissions-grid .permission-option input[type="checkbox"] {
    -webkit-appearance: checkbox !important; appearance: auto !important;
    display: inline-block !important; position: static !important;
    flex: 0 0 16px !important; width: 16px !important; min-width: 16px !important;
    max-width: 16px !important; height: 16px !important; min-height: 16px !important;
    margin: 0 !important; padding: 0 !important; opacity: 1 !important;
    transform: none !important; accent-color: #2563eb; box-shadow: none !important;
}
.reset-permissions { border: 0; background: none; color: #2563eb; padding: 5px 0; font-size: 11px; cursor: pointer; }
.empty-state { padding: 20px; text-align: center; color: #8793a4; font-size: 12px; border: 1px dashed #dce3ec; border-radius: 10px; }
.feedback { margin: 0; padding: 10px 12px; border-radius: 8px; background: #ecfdf3; color: #16834b; font-size: 12px; }
.feedback.error { background: #fff1f2; color: #c0263d; }

@media (max-width: 700px) {
    .member-main { grid-template-columns: 36px minmax(0, 1fr) 36px 36px; }
    .member-main select { grid-column: 2 / -1; grid-row: 2; }
    .permissions-details { margin-left: 0; }
}
@media (max-width: 600px) {
    .claim-form { grid-template-columns: 1fr; }
    .claim-submit { grid-column: auto; }
    .invite-row { grid-template-columns: 1fr; }
    .permissions-grid { grid-template-columns: 1fr; }
    .bulk-actions { align-items: flex-start; flex-direction: column; }
}
</style>
