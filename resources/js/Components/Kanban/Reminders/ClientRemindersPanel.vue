<template>
    <section class="reminders-panel">
        <div v-if="task" class="reminder-create">
            <h4><i class="fa-regular fa-bell"></i> Новое напоминание</h4>
            <div class="reminder-form-grid">
                <label>Когда напомнить<input v-model="form.due_at" type="datetime-local" :min="minDate"/></label>
                <label>Краткая цель<input v-model="form.title" type="text" maxlength="255"
                                          placeholder="Например, согласовать результат"/></label>
                <label class="wide">Что нужно сделать?<textarea v-model="form.goal" rows="2"
                                                                placeholder="Опишите действие, которое нужно выполнить по этой карточке"></textarea></label>
                <label class="wide">Email для напоминаний (через запятую)<input v-model="emailsText" type="text"
                                                                                placeholder="manager@example.com, team@example.com"/></label>
            </div>
            <button class="reminder-primary" :disabled="saving || !canSave" @click="createReminder"><i
                class="fa-solid fa-plus"></i> Создать напоминание
            </button>
            <p v-if="error" class="reminder-error">{{ error }}</p>
        </div>

        <div class="reminders-heading">
            <div>
                <h3>{{ task ? `Напоминания по карточке «${task.title || 'Без названия'}»` : 'Все напоминания' }}</h3>
                <span>{{ sortedReminders.length }} записей</span>
            </div>
            <button v-if="!task" class="reminder-refresh" @click="load"><i class="fa-solid fa-rotate"></i> Обновить
            </button>
        </div>

        <div v-if="loading" class="reminder-empty">Загружаем напоминания…</div>
        <div v-else-if="!sortedReminders.length" class="reminder-empty">
            <i class="fa-regular fa-bell-slash"></i>
            <b>Напоминаний пока нет</b>
            <span>Создайте напоминание непосредственно в любой карточке Kanban.</span>
        </div>
        <div v-else class="reminder-list">
            <article v-for="r in sortedReminders" :key="r.id" class="reminder-card" :class="tone(r)">
                <div class="reminder-card-main">
                    <div class="reminder-card-top">
                        <strong>{{ r.title || 'Напоминание' }}</strong>
                        <span class="reminder-state">{{ stateLabel(r) }}</span>
                    </div>
                    <div class="reminder-client">
                        <i :class="r.client ? 'fa-solid fa-building' : 'fa-regular fa-rectangle-list'"></i>
                        {{
                            r.client?.company_name || r.client?.contact_person || r.task?.title || task?.title || 'Карточка'
                        }}
                        <span v-if="r.client?.phone">· {{ r.client.phone }}</span>
                    </div>
                    <p>{{ r.goal }}</p>
                    <div class="reminder-meta">
                        <span><i class="fa-regular fa-clock"></i> {{ formatDate(r.due_at) }}</span>
                        <span v-if="r.recipients?.length"><i
                            class="fa-regular fa-envelope"></i> {{ r.recipients.join(', ') }}</span>
                    </div>
                    <div v-if="!r.completed_at" class="reminder-countdown">{{ countdown(r) }}</div>
                </div>
                <div class="reminder-actions">
                    <button
                        class="d-flex justify-content-center"
                        v-if="!r.viewed_at" title="Отметить просмотренным" @click="markViewed(r)"><i
                        class="fa-regular fa-eye"></i></button>
                    <button
                        class="d-flex justify-content-center"
                        :title="r.completed_at ? 'Вернуть в активные' : 'Отметить обработанным'"
                            @click="toggleComplete(r)"><i
                        :class="r.completed_at ? 'fa-solid fa-rotate-left' : 'fa-solid fa-check'"></i></button>
                    <button
                        class="d-flex justify-content-center"
                        title="Удалить" @click="remove(r)"><i class="fa-regular fa-trash-can"></i></button>
                </div>
            </article>
        </div>
    </section>
</template>

<script>
import axios from 'axios'

