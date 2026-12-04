<template>
    <div
        :data-card-id="task.id"
        draggable="true"
        @dragstart="$emit('dragstart', $event, task)"
        @dragover.prevent
        @drop.stop="$emit('drop', $event, task)"
        :class="cardClasses"
        class="kanban-task mb-3 rounded-3"
    >
        <div v-if="isClient" class="card-accent"></div>

        <!-- ШАПКА КАРТОЧКИ -->
        <div class="card-header-custom">
            <div class="drag-handle" title="Перетащите карточку">
                <i class="fa-solid fa-grip-vertical"></i>
            </div>

            <div class="task-number">
                #{{ task.id }}
            </div>

            <!-- Одна кнопка действий -->
            <button
                type="button"
                class="task-menu-button"
                title="Действия с карточкой"
                @click.stop="showActionsModal = true"
                @mousedown.stop
                @dragstart.stop
            >
                <i class="fa-solid fa-ellipsis"></i>
            </button>
        </div>

        <!-- ТЕЛО КАРТОЧКИ -->
        <div class="card-body-custom" @click="handleCardBodyClick">
            <component
                :is="cardComponent"
                :task="task"
                @update:showSubtasks="showSubtasks = $event"
            />

            <div @click.stop>
                <TaskCounters
                    v-if="hasCounters"
                    :task="task"
                    :showSubtasks="showSubtasks"
                    @toggleSubtasks="showSubtasks = !showSubtasks"
                />
            </div>

            <div @click.stop>
                <SubtasksList
                    v-if="showSubtasks && task.subtasks?.length"
                    :subtasks="task.subtasks"
                />
            </div>

            <!-- Связанный клиент обычной задачи -->
            <div
                v-if="!isClient && task.client"
                class="task-linked-client"
                role="button"
                tabindex="0"
                :aria-label="`Открыть карточку клиента: ${linkedClientTitle}`"
                title="Открыть карточку клиента"
                @click.stop="openLinkedClientModal"
                @keydown.enter.stop.prevent="openLinkedClientModal"
                @keydown.space.stop.prevent="openLinkedClientModal"
            >
                <div class="linked-client-icon">
                    <i class="fa-solid fa-building-user"></i>
                </div>

                <div class="linked-client-info">
                    <span class="linked-client-caption">Связанный клиент</span>
                    <strong class="linked-client-name">
                        {{ linkedClientTitle }}
                    </strong>
                    <span
                        v-if="task.client.phone"
                        class="linked-client-phone"
                    >
                        <i class="fa-solid fa-phone"></i>
                        {{ task.client.phone }}
                    </span>
                </div>
            </div>
        </div>

        <!-- МОДАЛЬНОЕ ОКНО ДЕЙСТВИЙ -->
        <Teleport to="body">
            <Transition name="actions-modal">
                <div
                    v-if="showActionsModal"
                    class="task-actions-overlay"
                    @click.self="closeActionsModal"
                >
                    <div
                        class="task-actions-modal"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="task-actions-title"
                        @click.stop
                    >
                        <div class="actions-modal-header">
                            <div>
                                <h3 id="task-actions-title">
                                    Действия с карточкой
                                </h3>
                                <p>
                                    {{ isClient ? 'Клиент' : 'Задача' }} #{{ task.id }}
                                </p>
                            </div>

                            <button
                                type="button"
                                class="actions-close-button"
                                @click="closeActionsModal"
                                aria-label="Закрыть"
                            >
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="actions-modal-body">
                            <!-- Редактирование -->
                            <button
                                type="button"
                                class="task-action-item"
                                @click="performAction(isClient ? 'edit-client' : 'edit-task')"
                            >
                                <span class="action-icon action-edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </span>

                                <span class="action-text">
                                    <strong>
                                        {{ isClient ? 'Редактировать клиента' : 'Редактировать задачу' }}
                                    </strong>
                                    <small>Изменить информацию и параметры</small>
                                </span>

                                <i class="fa-solid fa-chevron-right action-arrow"></i>
                            </button>

                            <!-- Чат -->
                            <button
                                type="button"
                                class="task-action-item"
                                @click="performAction('chat')"
                            >
                                <span class="action-icon action-chat">
                                    <i class="fa-solid fa-comments"></i>
                                </span>

                                <span class="action-text">
                                    <strong>Открыть чат</strong>
                                    <small>Обсуждение и сообщения</small>
                                </span>

                                <i class="fa-solid fa-chevron-right action-arrow"></i>
                            </button>

                            <!-- Дублирование -->
                            <button
                                type="button"
                                class="task-action-item"
                                @click="performAction('duplicate')"
                            >
                                <span class="action-icon action-duplicate">
                                    <i class="fa-solid fa-copy"></i>
                                </span>

                                <span class="action-text">
                                    <strong>Дублировать</strong>
                                    <small>Создать копию карточки</small>
                                </span>

                                <i class="fa-solid fa-chevron-right action-arrow"></i>
                            </button>

                            <div class="actions-divider"></div>

                            <!-- Удаление -->
                            <button
                                type="button"
                                class="task-action-item action-delete"
                                @click="performAction('delete')"
                            >
                                <span class="action-icon">
                                    <i class="fa-solid fa-trash"></i>
                                </span>

                                <span class="action-text">
                                    <strong>Удалить карточку</strong>
                                    <small>Удаление из доски</small>
                                </span>

                                <i class="fa-solid fa-chevron-right action-arrow"></i>
                            </button>
                        </div>

                        <div class="actions-modal-footer">
                            <button
                                type="button"
                                class="actions-cancel-button"
                                @click="closeActionsModal"
                            >
                                Отмена
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>



