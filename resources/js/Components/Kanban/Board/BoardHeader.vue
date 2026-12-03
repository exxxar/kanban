<template>
        <!-- === ПАНЕЛЬ СВЯЗАННЫХ ДОСОК === -->
        <div v-if="linkedBoards.length > 0" class="linked-boards-panel">
            <div class="linked-boards-scroll">
                <div class="linked-boards-list">
                    <!-- Текущая доска -->
                    <div class="linked-board-item current">
                        <i class="fa-solid fa-table-columns"></i>
                        <span class="linked-board-title">{{ boardTitle || 'Текущая доска' }}</span>
                        <span class="current-badge">Текущая</span>
                    </div>

                    <!-- Связанные доски -->
                    <a
                        v-for="board in linkedBoards"
                        :key="board.url"
                        :href="board.url"
                        class="linked-board-item"
                        :title="board.url"
                    >
                        <i class="fa-solid fa-table-columns"></i>
                        <span class="linked-board-title">{{ board.title || 'Доска' }}</span>
                        <i class="fa-solid fa-arrow-up-right-from-square linked-board-arrow"></i>
                    </a>
                </div>
            </div>
        </div>


        <!-- === ШАПКА ДОСКИ === -->
        <header class="board-header">
            <!-- === ДЕСКТОП ВЕРСИЯ === -->
            <template v-if="!isMobile">
                <div class="board-title-section">
                    <div class="board-icon">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="board-title-wrapper">
                        <h2
                            class="board-title"
                            @dblclick="$emit('action', 'openEditBoardModal')"
                            title="Двойной клик для редактирования"
                        >
                            {{ boardTitle || initialBoard.title }}
                            <i class="fa-solid fa-pen-to-square edit-board-icon"></i>
                        </h2>
                        <div class="board-subtitle">
                            {{ columnsCount }} колонок •
                            {{ totalTasksCount }} задач
                        </div>
                    </div>
                </div>

                <div class="board-actions">
                    <button class="action-btn" @click="$emit('action', 'copyLink')" title="Скопировать ссылку">
                        <i class="fas fa-link"></i>
                    </button>
                    <button class="action-btn" @click="$emit('action', 'openConfigModal')" title="Настройки доски">
                        <i class="fa-solid fa-gear"></i>
                    </button>
                    <button class="action-btn" @click="$emit('action', 'openTokenModal')" title="API токены">
                        <i class="fa-solid fa-key"></i>
                    </button>
                    <button class="action-btn ai-board-action" @click="$emit('action', 'openAIClientImport')" title="AI: создать карточки клиентов" aria-label="AI клиенты">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </button>
                    <button class="action-btn ai-board-action" @click="$emit('action', 'openAITaskImport')" title="AI: создать задачу" aria-label="AI задача"><i class="fa-solid fa-list-check"></i></button>
                    <button class="action-btn" @click="$emit('action', 'openExportModal')" title="Экспорт в Excel">
                        <i class="fas fa-file-export"></i>
                    </button>
                    <div class="action-divider"></div>
                    <button class="action-btn action-btn-primary" @click="$emit('action', 'openColumnModal')" title="Добавить колонку">
                        <i class="fas fa-plus"></i>
                        <span class="btn-label">Колонка</span>
                    </button>
                    <button class="action-btn action-btn-danger" @click="$emit('action', 'showDeleteModal')" title="Удалить доску">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </template>

            <!-- === МОБИЛЬНАЯ ВЕРСИЯ (свёрнутая) === -->
            <template v-else>
                <div class="mobile-header-collapsed">
                    <div class="mobile-header-left">
                        <div class="mobile-board-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="mobile-board-info">
                            <div class="mobile-board-title">
                                {{ boardTitle || initialBoard.title }}
                            </div>
                            <div class="mobile-board-subtitle">
                                {{ columnsCount }} колонок • {{ totalTasksCount }} задач
                            </div>
                        </div>
                    </div>
                    <button
                        class="mobile-menu-toggle"
                        :class="{ active: mobileMenuOpen }"
                        @click.stop="$emit('toggle-mobile-menu')"
                        aria-label="Меню"
                    >
                        <span class="toggle-line"></span>
                        <span class="toggle-line"></span>
                        <span class="toggle-line"></span>
                    </button>
                </div>

                <!-- Полноэкранное выпадающее меню -->
                <Transition name="mobile-menu">
                    <div v-if="mobileMenuOpen" class="mobile-full-menu" @click.stop>
                        <!-- Шапка меню -->
                        <div class="mobile-menu-header">
                            <div class="mobile-menu-header-content">
                                <div class="mobile-menu-icon">
                                    <i class="fas fa-tasks"></i>
                                </div>
                                <div class="mobile-menu-info">
                                    <div class="mobile-menu-title">
                                        {{ boardTitle || initialBoard.title }}
                                    </div>
                                    <div class="mobile-menu-subtitle">
                                        {{ columnsCount }} колонок • {{ totalTasksCount }} задач
                                    </div>
                                </div>
                            </div>
                            <button class="mobile-menu-close" @click="$emit('update:mobileMenuOpen', false)">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <!-- Статистика -->
                        <div class="mobile-menu-stats">
                            <div class="stat-item">
                                <div class="stat-value">{{ columnsCount }}</div>
                                <div class="stat-label">Колонок</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">{{ totalTasksCount }}</div>
                                <div class="stat-label">Задач</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">{{ completedTasksCount }}</div>
                                <div class="stat-label">Готово</div>
                            </div>
                        </div>

                        <!-- Действия -->
                        <div class="mobile-menu-body">
                            <div class="menu-section">
                                <div class="menu-section-title">Действия</div>

                                <button class="mobile-action" @click="runMobileAction('copyLink')">
                                    <div class="mobile-action-icon blue">
                                        <i class="fas fa-link"></i>
                                    </div>
                                    <div class="mobile-action-content">
                                        <div class="mobile-action-title">Скопировать ссылку</div>
                                        <div class="mobile-action-desc">Поделиться доской</div>
                                    </div>
                                </button>

                                <button class="mobile-action" @click="runMobileAction('openConfigModal')">
                                    <div class="mobile-action-icon gray">
                                        <i class="fa-solid fa-gear"></i>
                                    </div>
                                    <div class="mobile-action-content">
                                        <div class="mobile-action-title">Настройки доски</div>
                                        <div class="mobile-action-desc">Поля, категории, вебхуки</div>
                                    </div>
                                </button>

                                <button class="mobile-action" @click="runMobileAction('openTokenModal')">
                                    <div class="mobile-action-icon yellow">
                                        <i class="fa-solid fa-key"></i>
                                    </div>
                                    <div class="mobile-action-content">
                                        <div class="mobile-action-title">API токены</div>
                                        <div class="mobile-action-desc">Интеграции и доступ</div>
                                    </div>
                                </button>

                                <button class="mobile-action" @click="runMobileAction('openAIClientImport')">
                                    <div class="mobile-action-icon blue"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                                    <div class="mobile-action-content"><div class="mobile-action-title">AI создание карточек</div><div class="mobile-action-desc">Из текста, переписки или списка</div></div>
                                </button>

                                <button class="mobile-action" @click="runMobileAction('openAITaskImport')">
                                    <div class="mobile-action-icon blue"><i class="fa-solid fa-list-check"></i></div>
                                    <div class="mobile-action-content"><div class="mobile-action-title">AI создание задачи</div><div class="mobile-action-desc">Создать задачу из описания</div></div>
                                </button>

                                <button class="mobile-action" @click="runMobileAction('openExportModal')">
                                    <div class="mobile-action-icon green">
                                        <i class="fas fa-file-export"></i>
                                    </div>
                                    <div class="mobile-action-content">
                                        <div class="mobile-action-title">Экспорт в Excel</div>
                                        <div class="mobile-action-desc">Скачать данные</div>
                                    </div>
                                </button>
                            </div>

                            <div class="menu-section">
                                <div class="menu-section-title">Управление</div>

                                <button class="mobile-action primary" @click="runMobileAction('openColumnModal')">
                                    <div class="mobile-action-icon primary">
                                        <i class="fas fa-plus"></i>
                                    </div>
                                    <div class="mobile-action-content">
                                        <div class="mobile-action-title">Добавить колонку</div>
                                        <div class="mobile-action-desc">Создать новую колонку</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right mobile-action-arrow"></i>
                                </button>
                            </div>

                            <div class="menu-section danger">
                                <div class="menu-section-title">Опасная зона</div>

                                <button class="mobile-action danger" @click="runMobileAction('showDeleteModal')">
                                    <div class="mobile-action-icon danger">
                                        <i class="fas fa-trash-alt"></i>
                                    </div>
                                    <div class="mobile-action-content">
                                        <div class="mobile-action-title">Удалить доску</div>
                                        <div class="mobile-action-desc">Безвозвратное удаление</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right mobile-action-arrow"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </Transition>

                <!-- Overlay -->
                <Transition name="fade">
                    <div
                        v-if="mobileMenuOpen"
                        class="mobile-menu-overlay"
                        @click="$emit('update:mobileMenuOpen', false)"
                    ></div>
                </Transition>
            </template>
        </header>
</template>

<script>
export default {
  name: 'BoardHeader',
  props: {
    initialBoard: { type: Object, required: true },
    isMobile: { type: Boolean, default: false },
    mobileMenuOpen: { type: Boolean, default: false },
    totalTasksCount: { type: Number, default: 0 },
    boardTitle: { type: String, default: '' },
    columnsCount: { type: Number, default: 0 },
    completedTasksCount: { type: Number, default: 0 },
    linkedBoards: { type: Array, default: () => [] }
  },
  emits: ['action', 'toggle-mobile-menu', 'update:mobileMenuOpen'],
  methods: {
    runMobileAction(action) {
      this.$emit('update:mobileMenuOpen', false)
      this.$emit('action', action)
    }
  }
}
</script>
