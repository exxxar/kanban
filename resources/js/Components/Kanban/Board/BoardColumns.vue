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

    <!-- === ДЕСКТОПНАЯ ДОСКА === -->
    <div v-if="activeView === 'tasks'" class="board-wrapper d-none d-md-block">

        <!-- Верхняя панель с dropdown выбора колонок -->
        <div class="board-controls">
            <div class="column-selector" ref="columnSelector">
                <button
                    type="button"
                    class="selector-toggle"
                    @click="toggleSelector"
                >
                    <i class="fa-solid fa-columns"></i>
                    <span>Колонки</span>
                    <span class="selector-count">{{ selectedColumnIds.length }}/{{ columns.length }}</span>
                    <i class="fa-solid fa-chevron-down" :class="{ 'rotated': isSelectorOpen }"></i>
                </button>

                <div v-if="isSelectorOpen" class="selector-dropdown">
                    <div class="selector-header">
                        <span>Отображение колонок</span>
                        <button type="button" class="selector-action" @click="selectAll">Все</button>
                        <button type="button" class="selector-action" @click="deselectAll">Сбросить</button>
                    </div>

                    <div class="selector-list">
                        <label
                            v-for="col in columns"
                            :key="col.id"
                            class="selector-item"
                        >
                            <input
                                type="checkbox"
                                :value="col.id"
                                v-model="selectedColumnIds"
                            >
                            <span class="selector-item-title">{{ col.title }}</span>
                            <span class="selector-item-count">{{ col.tasks?.length || 0 }}</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Основная доска с видимым скроллбаром -->
        <div class="board-centered" ref="mainBoard">
            <div class="kanban-board">
                <div
                    v-for="column in visibleColumns"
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
    data() {
        return {
            isSelectorOpen: false,
            selectedColumnIds: []
        }
    },
    computed: {
        visibleColumns() {
            // Показываем только выбранные колонки
            return this.columns.filter(col => this.selectedColumnIds.includes(col.id))
        }
    },
    watch: {
        // При загрузке колонок выбираем все по умолчанию
        columns: {
            immediate: true,
            handler(newColumns) {
                if (newColumns.length > 0 && this.selectedColumnIds.length === 0) {
                    this.selectedColumnIds = newColumns.map(col => col.id)
                }
            }
        }
    },
    mounted() {
        // Закрываем dropdown при клике вне его
        document.addEventListener('click', this.handleClickOutside)
    },
    beforeUnmount() {
        document.removeEventListener('click', this.handleClickOutside)
    },
    methods: {
        openColumn(column) {
            this.$emit('update:activeColumn', column.id)
        },

        toggleSelector() {
            this.isSelectorOpen = !this.isSelectorOpen
        },

        selectAll() {
            this.selectedColumnIds = this.columns.map(col => col.id)
        },

        deselectAll() {
            this.selectedColumnIds = []
        },

        handleClickOutside(event) {
            if (this.$refs.columnSelector && !this.$refs.columnSelector.contains(event.target)) {
                this.isSelectorOpen = false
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
    /* Используем 100% высоты родителя. Если родитель не имеет высоты,
       сработает min-height. Избегаем жесткого calc(), который ломается при изменении шапки */
    height: 100%;
    min-height: 60vh;
    max-height: calc(100vh - 120px); /* Страховка от выхода за пределы экрана */
    overflow: hidden;
}

/* === ПАНЕЛЬ УПРАВЛЕНИЯ === */
.board-controls {
    flex-shrink: 0;
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    z-index: 10;
}

.column-selector {
    position: relative;
    display: inline-block;
}

.selector-toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    transition: all 0.2s ease;
}

.selector-toggle:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.selector-toggle i:first-child {
    color: #64748b;
}

.selector-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 22px;
    padding: 0 8px;
    background: #3b82f6;
    color: #ffffff;
    border-radius: 11px;
    font-size: 11px;
    font-weight: 700;
}

.selector-toggle .fa-chevron-down {
    font-size: 10px;
    color: #94a3b8;
    transition: transform 0.2s ease;
}

.selector-toggle .fa-chevron-down.rotated {
    transform: rotate(180deg);
}

/* === DROPDOWN === */
.selector-dropdown {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    min-width: 280px;
    max-height: 400px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.selector-header {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 14px;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
}

.selector-header span {
    flex: 1;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
}

.selector-action {
    padding: 4px 10px;
    background: transparent;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: all 0.2s ease;
}

.selector-action:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #334155;
}

.selector-list {
    overflow-y: auto;
    padding: 8px;
    max-height: 340px;
}

.selector-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.15s ease;
}

.selector-item:hover {
    background: #f8fafc;
}

.selector-item input[type="checkbox"] {
    width: 16px;
    height: 16px;
    cursor: pointer;
    accent-color: #3b82f6;
}

.selector-item-title {
    flex: 1;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}

.selector-item-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 24px;
    padding: 0 6px;
    background: #f1f5f9;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
}

/* === ОСНОВНАЯ ДОСКА (ЗДЕСЬ БЫЛИ ИСПРАВЛЕНИЯ) === */
.board-centered {
    flex: 1;
    /* КРИТИЧЕСКИ ВАЖНО для Flexbox: разрешает контейнеру сжиматься и включать скролл */
    min-height: 0;
    min-width: 0;

    overflow: auto; /* Включает скролл по обеим осям при необходимости */
    padding: 16px;

    /* Видимый скроллбар */
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f1f5f9;
}

/* Скроллбар для Chrome/Safari/Edge */
.board-centered::-webkit-scrollbar {
    width: 10px;
    height: 10px;
}

.board-centered::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 5px;
}

.board-centered::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 5px;
    border: 2px solid #f1f5f9;
}

.board-centered::-webkit-scrollbar-thumb:hover {
    background-color: #94a3b8;
}

.kanban-board {
    display: flex;
    flex-wrap: nowrap; /* ЗАПРЕЩАЕМ перенос колонок на новую строку */
    gap: 16px;
    width: max-content; /* Доска растягивается ровно по шине своих колонок */
    /* Убрали min-width: 100%, так как он заставлял доску растягивать родителя */
}

.kanban-column-wrapper {
    /* Жесткая фиксация размера: не расти (0), не сжиматься (0), базовая ширина 320px */
    flex: 0 0 320px;
    display: flex;
    flex-direction: column;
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