<script>
import ClientCard from '@/Components/Kanban/Clients/ClientCard.vue';
import TaskCard from '@/Components/Kanban/Tasks/TaskCard.vue';
import TaskCounters from '@/Components/Kanban/Tasks/TaskCounters.vue';
import SubtasksList from '@/Components/Kanban/Tasks/SubtasksList.vue';

export default {
    components: {
        ClientCard,
        TaskCard,
        TaskCounters,
        SubtasksList
    },

    props: {
        task: {
            type: Object,
            required: true
        }
    },

    emits: [
        'dragstart',
        'drop',
        'edit',
        'edit-client',
        'edit-task',
        'duplicate',
        'delete',
        'chat'
    ],

    data() {
        return {
            showSubtasks: false,
            showActionsModal: false
        };
    },

    computed: {
        isClient() {
            return this.task?.kind === 'client'
                || ([0, 2].includes(Number(this.task?.type)) && !!this.task?.client);
        },

        cardComponent() {
            return this.isClient ? 'ClientCard' : 'TaskCard';
        },

        cardClasses() {
            const classes = ['modern-card'];

            if (this.isClient) {
                classes.push('client-card');
            } else if (!this.task.last_viewed_at) {
                classes.push('unviewed-card');
            }

            return classes;
        },

        hasCounters() {
            return (
                (this.task.subtasks?.length > 0) ||
                (this.task.comments_count > 0) ||
                (this.task.messages?.length > 0) ||
                (this.task.attachments?.length > 0)
            );
        },

        linkedClientTitle() {
            const client = this.task?.client || {};

            return client.company_name
                || client.contact_person
                || client.name
                || 'Клиент без названия';
        }
    },

    methods: {
        handleCardBodyClick(event) {
            // Не открываем редактор при нажатии на интерактивные элементы внутри карточки.
            if (event.target.closest(
                'button, a, input, select, textarea, [role="button"], [data-no-card-open]'
            )) {
                return;
            }

            this.openCardEditor();
        },

        openCardEditor() {
            this.$emit(this.isClient ? 'edit-client' : 'edit-task', this.task);
        },

        openLinkedClientModal() {
            if (!this.task?.client) return;

            // Передаём родителю исходную задачу: существующий обработчик
            // откроет ClientCreateModal с task.client и самой задачей.
            this.$emit('edit-client', this.task);
        },

        closeActionsModal() {
            this.showActionsModal = false;
        },

        performAction(action) {
            const eventMap = {
                'edit-client': 'edit-client',
                'edit-task': 'edit-task',
                chat: 'chat',
                duplicate: 'duplicate',
                delete: 'delete'
            };

            const eventName = eventMap[action];

            if (!eventName) return;

            this.closeActionsModal();
            this.$emit(eventName, this.task);
        }
    }
};
</script>


<style scoped>
/* === БАЗОВЫЕ СТИЛИ КАРТОЧКИ === */
.kanban-task {
    background: #ffffff;
    border: 1px solid #e9ecef;
    cursor: grab;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: visible;
}

.kanban-task:hover {
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    border-color: #dee2e6;
}

.kanban-task:active {
    cursor: grabbing;
}

/* === ШАПКА КАРТОЧКИ === */
.card-header-custom {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    border-radius: 0.375rem 0.375rem 0 0;
}

/* Drag handle */
.drag-handle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    color: #adb5bd;
    cursor: grab;
    transition: all 0.2s;
    border-radius: 4px;
    flex-shrink: 0;
}

.drag-handle:hover {
    background: #e9ecef;
    color: #495057;
}

.drag-handle:active {
    cursor: grabbing;
    background: #dee2e6;
}

.drag-handle i {
    font-size: 14px;
}

/* Номер задачи */
.task-number {
    font-size: 12px;
    font-weight: 600;
    color: #6c757d;
    flex-grow: 1;
}

/* Dropdown wrapper */
.task-dropdown-wrapper {
    flex-shrink: 0;
}

/* === ТЕЛО КАРТОЧКИ === */
.card-body-custom {
    padding: 16px;
}

/* === АКЦЕНТ ДЛЯ КЛИЕНТА === */
/* === СВЯЗАННЫЙ КЛИЕНТ В КАРТОЧКЕ ЗАДАЧИ === */
.task-linked-client {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 14px;
    padding: 10px 12px;
    border: 1px solid #dbeafe;
    border-radius: 10px;
    background: #f8fbff;
    cursor: pointer;
    transition: background .18s ease, border-color .18s ease, box-shadow .18s ease;
}

