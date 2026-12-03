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

    <!-- === ДЕСКТОПНАЯ ДОСКА (ЦЕНТРИРОВАННАЯ) === -->
    <div v-if="activeView === 'tasks'" class="board-scroll-wrapper d-none d-md-block">

        <!-- ВЕРХНИЙ СКРОЛЛБАР (Синхронизированный) -->
        <div
            class="top-scrollbar"
            ref="topScrollbar"
            @scroll="syncScroll('top')"
        >
            <!-- Этот элемент задает ширину зоны прокрутки, равную ширине доски -->
            <div class="top-scrollbar-spacer" :style="{ width: boardWidth }"></div>
        </div>

        <!-- ОСНОВНАЯ ДОСКА (Нижний скролл скрыт через CSS) -->
        <div
            class="board-centered"
            ref="mainBoard"
            @scroll="syncScroll('main')"
        >
            <TransitionGroup
                name="board-columns"
                tag="div"
                class="kanban-board"
                ref="kanbanBoard"
            >
                <KanbanColumn
                    v-for="column in columns"
                    :key="column.id"
                    :column="column"
                    @open-sort="$emit('open-sort')"
                    @open-notification="forwardNotification"
                    @add-task="forwardAddTask"
                    @add-client="forwardAddClient"
                    @edit-task="forwardEditTask"
                    @edit-client="forwardEditClient"
                />
            </TransitionGroup>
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
            boardWidth: '100%',
            isSyncing: false // Флаг для предотвращения бесконечного цикла событий скролла
        }
    },
    mounted() {
        this.updateBoardWidth();
        window.addEventListener('resize', this.updateBoardWidth);
    },
    beforeUnmount() {
        window.removeEventListener('resize', this.updateBoardWidth);
    },
    watch: {
        // Пересчитываем ширину при изменении колонок (добавление/удаление)
        columns: {
            handler() {
                this.$nextTick(() => this.updateBoardWidth());
            },
            deep: true
        }
    },
    updated() {
        // На случай анимаций TransitionGroup, которые меняют ширину
        this.$nextTick(() => this.updateBoardWidth());
    },
    methods: {
        openColumn(column) {
            this.$emit('update:activeColumn', column.id);
        },
        forwardNotification(...args) {
            this.$emit('open-notification', ...args);
        },
        forwardAddTask(...args) {
            this.$emit('add-task', ...args);
        },
        forwardAddClient(...args) {
            this.$emit('add-client', ...args);
        },
        forwardEditTask(...args) {
            this.$emit('edit-task', ...args);
        },
        forwardEditClient(...args) {
            this.$emit('edit-client', ...args);
        },

        // Вычисляет реальную ширину контента доски
        updateBoardWidth() {
            this.$nextTick(() => {
                const board = this.$refs.kanbanBoard;
                if (board) {
                    this.boardWidth = board.scrollWidth + 'px';
                }
            });
        },

        // Синхронизирует прокрутку между верхним и нижним блоком
        syncScroll(source) {
            if (this.isSyncing) return;
            this.isSyncing = true;

            const top = this.$refs.topScrollbar;
            const main = this.$refs.mainBoard;

            if (!top || !main) {
                this.isSyncing = false;
                return;
            }

            if (source === 'top') {
                main.scrollLeft = top.scrollLeft;
            } else {
                top.scrollLeft = main.scrollLeft;
            }

            // Сбрасываем флаг в следующем кадре анимации для плавности
            requestAnimationFrame(() => {
                this.isSyncing = false;
            });
        }
    }
}
</script>

<style scoped>
/* === СТИЛИ ДЛЯ ВЕРХНЕГО СКРОЛЛБАРА === */
.top-scrollbar {
    overflow-x: auto;
    overflow-y: hidden;
    height: 14px;
    margin-bottom: 8px;
    border-radius: 7px;

    /* Стилизация для Firefox */
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f1f5f9;
}

/* Стилизация для Chrome, Safari, Edge */
.top-scrollbar::-webkit-scrollbar {
    height: 8px;
}
.top-scrollbar::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
.top-scrollbar::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 4px;
    border: 2px solid #f1f5f9; /* Создает эффект отступа вокруг ползунка */
}
.top-scrollbar::-webkit-scrollbar-thumb:hover {
    background-color: #94a3b8;
}

.top-scrollbar-spacer {
    height: 1px; /* Невидимый элемент, который задает ширину скролла */
}

/* === СТИЛИ ДЛЯ ОСНОВНОЙ ДОСКИ === */
.board-centered {
    overflow-x: auto;
    overflow-y: hidden; /* Или auto, если нужен вертикальный скролл внутри колонок */

    /* === СКРЫВАЕМ НИЖНИЙ СКРОЛЛБАР === */
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none; /* IE и Edge */
}

/* Скрываем нижний скроллбар для Chrome, Safari, Opera */
.board-centered::-webkit-scrollbar {
    display: none;
}

.kanban-board {
    display: flex;
    gap: 16px;
    padding-bottom: 16px;
    /* Ширина будет определяться контентом (колонками) */
    width: max-content;
}

/* Анимация колонок (оставляем как было, если использовалась) */
.board-columns-move {
    transition: transform 0.3s ease;
}

/* === МОБИЛЬНЫЕ СТИЛИ (без изменений) === */
.mobile-tabs-wrapper {
    overflow-x: auto;
    margin-bottom: 12px;
    scrollbar-width: none;
}
.mobile-tabs-wrapper::-webkit-scrollbar {
    display: none;
}
.mobile-tabs {
    display: flex;
    gap: 8px;
    padding-bottom: 4px;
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
}
.mobile-tab.active {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
}
.tab-count {
    background: rgba(0,0,0,0.1);
    padding: 2px 7px;
    border-radius: 10px;
    font-size: 11px;
}
.mobile-tab.active .tab-count {
    background: rgba(255,255,255,0.2);
}
</style>
