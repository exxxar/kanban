<template>
    <!-- === МОБИЛЬНАЯ ВЕРСИЯ === -->
    <div v-if="activeView === 'tasks'" class="mobile-view d-md-none">
        <div class="mobile-tabs-wrapper">
            <div class="mobile-tabs">
                <button
                    type="button"
                    v-for="col in columns"
                    :key="col.id"
                    class="mobile-tab"
                    :class="{ 'active': activeColumn === col.id }"
                    @click="openColumn(col)"
                >
                    <span class="tab-title">{{ col.title }}</span>
                    <span class="tab-count">{{ col.tasks?.length || 0 }}</span>
                </button>
            </div>
        </div>

        <div class="mobile-content">
            <template v-if="activeColumnData">
                <KanbanColumn
                    :column="activeColumnData"
                    @open-notification="forwardNotification"
                    @open-sort="$emit('open-sort')"
                    @add-task="forwardAddTask"
                    @add-client="forwardAddClient"
                    @edit-task="forwardEditTask"
                    @edit-client="forwardEditClient"
                />
            </template>
        </div>
    </div>

    <!-- === ДЕСКТОПНАЯ ДОСКА С ВЕРХНИМИ ВКЛАДКАМИ === -->
    <div v-if="activeView === 'tasks'" class="board-wrapper d-none d-md-block">

        <!-- Верхняя панель вкладок -->
        <div class="board-tabs-wrapper" ref="tabsWrapper">
            <div class="board-tabs">
                <button
                    v-for="col in columns"
                    :key="col.id"
                    class="board-tab"
                    :class="{ 'active': activeColumn === col.id }"
                    @click="scrollToColumn(col.id)"
                >
                    <span class="tab-title">{{ col.title }}</span>
                    <span class="tab-count">{{ col.tasks?.length || 0 }}</span>
                </button>
            </div>
        </div>

        <!-- Основная доска -->
        <div class="board-centered" ref="mainBoard">
            <div class="kanban-board">
                <div
                    v-for="column in columns"
                    :key="column.id"
                    :data-column-id="column.id"
                    class="kanban-column-wrapper"
                >
                    <KanbanColumn
                        :column="column"
                        @open-sort="$emit('open-sort')"
                        @open-notification="forwardNotification"
                        @add-task="forwardAddTask"
                        @add-client="forwardAddClient"
                        @edit-task="forwardEditTask"
                        @edit-client="forwardEditClient"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import KanbanColumn from '../KanbanColumn.vue'

export default {
    name: 'BoardColumns',
    components: { KanbanColumn },
    props: {
        activeView: { type: String, required: true },
        columns: { type: Array, default: () => [] },
        activeColumn: { type: [String, Number], default: null },
        activeColumnData: { type: Object, default: null }
    },
    emits: ['update:activeColumn', 'open-notification', 'open-sort', 'add-task', 'add-client', 'edit-task', 'edit-client'],
    methods: {
        openColumn(column) {
            this.$emit('update:activeColumn', column.id);
        },

        scrollToColumn(columnId) {
            this.$emit('update:activeColumn', columnId);

            const targetElement = this.$refs.mainBoard?.querySelector(`[data-column-id="${columnId}"]`);

            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    inline: 'center',
                    block: 'nearest'
                });
            }
        },

        forwardNotification(...args) { this.$emit('open-notification', ...args) },
        forwardAddTask(...args) { this.$emit('add-task', ...args) },
        forwardAddClient(...args) { this.$emit('add-client', ...args) },
        forwardEditTask(...args) { this.$emit('edit-task', ...args) },
        forwardEditClient(...args) { this.$emit('edit-client', ...args) }
    }
}
</script>

<style scoped>
/* === ОБЕРТКА ВСЕЙ ДОСКИ === */
.board-wrapper {
    display: flex;
    flex-direction: column;
    height: 100%; /* Занимает всю доступную высоту родителя */
    overflow: hidden;
}

/* === ВЕРХНЯЯ ПАНЕЛЬ ВКЛАДОК === */
.board-tabs-wrapper {
    flex-shrink: 0; /* Не сжимается */
    overflow-x: auto;
    overflow-y: hidden;
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;

    /* Скрываем скроллбар */
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.board-tabs-wrapper::-webkit-scrollbar {
    display: none;
}

.board-tabs {
    display: inline-flex;
    gap: 10px;
    /* Убираем min-width: 100% - он мешал скроллу */
}

.board-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.2s ease;
    flex-shrink: 0; /* Вкладки не сжимаются */
}

.board-tab:hover {
    background: #e2e8f0;
    color: #334155;
    transform: translateY(-1px);
}

.board-tab.active {
    background: #3b82f6;
    color: #ffffff;
    border-color: #3b82f6;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
}

.tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    background: rgba(0, 0, 0, 0.08);
    border-radius: 11px;
    font-size: 11px;
    font-weight: 700;
}

.board-tab.active .tab-count {
    background: rgba(255, 255, 255, 0.25);
}

/* === ОСНОВНАЯ ДОСКА === */
.board-centered {
    flex: 1; /* Занимает всё оставшееся пространство */
    overflow-x: auto;
    overflow-y: auto; /* Разрешаем вертикальный скролл если нужно */
    padding: 16px;

    /* Плавный скролл */
    scroll-behavior: smooth;

    /* Скрываем скроллбары */
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f1f5f9;
}

/* Стилизуем скроллбар для Chrome/Safari */
.board-centered::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}
.board-centered::-webkit-scrollbar-track {
    background: #f1f5f9;
}
.board-centered::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 4px;
}
.board-centered::-webkit-scrollbar-thumb:hover {
    background-color: #94a3b8;
}

.kanban-board {
    display: flex;
    gap: 16px;
    width: max-content; /* Растягивается по содержимому */
    min-width: 100%; /* Но не меньше ширины контейнера */
}

.kanban-column-wrapper {
    flex-shrink: 0;
    width: 320px; /* Фиксированная ширина колонки */
}

/* === МОБИЛЬНЫЕ СТИЛИ === */
.mobile-tabs-wrapper {
    overflow-x: auto;
    margin-bottom: 12px;
    scrollbar-width: none;
}
.mobile-tabs-wrapper::-webkit-scrollbar { display: none; }
.mobile-tabs {
    display: flex;
    gap: 8px;
    padding: 0 16px 4px;
}
.mobile-tab {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
    transition: all 0.2s;
    flex-shrink: 0;
}
.mobile-tab.active {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
}
</style>