export default {
    name: 'ClientRemindersPanel',
    emits: ['updated'],
    props: {
        boardUuid: {type: String, required: true},
        task: {type: Object, default: null}
    },
    data() {
        return {
            reminders: [], loading: false, saving: false, error: '', emailsText: '',
            form: {title: '', goal: '', due_at: ''}, clock: Date.now(), ticker: null
        }
    },
    computed: {
        minDate() {
            const d = new Date(Date.now() + 60000)
            return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16)
        },
        canSave() {
            return this.form.goal.trim() && this.form.due_at
                && this.emailsText.split(',').map(x => x.trim()).filter(Boolean).length
        },
        sortedReminders() {
            return [...this.reminders].sort((a, b) => {
                if (!!a.completed_at !== !!b.completed_at) return a.completed_at ? 1 : -1
                if (a.completed_at && b.completed_at) return new Date(b.completed_at) - new Date(a.completed_at)
                return new Date(a.due_at) - new Date(b.due_at)
            })
        }
    },
    mounted() {
        this.load()
        this.ticker = setInterval(() => {
            this.clock = Date.now()
        }, 30000)
    },
    beforeUnmount() {
        if (this.ticker) clearInterval(this.ticker)
    },
    methods: {
        async load() {
            this.loading = true
            this.error = ''
            try {
                const params = this.task ? {task_id: this.task.id} : {}
                const {data} = await axios.get(`/api/boards/${this.boardUuid}/reminders`, {params})
                this.reminders = data.reminders || []
            } catch (e) {
                this.error = e.response?.data?.message || 'Не удалось загрузить напоминания'
            } finally {
                this.loading = false
            }
        },
        async createReminder() {
            this.error = ''
            const recipients = this.emailsText.split(',').map(x => x.trim()).filter(Boolean)
            if (recipients.some(x => !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(x))) {
                this.error = 'Проверьте адреса электронной почты'
                return
            }
            this.saving = true
            try {
                const due = new Date(this.form.due_at)
                const due_at = new Date(due.getTime() - due.getTimezoneOffset() * 60000)
                    .toISOString().slice(0, 19).replace('T', ' ')
                const {data} = await axios.post(
                    `/api/boards/${this.boardUuid}/tasks/${this.task.id}/reminders`,
                    {...this.form, due_at, recipients}
                )
                this.reminders.unshift(data.reminder)
                this.$emit('updated')
                this.form = {title: '', goal: '', due_at: ''}
                this.emailsText = ''
            } catch (e) {
                this.error = e.response?.data?.message
                    || Object.values(e.response?.data?.errors || {}).flat().join(' ')
                    || 'Не удалось создать напоминание'
            } finally {
                this.saving = false
            }
        },
        async markViewed(r) {
            try {
                const {data} = await axios.post(`/api/boards/${this.boardUuid}/reminders/${r.id}/view`)
                Object.assign(r, data.reminder)
                this.$emit('updated')
            } catch (e) {
                console.error(e)
            }
        },
        async toggleComplete(r) {
            try {
                const {data} = await axios.post(`/api/boards/${this.boardUuid}/reminders/${r.id}/complete`)
                Object.assign(r, data.reminder)
                this.$emit('updated')
            } catch (e) {
                console.error(e)
            }
        },
        async remove(r) {
            if (!confirm('Удалить напоминание?')) return
            try {
                await axios.delete(`/api/boards/${this.boardUuid}/reminders/${r.id}`)
                this.reminders = this.reminders.filter(x => x.id !== r.id)
                this.$emit('updated')
            } catch (e) {
                alert('Не удалось удалить напоминание')
            }
        },
        tone(r) {
            if (r.completed_at) return 'tone-done'
            const ms = new Date(r.due_at) - this.clock
            if (ms <= 3600000) return 'tone-urgent'
            if (ms <= 86400000) return 'tone-soon'
            return 'tone-normal'
        },
        stateLabel(r) {
            if (r.completed_at) return 'Обработано'
            if (r.email_sent_at) return 'Письмо отправлено'
            if (new Date(r.due_at) < this.clock) return 'Просрочено'
            return 'Активно'
        },
        countdown(r) {
            const ms = new Date(r.due_at) - this.clock
            if (ms < 0) return 'Просрочено на ' + this.duration(-ms)
            return 'До напоминания: ' + this.duration(ms)
        },
        duration(ms) {
            const total = Math.floor(ms / 60000)
            const d = Math.floor(total / 1440)
            const h = Math.floor((total % 1440) / 60)
            const m = total % 60
            return [d ? `${d} д` : null, h ? `${h} ч` : null, `${m} мин`].filter(Boolean).join(' ')
        },
        formatDate(v) {
            return new Date(v).toLocaleString('ru-RU', {dateStyle: 'short', timeStyle: 'short'})
        }
    }
}
</script>