.task-linked-client:hover {
    border-color: #93c5fd;
    background: #eff6ff;
    box-shadow: 0 2px 8px rgba(37, 99, 235, .08);
}

.task-linked-client:focus-visible {
    outline: 2px solid #3b82f6;
    outline-offset: 2px;
}

.linked-client-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    border-radius: 9px;
    background: #e7f1ff;
    color: #2563eb;
    font-size: 14px;
}

.linked-client-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.linked-client-caption {
    color: #8492a6;
    font-size: 10px;
    line-height: 1.3;
}

.linked-client-name {
    overflow: hidden;
    color: #334155;
    font-size: 12px;
    font-weight: 650;
    line-height: 1.4;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.linked-client-phone {
    color: #64748b;
    font-size: 10px;
    line-height: 1.4;
}

.linked-client-phone i {
    margin-right: 4px;
    font-size: 9px;
}

.card-accent {

    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #0d6efd 0%, #0dcaf0 100%);
    border-radius: 0.375rem 0 0 0.375rem;
}

.client-card {
    background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%);
}

.client-card:hover {
    background: linear-gradient(135deg, #f0f4ff 0%, #ffffff 100%);
}

.client-card .card-header-custom {
    background: linear-gradient(135deg, #e7f1ff 0%, #f0f4ff 100%);
}

/* === НЕПРОСМОТРЕННАЯ КАРТОЧКА === */
.unviewed-card {
    background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);
    border-color: #fecaca;
}

.unviewed-card:hover {
    background: linear-gradient(135deg, #fee2e2 0%, #ffffff 100%);
}

.unviewed-card .card-header-custom {
    background: linear-gradient(135deg, #ffe5e5 0%, #fff5f5 100%);
}


/* Кнопка действий */
.task-menu-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border: 1px solid transparent;
    border-radius: 8px;
    background: transparent;
    color: #64748b;
    font-size: 17px;
    cursor: pointer;
    transition: all .2s ease;
}

.task-menu-button:hover {
    background: #e8edf5;
    border-color: #dce3ed;
    color: #334155;
}

/* Затемнение */
.task-actions-overlay {
    position: fixed;
    inset: 0;
    z-index: 11000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 23, 42, .48);
    backdrop-filter: blur(4px);
}

/* Модальное окно */
.task-actions-modal {
    width: 100%;
    max-width: 390px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,.6);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 24px 70px rgba(15,23,42,.22);
}

.actions-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px;
    border-bottom: 1px solid #edf0f4;
}

.actions-modal-header h3 {
    margin: 0;
    color: #1e293b;
    font-size: 15px;
    font-weight: 700;
}

.actions-modal-header p {
    margin: 4px 0 0;
    color: #94a3b8;
    font-size: 11px;
}

.actions-close-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 8px;
    background: #f1f5f9;
    color: #64748b;
    cursor: pointer;
}

.actions-close-button:hover {
    background: #e2e8f0;
    color: #1e293b;
}

.actions-modal-body {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 12px;
}

.task-action-item {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 11px 10px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    text-align: left;
    cursor: pointer;
    transition: background .18s ease;
}

.task-action-item:hover {
    background: #f4f6fa;
}

.action-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 10px;
    background: #f1f5f9;
    color: #64748b;
    font-size: 15px;
}

.action-edit {
    background: #eaf0ff;
    color: #526bc0;
}

.action-chat {
    background: #e5f7f1;
    color: #15966a;
}

.action-duplicate {
    background: #f1eafe;
    color: #8456bd;
}

.action-text {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}

.action-text strong {
    color: #334155;
    font-size: 12px;
    font-weight: 650;
}

.action-text small {
    color: #94a3b8;
    font-size: 10px;
}

.action-arrow {
    color: #c0c8d3;
    font-size: 10px;
}

.actions-divider {
    height: 1px;
    margin: 5px 4px;
    background: #edf0f4;
}

.task-action-item.action-delete .action-icon {
    background: #fff0f0;
    color: #dc5555;
}

.task-action-item.action-delete:hover {
    background: #fff5f5;
}

.task-action-item.action-delete .action-text strong {
    color: #d44949;
}

.actions-modal-footer {
    display: flex;
    justify-content: flex-end;
    padding: 12px 20px;
    border-top: 1px solid #edf0f4;
    background: #fafbfd;
}

.actions-cancel-button {
    padding: 8px 17px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.actions-cancel-button:hover {
    background: #f1f5f9;
}

/* Анимация */
.actions-modal-enter-active,
.actions-modal-leave-active {
    transition: opacity .2s ease;
}

.actions-modal-enter-from,
.actions-modal-leave-to {
    opacity: 0;
}

.actions-modal-enter-active .task-actions-modal,
.actions-modal-leave-active .task-actions-modal {
    transition: transform .2s ease;
}

.actions-modal-enter-from .task-actions-modal,
.actions-modal-leave-to .task-actions-modal {
    transform: translateY(10px) scale(.98);
}

@media (max-width: 480px) {
    .task-actions-overlay {
        align-items: flex-end;
        padding: 0;
    }

    .task-actions-modal {
        max-width: none;
        border-radius: 18px 18px 0 0;
    }
}

</style>