<style scoped>
.reminders-panel {
    display: flex;
    flex-direction: column;
    gap: 18px
}

.reminder-create {
    background: #fff;
    border: 1px solid #e5e9f2;
    border-radius: 14px;
    padding: 18px
}

.reminder-create h4 {
    font-size: 15px;
    margin: 0 0 14px;
    color: #26344a
}

.reminder-form-grid {
    display: grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap: 12px
}

.reminder-form-grid label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 12px;
    font-weight: 650;
    color: #5d687a
}

.reminder-form-grid .wide {
    grid-column: 1/-1
}

.reminder-form-grid input, .reminder-form-grid textarea {
    border: 1px solid #dfe4ed;
    border-radius: 8px;
    padding: 10px;
    font: inherit;
    color: #253047;
    min-width: 0
}

.reminder-primary {
    margin-top: 12px;
    border: 0;
    border-radius: 8px;
    background: #4658d8;
    color: white;
    padding: 10px 14px;
    font-weight: 650
}

.reminder-primary:disabled {
    opacity: .5
}

.reminder-error {
    color: #c0392b;
    margin: 8px 0 0
}

.reminders-heading {
    display: flex;
    justify-content: space-between;
    align-items: center
}

.reminders-heading h3 {
    margin: 0;
    font-size: 17px
}

.reminders-heading span {
    font-size: 12px;
    color: #7a8495
}

.reminder-refresh {
    border: 1px solid #e1e5ed;
    background: white;
    border-radius: 8px;
    padding: 8px 11px
}

.reminder-list {
    display: grid;
    grid-template-columns:repeat(auto-fill, minmax(290px, 1fr));
    gap: 12px
}

.reminder-card {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    border: 1px solid #e2e7ef;
    border-left: 5px solid #aeb8c9;
    border-radius: 12px;
    background: #fff;
    padding: 14px;
    min-width: 0
}

.reminder-card.tone-soon {
    border-left-color: #e4b526;
    background: #fffdf3
}

.reminder-card.tone-urgent {
    border-left-color: #e34d4d;
    background: #fff5f4
}

.reminder-card.tone-done {
    border-left-color: #42a66b;
    background: #f3fbf5;
    opacity: .78
}

.reminder-card-main {
    min-width: 0;
    flex: 1
}

.reminder-card-top {
    display: flex;
    gap: 8px;
    align-items: flex-start;
    justify-content: space-between
}

.reminder-card-top strong {
    font-size: 14px
}

.reminder-state {
    font-size: 10px;
    white-space: nowrap;
    border-radius: 20px;
    padding: 3px 7px;
    background: #edf0f5;
    color: #596579
}

.reminder-client, .reminder-meta {
    font-size: 11px;
    color: #687487;
    margin-top: 8px;
    overflow-wrap: anywhere
}

.reminder-card p {
    font-size: 13px;
    margin: 10px 0 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere
}

.reminder-meta {
    display: flex;
    flex-direction: column;
    gap: 4px
}

.reminder-countdown {
    font-size: 12px;
    font-weight: 700;
    margin-top: 10px;
    color: #536078
}

.tone-soon .reminder-countdown {
    color: #9a7600
}

.tone-urgent .reminder-countdown {
    color: #c12e2e
}

.tone-done .reminder-countdown {
    color: #27804b
}

.reminder-actions {
    display: flex;
    flex-direction: column;
    gap: 5px
}

.reminder-actions button {
    width: 30px;
    height: 30px;
    border: 1px solid #e3e7ee;
    background: #fff;
    border-radius: 7px;
    color: #647087
}

.reminder-empty {
    padding: 35px;
    text-align: center;
    color: #7b8493;
    background: #fff;
    border: 1px dashed #dce2eb;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px
}

.reminder-empty i {
    font-size: 24px
}

@media (max-width: 600px) {
    .reminder-form-grid {
        grid-template-columns:1fr
    }

    .reminder-form-grid .wide {
        grid-column: auto
    }

    .reminder-card {
        padding: 11px
    }
}
</style>
