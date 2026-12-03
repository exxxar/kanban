<template>
    <div class="board-container" data-board-root>

        <BoardHeader
            :initial-board="initialBoard"
            :is-mobile="isMobile"
            v-model:mobile-menu-open="mobileMenuOpen"
            :total-tasks-count="totalTasksCount"
            :completed-tasks-count="completedTasksCount"
            :board-title="store.board?.title || initialBoard.title"
            :columns-count="store.filteredColumns?.length || 0"
            :linked-boards="linkedBoards"
            @toggle-mobile-menu="toggleMobileMenu"
            @action="handleBoardAction"
        />

        <BoardViewSwitcher
            v-model:active-view="activeView"
            v-model:mobile-view-menu-open="mobileViewMenuOpen"
            :task-count="totalTasksCount - clientTasks.length"
            :client-count="clientTasks.length"
            :unviewed-reminders-count="unviewedRemindersCount"
            :view-menu-items="viewMenuItems"
            :active-view-label="activeViewLabel"
            @select-view="selectBoardView"
            @ai-client="openAIClientImport"
            @ai-task="openAITaskImport"
        />

        <ClientDirectory
            v-if="activeView === 'clients'"
            :filtered-client-tasks="filteredClientTasks"
            :client-tasks="clientTasks"
            :client-search="clientSearch"
            :client-column-filter="clientColumnFilter"
            :client-source-filter="clientSourceFilter"
            :client-sources="clientSources"
            :columns="store.columns"
            :client-directory-loading="clientDirectoryLoading"
            :client-directory-error="clientDirectoryError"
            :default-client-column-id="defaultClientColumnId"
            @update:client-search="clientSearch = $event"
            @update:client-column-filter="clientColumnFilter = $event"
            @update:client-source-filter="clientSourceFilter = $event"
            @add-client="openClientModal"
            @retry="loadClientDirectory"
            @edit-client="openEditClientModal"
        />

        <NotesPanel v-if="activeView === 'notes'" :board-uuid="initialBoard.uuid"/>
        <ClientRemindersPanel v-if="activeView === 'reminders'" :board-uuid="initialBoard.uuid"
                              @updated="loadReminderAlerts"/>
        <ClientFinancialStatsPanel v-if="activeView === 'stats'" :board-uuid="initialBoard.uuid"/>

        <AIClientImportModal
            v-if="showAIClientImport"
            :board-uuid="initialBoard.uuid"
            :columns="store.columns"
            @close="showAIClientImport = false"
            @created="onClientCreated"
        />
        <AITaskCreateModal
            v-if="showAITaskImport"
            :board-uuid="initialBoard.uuid"
            :columns="store.columns"
            @close="showAITaskImport = false"
            @created="onTaskCreated"
        />

        <BoardColumns
            :active-view="activeView"
            :columns="store.filteredColumns"
            v-model:active-column="activeColumn"
            :active-column-data="getActiveColumn"
            @open-notification="openNotificationModal"
            @open-sort="showSortModal = true"
            @add-task="openTaskModal"
            @add-client="openClientModal"
            @edit-task="openTaskModalForced"
            @edit-client="openClientModalForced"
        />

        <!-- === МОДАЛКА СОЗДАНИЯ/РЕДАКТИРОВАНИЯ КЛИЕНТА === -->
        <ClientCreateModal
            v-if="showClientModal"
            :board-uuid="initialBoard.uuid"
            :columns="initialBoard.columns"
            :prefilled-column-id="clientPrefilledColumnId"
            :is-edit="isEditClient"
            :client="editingClient"
            :task="editingClientTask"
            @close="closeClientModal"
            @open-new-task="handleOpenNewTaskForClient"
            @open-task="handleOpenExistingTask"
            @created="onClientCreated"
            @updated="onClientUpdated"
            @reminders-updated="loadReminderAlerts"
        />

        <!-- === МОДАЛЬНЫЕ ОКНА === -->

        <!-- Редактирование названия доски -->
        <div v-if="showEditBoardModal" class="modal-overlay" @click.self="closeEditBoardModal">
            <div class="modal-window">
                <div class="modal-header">
                    <h5 class="modal-title-text">Редактировать название доски</h5>
                    <button class="modal-close" @click="closeEditBoardModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <input
                        v-model="localBoardTitle"
                        class="modal-input"
                        @keyup.enter="saveBoardTitle"
                        @keyup.esc="closeEditBoardModal"
                        autofocus
                        placeholder="Введите название доски..."
                        ref="boardTitleInput"
                    >
                </div>
                <div class="modal-footer">
                    <button class="modal-btn modal-btn-cancel" @click="closeEditBoardModal">
                        Отмена
                    </button>
                    <button class="modal-btn modal-btn-save" @click="saveBoardTitle">
                        <i class="fa-solid fa-check me-1"></i>
                        Сохранить
                    </button>
                </div>
            </div>
        </div>

        <TaskModal
            v-if="showTaskModal"
            :task="editingTask"
            :column-id="currentColumnId"
            :board-uuid="initialBoard.uuid"
            :prefilled-client-id="prefilledTaskClientId"
            :prefilled-client-name="prefilledTaskClientName"
            @close="closeTaskModal"
            @save="saveTask"
            @reminders-updated="loadReminderAlerts"
        />

        <BoardSettings
            v-if="showConfigModal"
            @close="closeConfigModal"
            @save="saveSettings"
        />

        <ColumnModal
            v-if="showColumnModal"
            @close="closeColumnModal"
            @save="addColumn"
        />

        <ConfirmModal
            v-model:show="showDeleteModal"
            title="Удалить доску?"
            description="Это действие удалит все колонки и карточки."
            @accept="clearBoard"
            @reject="showDeleteModal = false"
        />

        <ColumnSortModal
            :show="showSortModal"
            :columns="store.filteredColumns"
            @close="showSortModal = false"
            @save="applySort"
        />

        <ColumnNotificationsModal
            :show="showNotifications"
            :column="selectedColumn"
            @close="showNotifications = false"
            @save="saveNotifications"
        />

        <ConfirmModal
            v-model:show="showExportModal"
            title="Выгрузить данные в эксель?"
            description="Сейчас вас направит на страницу выгрузки данных в файле эксель."
            @accept="exportData"
            @reject="showExportModal = false"
        />

        <TokenModal
            v-if="showTokenModal"
            @close="showTokenModal = false"
        />
    </div>
</template>

<script>
import {useKanbanStore} from '@/stores/kanban/useKanbanStore.js'
import TaskModal from './TaskModal.vue'
import ColumnModal from './ColumnModal.vue'
import ConfirmModal from "@/Components/Kanban/ConfirmModal.vue"
import ColumnSortModal from "@/Components/Kanban/ColumnSortModal.vue"
import ColumnNotificationsModal from "@/Components/Kanban/ColumnNotificationsModal.vue"
import TokenModal from '@/Components/Kanban/TokenModal.vue'
import KanbanTask from './KanbanTask.vue'
import BoardSettings from "@/Components/Kanban/BoardSettingsModal.vue"
import ClientCreateModal from '@/Components/Kanban/Clients/ClientCreateModal.vue'
import AIClientImportModal from '@/Components/Kanban/Clients/AIClientImportModal.vue'
import AITaskCreateModal from '@/Components/Kanban/Tasks/AITaskCreateModal.vue'
import NotesPanel from '@/Components/Kanban/Notes/NotesPanel.vue'
import ClientRemindersPanel from '@/Components/Kanban/Reminders/ClientRemindersPanel.vue'
import ClientFinancialStatsPanel from '@/Components/Kanban/Clients/ClientFinancialStatsPanel.vue'
import axios from 'axios'

import BoardHeader from './Board/BoardHeader.vue'
import BoardViewSwitcher from './Board/BoardViewSwitcher.vue'
import ClientDirectory from './Board/ClientDirectory.vue'
import BoardColumns from './Board/BoardColumns.vue'

export default {
    components: {
        BoardSettings,
        ClientCreateModal,
        AIClientImportModal,
        AITaskCreateModal,
        BoardHeader,
        BoardViewSwitcher,
        ClientDirectory,
        BoardColumns,
        NotesPanel,
        ClientRemindersPanel,
        ClientFinancialStatsPanel,
        ColumnNotificationsModal,
        TaskModal,
        ColumnModal,
        ConfirmModal,
        TokenModal,
        KanbanTask,
        ColumnSortModal
    },
    props: {initialBoard: Object},

    data() {
        return {

            mobileMenuOpen: false,
            isMobile: false,
            prefilledTaskClientId: null,
            prefilledTaskClientName: null,
            selectedColumn: null,
            showNotifications: false,
            activeColumn: 0,
            showSortModal: false,
            showTokenModal: false,
            showDeleteModal: false,
            showExportModal: false,
            showTaskModal: false,
            showConfigModal: false,
            showColumnModal: false,
            showEditBoardModal: false,
            editingTask: null,
            currentColumnId: null,
            store: useKanbanStore(),

            // === КЛИЕНТЫ ===
            showClientModal: false,
            showAIClientImport: false,
            showAITaskImport: false,
            activeView: 'tasks',
            mobileViewMenuOpen: false,
            clientSearch: '',
            clientDirectoryTasks: [],
            clientDirectoryLoading: false,
            clientDirectoryLoaded: false,
            clientDirectoryError: '',
            clientColumnFilter: 'all',
            clientSourceFilter: 'all',
            reminderAlerts: [],
            isEditClient: false,
            clientPrefilledColumnId: null,
            editingClient: null,
            editingClientTask: null,

            localBoardTitle: this.initialBoard.title,

            linkedBoards: [] // ← Локальное состояние для связанных досок
        }
    },

    computed: {
        completedTasksCount() {
            // Подсчёт завершённых задач — адаптируй под свою логику
            return this.store.board?.columns?.reduce((sum, col) => {
                return sum + (col.tasks?.filter(t => t.status === 'done').length || 0)
            }, 0) || 0
        },
        getActiveColumn() {
            return this.store.columns.find(c => c.id === this.activeColumn)
        },
        totalTasksCount() {
            return this.store.columns.reduce((sum, col) => sum + (col.tasks?.length || 0), 0)
        },
        activeViewLabel() {
            return ({
                tasks: 'Задачи',
                clients: 'Клиенты',
                notes: 'Заметки',
                reminders: 'Напоминания',
                stats: 'Статистика'
            })[this.activeView] || 'Разделы'
        },
        viewMenuItems() {
            return [{id: 'tasks', label: 'Задачи', icon: 'fa-solid fa-list-check'}, {
                id: 'clients',
                label: 'Клиенты',
                icon: 'fa-solid fa-building-user'
            }, {id: 'notes', label: 'Заметки', icon: 'fa-regular fa-note-sticky'}, {
                id: 'reminders',
                label: 'Напоминания',
                icon: 'fa-regular fa-bell'
            }, {id: 'stats', label: 'Статистика', icon: 'fa-solid fa-chart-pie'}]
        },
        unviewedRemindersCount() {
            return this.reminderAlerts.filter(r => !r.viewed_at && !r.completed_at).length
        },
        // Каталог клиентов загружается отдельным API-запросом и не зависит
        // от пагинации задач Kanban.
        clientTasks() {
            return this.clientDirectoryTasks
        },
        defaultClientColumnId() {
            // По умолчанию новая карточка попадает на первый этап воронки.
            return this.store.columns[0]?.id ?? null
        },
        clientSources() {
            return [...new Set(this.clientTasks.map(t => t.client?.source).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'ru'))
        },
        filteredClientTasks() {
            const q = this.clientSearch.trim().toLocaleLowerCase('ru')
            return this.clientTasks.filter(task => {
                const c = task.client || {}
                const haystack = [task.title, c.company_name, c.contact_person, c.phone, c.email, c.address, c.source, c.deal_comment].filter(Boolean).join(' ').toLocaleLowerCase('ru')
                return (!q || haystack.includes(q)) && (this.clientColumnFilter === 'all' || String(task.column_id) === this.clientColumnFilter) && (this.clientSourceFilter === 'all' || c.source === this.clientSourceFilter)
            })
        },
    },

    mounted() {
        this.store.columns = this.initialBoard.columns
        this.store.board = this.initialBoard
        this.loadReminderAlerts()
        this.loadClientDirectory()

        this.linkedBoards = this.initialBoard.config?.linked_boards || []

        this.$nextTick(() => {
            this.activeColumn = this.store.columns[0]?.id || null
        })

        window.addEventListener('select-new-tab', () => {
            this.activeColumn = this.store.columns[0]?.id || null
        })

        this.checkMobile()
        window.addEventListener('resize', this.checkMobile)
        document.addEventListener('click', (e) => {
            if (this.mobileMenuOpen && !e.target.closest('.mobile-full-menu') && !e.target.closest('.mobile-menu-toggle')) {
                this.mobileMenuOpen = false
                document.body.style.overflow = ''
            }
        })
    },

    methods: {


        handleOpenNewTaskForClient(clientId) {
            const clientName = this.editingClient?.company_name || '';

            this.closeClientModal();

            this.prefilledTaskClientId = clientId;
            this.prefilledTaskClientName = clientName;
            this.currentColumnId = this.clientPrefilledColumnId || this.defaultClientColumnId;
            this.editingTask = null;
            this.showTaskModal = true;
        },

        handleOpenExistingTask(payload) {
            const task = payload?.task
                ?? payload?.data?.task
                ?? payload

            if (!task?.id) {
                console.error('Не удалось открыть задачу клиента. Некорректные данные:', payload)
                this.showToast('Не удалось открыть задачу')
                return
            }

            this.closeClientModal()

            this.editingTask = { ...task }
            this.currentColumnId = task.column_id
                ?? task.column?.id
                ?? null

            this.prefilledTaskClientId = null
            this.showTaskModal = true
        },

        closeTaskModal() {
            this.showTaskModal = false;
            this.editingTask = null;
            this.prefilledTaskClientId = null; // Очищаем после закрытия
        },

        selectBoardView(view) {
            this.activeView = view
            this.mobileViewMenuOpen = false
            if (view === 'clients' && !this.clientDirectoryLoaded) this.loadClientDirectory()
        },

        async loadClientDirectory() {
            if (this.clientDirectoryLoading) return
            this.clientDirectoryLoading = true
            this.clientDirectoryError = ''
            try {
                const all = []
                let page = 1
                let lastPage = 1
                do {
                    const {data} = await axios.get(`/api/boards/${this.initialBoard.uuid}/clients`, {
                        params: {page, per_page: 200}
                    })
                    const rows = data.clients || data.data || []
                    all.push(...rows)
                    lastPage = Number(data.pagination?.last_page || data.meta?.last_page || 1)
                    page += 1
                } while (page <= lastPage)

                // Клиент определяется по связанной записи clients, а не по tasks.type:
                // в базе встречаются клиентские карточки с type = 0.
                // В каталоге показываем одного клиента один раз, хотя у него может быть много задач.
                const byClient = new Map()
                all
                    .filter(task => task?.client && typeof task.client === 'object' && task.client.id)
                    .forEach(task => {
                        const normalized = {
                            ...task,
                            column_id: task.column_id ?? task.column?.id ?? null,
                            column_title: task.column_title || task.column?.title || this.columnTitle(task.column_id)
                        }
                        const clientKey = String(task.client.id)
                        const previous = byClient.get(clientKey)
                        // Сохраняем наиболее свежую задачу как представителя клиента в каталоге.
                        if (!previous || new Date(normalized.updated_at || normalized.created_at || 0) >= new Date(previous.updated_at || previous.created_at || 0)) {
                            byClient.set(clientKey, normalized)
                        }
                    })
                this.clientDirectoryTasks = [...byClient.values()]
                this.clientDirectoryLoaded = true
            } catch (error) {
                console.error('Не удалось загрузить каталог клиентов', error)
                this.clientDirectoryError = error.response?.data?.message || 'Не удалось загрузить клиентов. Проверьте API-маршрут /api/boards/{uuid}/clients.'
            } finally {
                this.clientDirectoryLoading = false
            }
        },

        upsertClientDirectoryTask(task) {
            // В каталоге одна запись на клиента, а не одна запись на каждую его задачу.
            if (!task?.id || !task.client || typeof task.client !== 'object' || !task.client.id) return
            const normalized = {
                ...task,
                column_id: task.column_id ?? task.column?.id ?? null,
                column_title: task.column_title || task.column?.title || this.columnTitle(task.column_id)
            }
            const clientId = String(normalized.client.id)
            const existingIndex = this.clientDirectoryTasks.findIndex(item => String(item.client?.id) === clientId)
            if (existingIndex >= 0) this.clientDirectoryTasks.splice(existingIndex, 1, normalized)
            else this.clientDirectoryTasks.unshift(normalized)
        },
        normalizeTaskResponse(payload) {
            return payload?.task || payload?.data?.task || payload?.data || payload
        },
        async loadReminderAlerts() {
            try {
                const {data} = await axios.get(`/api/boards/${this.initialBoard.uuid}/reminders`);
                this.reminderAlerts = data.reminders || []
            } catch (e) {
                console.warn('Не удалось загрузить напоминания', e)
            }
        },
        // === AI ИМПОРТ КЛИЕНТОВ ===
        openAIClientImport() {
            this.showAIClientImport = true
        },
        openAITaskImport() {
            this.showAITaskImport = true
        },
        columnTitle(id) {
            return this.store.columns.find(c => String(c.id) === String(id))?.title || 'Без колонки'
        },
        onTaskCreated(payload) {
            const task = this.normalizeTaskResponse(payload);
            if (!task?.id) {
                this.store.fetchBoard?.(this.initialBoard.uuid);
                return
            }
            const col = this.store.columns.find(c => String(c.id) === String(task.column_id));
            if (col) {
                if (!col.tasks) col.tasks = [];
                const i = col.tasks.findIndex(t => String(t.id) === String(task.id));
                if (i >= 0) col.tasks.splice(i, 1, task); else {
                    col.tasks.unshift(task);
                    col.tasks_count = (col.tasks_count || 0) + 1
                }
            }
            this.showToast('Задача создана')
        },

        // === КЛИЕНТЫ ===
        openClientModalForced(columnId, task) {

            console.log("task", task)
            this.isEditClient = true
            this.editingClient = task.client
            this.editingClientTask = task


            if (task && !task.last_viewed_at) {
                this.store.markTaskViewed(task.id)
            }

            this.clientPrefilledColumnId = columnId
            this.showClientModal = true

        },
        // Открытие модалки СОЗДАНИЯ клиента
        openClientModal(columnId) {
            this.isEditClient = false
            this.editingClient = null
            this.editingClientTask = null
            this.clientPrefilledColumnId = columnId
            this.showClientModal = true
        },

        // Открытие модалки РЕДАКТИРОВАНИЯ клиента
        openEditClientModal(task) {
            if (!task || !task.client) {
                console.warn('Попытка отредактировать задачу без клиента')
                return
            }

            this.isEditClient = true
            this.editingClient = task.client  // ← Данные клиента
            this.editingClientTask = task     // ← Сама задача
            this.clientPrefilledColumnId = task.column_id
            this.showClientModal = true
        },
        closeClientModal() {
            this.showClientModal = false
            this.isEditClient = false
            this.editingClient = null
            this.editingClientTask = null
            this.clientPrefilledColumnId = null
        },

        // Обработка создания клиента
        onClientCreated(payload) {
            // API создания возвращает {success:true, task:{...}}, а не саму задачу.
            const newTask = this.normalizeTaskResponse(payload)
            if (!newTask?.id) {
                console.error('API не вернул созданную задачу клиента', payload)
                this.showToast('Клиент создан, но не удалось обновить список. Обновите страницу.')
                return
            }
            const targetColumnId = newTask.column_id ?? this.clientPrefilledColumnId ?? this.defaultClientColumnId
            const column = this.store.columns.find(c => String(c.id) === String(targetColumnId))
            if (column) {
                if (!column.tasks) column.tasks = []
                const existing = column.tasks.findIndex(t => String(t.id) === String(newTask.id))
                if (existing >= 0) column.tasks.splice(existing, 1, newTask)
                else {
                    column.tasks.unshift(newTask);
                    column.tasks_count = (column.tasks_count || 0) + 1
                }
            } else {
                // Если сервер вернул колонку, которой ещё нет в локальном состоянии, обновляем доску.
                this.store.loadBoard?.(this.initialBoard.uuid)
            }
            this.upsertClientDirectoryTask(newTask)
            this.showToast('Клиент создан')
        },

        // Обработка обновления клиента
        onClientUpdated(payload) {
            const updatedTask = this.normalizeTaskResponse(payload)
            if (!updatedTask?.id) return
            // Находим и обновляем задачу во всех колонках
            for (const column of this.store.columns) {
                const taskIndex = column.tasks.findIndex(t => t.id === updatedTask.id)
                if (taskIndex !== -1) {
                    // Если задача переместилась в другую колонку
                    if (column.id !== updatedTask.column_id) {
                        // Удаляем из старой колонки
                        column.tasks.splice(taskIndex, 1)
                        column.tasks_count = Math.max(0, column.tasks_count - 1)

                        // Добавляем в новую колонку
                        const targetColumn = this.store.columns.find(c => c.id === updatedTask.column_id)
                        if (targetColumn) {
                            targetColumn.tasks.push(updatedTask)
                            targetColumn.tasks_count = (targetColumn.tasks_count || 0) + 1
                        }
                    } else {
                        // Обновляем на месте
                        column.tasks[taskIndex] = updatedTask
                    }
                    break
                }
            }
            this.upsertClientDirectoryTask(updatedTask)
            this.showToast('Клиент обновлён')
        },

        // === ЗАДАЧИ ===
        openTaskModal(columnId, task = null) {
            // Только карточки типа 0 открывают редактор клиента.
            if (
                task &&
                Number(task.type) === 0 &&
                task.client &&
                typeof task.client === 'object'
            ) {
                this.openEditClientModal(task)
                return
            }

            this.currentColumnId = columnId
            this.editingTask = task

            if (task && !task.last_viewed_at) {
                this.store.markTaskViewed(task.id)
            }

            this.showTaskModal = true
        },

        // Принудительное открытие модалки ЗАДАЧИ (игнорирует тип клиента)
        openTaskModalForced(columnId, task) {
            this.currentColumnId = columnId
            this.editingTask = task

            if (task && !task.last_viewed_at) {
                this.store.markTaskViewed(task.id)
            }

            this.showTaskModal = true
        },



        async saveTask(task) {
            if (task.id) {
                await this.updateTask(task)
            } else {
                await this.createTask(this.store.board.uuid, task)
            }
            this.closeTaskModal()
        },

        // === НАЗВАНИЕ ДОСКИ ===
        openEditBoardModal() {
            this.localBoardTitle = this.store.board.title
            this.showEditBoardModal = true
            this.$nextTick(() => {
                this.$refs.boardTitleInput?.focus()
                this.$refs.boardTitleInput?.select()
            })
        },
        closeEditBoardModal() {
            this.showEditBoardModal = false
            this.localBoardTitle = this.store.board.title
        },
        async saveBoardTitle() {
            if (!this.localBoardTitle.trim()) return
            await this.store.renameBoard(this.store.board.uuid, this.localBoardTitle)
            this.closeEditBoardModal()
        },

        // === ДЕЙСТВИЯ С КОЛОНКАМИ ===
        openNotificationModal(column) {
            this.selectedColumn = null
            this.$nextTick(() => {
                this.selectedColumn = column
                this.showNotifications = true
            })
        },
        saveNotifications(settings) {
            this.store.updateColumnNotifications(this.selectedColumn.id, settings)
            this.showNotifications = false
        },
        openActiveColumn(col) {
            this.activeColumn = null
            this.$nextTick(() => {
                this.activeColumn = col.id
            })
        },
        applySort(newOrder) {
            this.store.reorderColumns(newOrder)
            this.showSortModal = false
        },

        // === НАСТРОЙКИ ===
        openConfigModal() {
            this.showConfigModal = true
        },
        closeConfigModal() {
            this.showConfigModal = false
        },
        async saveSettings(settings) {
            try {
                await this.store.saveConfig(this.initialBoard.uuid, settings)

                // ← ОБНОВЛЯЕМ ЛОКАЛЬНОЕ СОСТОЯНИЕ ПОСЛЕ СОХРАНЕНИЯ
                this.linkedBoards = settings.linked_boards || []

                // Обновляем config в store
                if (this.store.board) {
                    this.store.board.config = settings
                }

                this.showToast('Настройки сохранены')
            } catch (error) {
                console.error('Ошибка сохранения настроек:', error)
                this.showToast('Ошибка сохранения настроек')
            }
        },

        // === КОЛОНКИ ===
        openColumnModal() {
            this.showColumnModal = true
        },
        closeColumnModal() {
            this.showColumnModal = false
        },
        addColumn(title) {
            this.store.createColumn(this.store.board.uuid, title)
            this.closeColumnModal()
        },

        handleBoardAction(action) {
            const actions = {
                copyLink: this.copyLink,
                openConfigModal: this.openConfigModal,
                openTokenModal: this.openTokenModal,
                openAIClientImport: this.openAIClientImport,
                openAITaskImport: this.openAITaskImport,
                openExportModal: this.openExportModal,
                openColumnModal: this.openColumnModal,
                showDeleteModal: () => {
                    this.showDeleteModal = true
                },
                openEditBoardModal: this.openEditBoardModal
            }
            actions[action]?.()
        },

        // === ПРОЧЕЕ ===
        openTokenModal() {
            this.showTokenModal = true
        },
        openExportModal() {
            this.showExportModal = true
        },
        exportData() {
            window.open(`/api/boards/${this.initialBoard.id}/export`, '_blank')
        },
        clearBoard() {
            this.store.clearBoard()
        },
        copyLink() {
            navigator.clipboard.writeText(window.location.href)
            this.showToast('Ссылка скопирована!')
        },
        showToast(message) {
            const toast = document.createElement('div')
            toast.className = 'board-toast'
            toast.innerHTML = `<i class="fa-solid fa-check-circle me-2"></i>${message}`
            document.body.appendChild(toast)
            setTimeout(() => toast.classList.add('show'), 10)
            setTimeout(() => {
                toast.classList.remove('show')
                setTimeout(() => toast.remove(), 300)
            }, 2000)
        },
        toggleMobileMenu() {
            this.mobileMenuOpen = !this.mobileMenuOpen
            // Блокируем скролл body при открытом меню
            document.body.style.overflow = this.mobileMenuOpen ? 'hidden' : ''
        },

        handleMobileAction(action) {
            this.mobileMenuOpen = false
            document.body.style.overflow = ''

            setTimeout(() => {
                switch (action) {
                    case 'copyLink':
                        this.copyLink()
                        break
                    case 'openConfigModal':
                        this.openConfigModal()
                        break
                    case 'openTokenModal':
                        this.openTokenModal()
                        break
                    case 'openAIClientImport':
                        this.openAIClientImport()
                        break
                    case 'openAITaskImport':
                        this.openAITaskImport()
                        break
                    case 'openExportModal':
                        this.openExportModal()
                        break
                    case 'openColumnModal':
                        this.openColumnModal()
                        break
                    case 'showDeleteModal':
                        this.showDeleteModal = true
                        break
                }
            }, 200)
        },

        checkMobile() {
            this.isMobile = window.innerWidth < 768
            if (!this.isMobile) {
                this.mobileMenuOpen = false
                document.body.style.overflow = ''
            }
        }
    },

    beforeUnmount() {
        window.removeEventListener('resize', this.checkMobile)
        document.body.style.overflow = ''
    }
}
</script>

<style>


/* === ПАНЕЛЬ СВЯЗАННЫХ ДОСОК === */
.board-container .linked-boards-panel {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border-bottom: 1px solid #e9ecef;
    padding: 12px 24px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
    margin-bottom: 10px;
    border-radius: 12px;
}

.board-container .linked-boards-scroll {
    overflow-x: auto;
    scrollbar-width: thin;
}

.board-container .linked-boards-scroll::-webkit-scrollbar {
    height: 6px;
}

.board-container .linked-boards-scroll::-webkit-scrollbar-track {
    background: transparent;
}

.board-container .linked-boards-scroll::-webkit-scrollbar-thumb {
    background: #dee2e6;
    border-radius: 3px;
}

.board-container .linked-boards-list {
    display: flex;
    gap: 8px;
    min-width: min-content;
}

.board-container .linked-board-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    background: #ffffff;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 500;
    color: #495057;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
    flex-shrink: 0;
}

.board-container .linked-board-item:hover {
    background: #f8f9fa;
    border-color: #8b5cf6;
    color: #7c3aed;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.15);
}

.board-container .linked-board-item.current {
    background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
    color: white;
    border-color: transparent;
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.3);
    cursor: default;
}

.board-container .linked-board-item.current:hover {
    transform: none;
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.3);
}

.board-container .linked-board-item i {
    font-size: 12px;
}

.board-container .linked-board-title {
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
}

.board-container .current-badge {
    font-size: 10px;
    font-weight: 700;
    background: rgba(255, 255, 255, 0.25);
    padding: 2px 8px;
    border-radius: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.board-container .linked-board-arrow {
    font-size: 10px;
    opacity: 0.6;
    transition: all 0.2s;
}

.board-container .linked-board-item:hover .linked-board-arrow {
    opacity: 1;
    transform: translate(2px, -2px);
}

/* === АДАПТИВ === */
@media (max-width: 767px) {
    .board-container .linked-boards-panel {
        padding: 10px 16px;
    }

    .board-container .linked-board-item {
        padding: 6px 12px;
        font-size: 12px;
    }

    .board-container .linked-board-title {
        max-width: 150px;
    }
}

/* === ОСТАЛЬНЫЕ СТИЛИ (без изменений) === */
.board-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf3 100%);
    padding: 10px;
    border-radius: 10px;
}

.board-container .board-header {
    background: #ffffff;
    padding: 16px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    border-bottom: 1px solid #e9ecef;
    position: sticky;
    top: 0;
    z-index: 100;
    flex-wrap: wrap;
}


.board-container .board-title-section {
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
    flex: 1;
}

.board-container .board-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.board-container .board-title-wrapper {
    min-width: 0;
    flex: 1;
}

.board-container .board-title {
    font-size: 20px;
    font-weight: 700;
    color: #212529;
    margin: 0 0 2px 0;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: color 0.2s;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.board-container .board-title:hover {
    color: #0d6efd;
}

.board-container .edit-board-icon {
    font-size: 12px;
    opacity: 0;
    transition: opacity 0.2s;
    color: #6c757d;
}

.board-container .board-title:hover .edit-board-icon {
    opacity: 0.6;
}

.board-container .board-subtitle {
    font-size: 13px;
    color: #6c757d;
    font-weight: 500;
}

/* === КНОПКИ ДЕЙСТВИЙ === */
.board-container .board-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.board-container .action-btn {
    width: 40px;
    height: 40px;
    border: 1px solid #e9ecef;
    background: #ffffff;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    cursor: pointer;
    color: #495057;
    transition: all 0.2s;
    font-size: 14px;
}

.board-container .action-btn:hover {
    background: #f8f9fa;
    border-color: #dee2e6;
    color: #212529;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.board-container .action-btn:active {
    transform: translateY(0);
}

.board-container .action-btn-primary {
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    color: white;
    border-color: transparent;
    width: auto;
    padding: 0 16px;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
}

.board-container .action-btn-primary:hover {
    background: linear-gradient(135deg, #0b5ed7 0%, #0a58ca 100%);
    color: white;
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.4);
}

.board-container .action-btn-primary .btn-label {
    font-size: 13px;
    font-weight: 600;
}

.board-container .action-btn-danger {
    color: #dc3545;
}

.board-container .action-btn-danger:hover {
    background: #fff5f5;
    border-color: #fecaca;
    color: #dc2626;
}

.board-container .action-divider {
    width: 1px;
    height: 24px;
    background: #e9ecef;
    margin: 0 4px;
}

/* === МОБИЛЬНАЯ ВЕРСИЯ === */
.board-container .mobile-view {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 80px);
}

.board-container .mobile-tabs-wrapper {
    position: sticky;
    top: 80px;
    z-index: 50;
    background: #ffffff;
    border-bottom: 1px solid #e9ecef;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
    border-radius: 12px;
}

.board-container .mobile-tabs {
    display: flex;
    overflow-x: auto;
    padding: 12px;
    gap: 8px;
    scrollbar-width: none;
}

.board-container .mobile-tabs::-webkit-scrollbar {
    display: none;
}

.board-container .mobile-tab {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border: 1px solid #e9ecef;
    background: #ffffff;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    color: #495057;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s;
    flex-shrink: 0;
}

.board-container .mobile-tab:hover {
    background: #f8f9fa;
    border-color: #dee2e6;
}

.board-container .mobile-tab.active {
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    color: white;
    border-color: transparent;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
}

.board-container .tab-count {
    background: rgba(0, 0, 0, 0.1);
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 600;
}

.board-container .mobile-tab.active .tab-count {
    background: rgba(255, 255, 255, 0.25);
}

.board-container .mobile-content {
    flex: 1;
    overflow-y: auto;
    padding: 5px;
}

/* === ЦЕНТРИРОВАННАЯ ДОСКА === */
.board-container .board-scroll-wrapper {
    overflow-x: auto;
    padding: 10px 0px 24px;
    height: calc(75vh);
}

.board-container .board-centered {
    max-width: 1600px;
    margin: 0 auto;
    min-width: min-content;
}

.board-container .kanban-board {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    min-height: 100%;
    justify-content: flex-start;
}

/* === АНИМАЦИИ КОЛОНОК === */
.board-container .board-columns-move {
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.board-container .board-columns-enter-active {
    transition: all 0.4s ease;
}

.board-container .board-columns-leave-active {
    transition: all 0.3s ease;
    position: absolute;
}

.board-container .board-columns-enter-from {
    opacity: 0;
    transform: translateX(-30px) scale(0.95);
}

.board-container .board-columns-leave-to {
    opacity: 0;
    transform: translateX(30px) scale(0.95);
}

/* === МОДАЛЬНОЕ ОКНО === */
.board-container .modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1050;
    animation: fadeIn 0.2s ease;
}

.board-container .modal-window {
    background: #ffffff;
    border-radius: 16px;
    max-width: 90vw;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
}

.board-container .modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px 16px;
    border-bottom: 1px solid #e9ecef;
}

.board-container .modal-title-text {
    font-size: 18px;
    font-weight: 600;
    color: #212529;
    margin: 0;
}

.board-container .modal-close {
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #6c757d;
    transition: all 0.2s;
}

.board-container .modal-close:hover {
    background: #f8f9fa;
    color: #212529;
}

.board-container .modal-body {
    padding: 20px 24px;
}

.board-container .modal-input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #dee2e6;
    border-radius: 10px;
    font-size: 15px;
    outline: none;
    transition: all 0.2s;
}

.board-container .modal-input:focus {
    border-color: #0d6efd;
    box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
}

.board-container .modal-footer {
    display: flex;
    gap: 12px;
    padding: 16px 24px 20px;
    border-top: 1px solid #e9ecef;
}

.board-container .modal-btn {
    flex: 1;
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.board-container .modal-btn-cancel {
    background: #f8f9fa;
    color: #6c757d;
    border: 1px solid #dee2e6;
}

.board-container .modal-btn-cancel:hover {
    background: #e9ecef;
    color: #495057;
}

.board-container .modal-btn-save {
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
}

.board-container .modal-btn-save:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.4);
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* === TOAST УВЕДОМЛЕНИЕ === */
.board-toast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    padding: 14px 20px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.3s ease;
    z-index: 9999;
    display: flex;
    align-items: center;
}

.board-toast.show {
    opacity: 1;
    transform: translateY(0);
}

/* === АДАПТИВ === */
@media (max-width: 767px) {
    .board-container header {
        margin-bottom: 5px;
    }

    .board-container .board-header {
        padding: 5px;
    }

    .board-container .board-icon {
        width: 40px;
        height: 40px;
        font-size: 16px;
    }

    .board-container .board-title {
        font-size: 16px;
    }

    .board-container .action-btn {
        width: 36px;
        height: 36px;
    }

    .board-container .action-btn-primary .btn-label {
        display: none;
    }

    .board-container .action-btn-primary {
        width: 36px;
        padding: 0;
    }
}

/* === СКРОЛЛБАР === */
.board-container .board-scroll-wrapper::-webkit-scrollbar {
    height: 10px;
    width: 10px;
}

.board-container .board-scroll-wrapper::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.03);
    border-radius: 5px;
}

.board-container .board-scroll-wrapper::-webkit-scrollbar-thumb {
    background: #adb5bd;
    border-radius: 5px;
}

.board-container .board-scroll-wrapper::-webkit-scrollbar-thumb:hover {
    background: #868e96;
}

/* === ОБЁРТКА ФИЛЬТРА === */
.board-container .filter-wrapper {
    position: relative;
    margin-bottom: 5px;
}

/* Пустая колонка при фильтрации */
.board-container .kanban-column.filtered-empty {
    opacity: 0.5;
}

.board-container .kanban-column.filtered-empty::after {
    content: 'Нет результатов';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 12px;
    color: #adb5bd;
    font-weight: 600;
}

/* === ШАПКА ДОСКИ === */
.board-container .board-header {
    background: #ffffff;
    border-bottom: 1px solid #e9ecef;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

/* === ДЕСКТОП === */
.board-container .board-title-section {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
}

.board-container .board-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.board-container .board-title-wrapper {
    min-width: 0;
    flex: 1;
}

.board-container .board-title {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 0 0 2px 0;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.board-container .edit-board-icon {
    font-size: 12px;
    color: #adb5bd;
    opacity: 0;
    transition: opacity 0.2s;
}

.board-container .board-title:hover .edit-board-icon {
    opacity: 1;
}

.board-container .board-subtitle {
    font-size: 12px;
    color: #6c757d;
}

.board-container .board-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 20px 16px;
    flex-wrap: wrap;
}

.board-container .action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 12px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    color: #495057;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 14px;
}

.board-container .action-btn:hover {
    background: #e9ecef;
    transform: translateY(-1px);
}

.board-container .action-btn-primary {
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    color: white;
    border-color: transparent;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
}

.board-container .action-btn-danger {
    color: #dc3545;
}

.board-container .action-btn-danger:hover {
    background: #dc3545;
    color: white;
}

.board-container .action-divider {
    width: 1px;
    height: 24px;
    background: #dee2e6;
    margin: 0 4px;
}

/* === МОБИЛЬНАЯ ШАПКА (свёрнутая) === */
.board-container .mobile-header-collapsed {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
}

.board-container .mobile-header-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    flex: 1;
}

.board-container .mobile-board-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.board-container .mobile-board-info {
    min-width: 0;
    flex: 1;
}

.board-container .mobile-board-title {
    font-size: 15px;
    font-weight: 700;
    color: #212529;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
}

.board-container .mobile-board-subtitle {
    font-size: 11px;
    color: #6c757d;
    margin-top: 2px;
}

/* === ГАМБУРГЕР === */
.board-container .mobile-menu-toggle {
    width: 40px;
    height: 40px;
    border: 1px solid #e9ecef;
    background: #ffffff;
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 10px 8px;
    transition: all 0.2s;
    flex-shrink: 0;
}

.board-container .mobile-menu-toggle:hover {
    background: #f8f9fa;
}

.board-container .mobile-menu-toggle.active {
    background: #667eea;
    border-color: #667eea;
}

.board-container .toggle-line {
    width: 18px;
    height: 2px;
    background: #495057;
    border-radius: 2px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.board-container .mobile-menu-toggle.active .toggle-line {
    background: white;
}

.board-container .mobile-menu-toggle.active .toggle-line:nth-child(1) {
    transform: translateY(6px) rotate(45deg);
}

.board-container .mobile-menu-toggle.active .toggle-line:nth-child(2) {
    opacity: 0;
}

.board-container .mobile-menu-toggle.active .toggle-line:nth-child(3) {
    transform: translateY(-6px) rotate(-45deg);
}

/* === ПОЛНОЭКРАННОЕ МЕНЮ === */
.board-container .mobile-full-menu {
    position: fixed;
    top: 0;
    right: 0;
    width: 85%;
    max-width: 360px;
    height: 100vh;
    background: #ffffff;
    box-shadow: -10px 0 40px rgba(0, 0, 0, 0.15);
    z-index: 1000;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.board-container .mobile-menu-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    flex-shrink: 0;
}

.board-container .mobile-menu-header-content {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    flex: 1;
}

.board-container .mobile-menu-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
    backdrop-filter: blur(10px);
}

.board-container .mobile-menu-info {
    min-width: 0;
    flex: 1;
}

.board-container .mobile-menu-title {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.board-container .mobile-menu-subtitle {
    font-size: 12px;
    opacity: 0.9;
}

.board-container .mobile-menu-close {
    width: 36px;
    height: 36px;
    border: none;
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
    transition: all 0.2s;
}

.board-container .mobile-menu-close:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* === СТАТИСТИКА === */
.board-container .mobile-menu-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1px;
    background: #e9ecef;
    border-bottom: 1px solid #e9ecef;
    flex-shrink: 0;
}

.board-container .stat-item {
    background: #ffffff;
    padding: 12px 8px;
    text-align: center;
}

.board-container .stat-value {
    font-size: 20px;
    font-weight: 800;
    color: #667eea;
    line-height: 1;
    margin-bottom: 4px;
}

.board-container .stat-label {
    font-size: 10px;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
}

/* === BODY МЕНЮ === */
.board-container .mobile-menu-body {
    flex: 1;
    overflow-y: auto;
    padding: 12px;
}

.board-container .menu-section {
    margin-bottom: 16px;
}

.board-container .menu-section:last-child {
    margin-bottom: 0;
}

.board-container .menu-section-title {
    font-size: 11px;
    font-weight: 700;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 4px 12px 8px;
}

.board-container .menu-section.danger .menu-section-title {
    color: #dc3545;
}

/* === ПУНКТЫ МЕНЮ === */
.board-container .mobile-action {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: transparent;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s;
    text-align: left;
}

.board-container .mobile-action:hover {
    background: #f8f9fa;
}

.board-container .mobile-action:active {
    background: #e9ecef;
    transform: scale(0.98);
}

.board-container .mobile-action-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}

.board-container .mobile-action-icon.blue {
    background: linear-gradient(135deg, #e7f1ff 0%, #cfe2ff 100%);
    color: #0d6efd;
}

.board-container .mobile-action-icon.gray {
    background: linear-gradient(135deg, #f1f3f5 0%, #e9ecef 100%);
    color: #495057;
}

.board-container .mobile-action-icon.yellow {
    background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%);
    color: #997404;
}

.board-container .mobile-action-icon.green {
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: #059669;
}

.board-container .mobile-action-icon.primary {
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    color: white;
}

.board-container .mobile-action-icon.danger {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #dc3545;
}

.board-container .mobile-action-content {
    flex: 1;
    min-width: 0;
}

.board-container .mobile-action-title {
    font-size: 14px;
    font-weight: 600;
    color: #212529;
    margin-bottom: 2px;
}

.board-container .mobile-action-desc {
    font-size: 11px;
    color: #6c757d;
    line-height: 1.3;
}

.board-container .mobile-action.primary .mobile-action-title {
    color: #0d6efd;
}

.board-container .mobile-action.danger .mobile-action-title {
    color: #dc3545;
}

.board-container .mobile-action-arrow {
    font-size: 11px;
    color: #adb5bd;
    flex-shrink: 0;
}

/* === OVERLAY === */
.board-container .mobile-menu-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.4);
    backdrop-filter: blur(2px);
    z-index: 999;
}

/* === АНИМАЦИИ === */
.board-container .mobile-menu-enter-active {
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.board-container .mobile-menu-leave-active {
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.board-container .mobile-menu-enter-from,
.board-container .mobile-menu-leave-to {
    transform: translateX(100%);
}

.board-container .fade-enter-active,
.board-container .fade-leave-active {
    transition: opacity 0.25s ease;
}

.board-container .fade-enter-from,
.board-container .fade-leave-to {
    opacity: 0;
}

/* === СКРОЛЛБАР === */
.board-container .mobile-menu-body::-webkit-scrollbar {
    width: 4px;
}

.board-container .mobile-menu-body::-webkit-scrollbar-track {
    background: transparent;
}

.board-container .mobile-menu-body::-webkit-scrollbar-thumb {
    background: #dee2e6;
    border-radius: 2px;
}

/* Переключение задач и клиентов */
.board-container .board-view-switch-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 12px 0 16px;
    padding: 0 2px
}

.board-container .board-view-switch {
    display: inline-flex;
    gap: 4px;
    padding: 4px;
    background: #eef1f7;
    border: 1px solid #e3e7ef;
    border-radius: 12px
}

.board-container .board-view-switch button {
    display: flex;
    align-items: center;
    gap: 8px;
    border: 0;
    background: transparent;
    color: #68738a;
    padding: 9px 15px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    transition: .18s
}

.board-container .board-view-switch button span {
    font-size: 11px;
    background: #dfe4ed;
    padding: 2px 7px;
    border-radius: 20px
}

.board-container .board-view-switch button.active {
    background: #fff;
    color: #3444a0;
    box-shadow: 0 2px 7px #26365c18
}

.board-container .reminder-alert-strip {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 0 14px;
    padding: 12px 15px;
    border: 1px solid #f0d47a;
    border-radius: 11px;
    background: #fff9e8;
    color: #805d00;
    cursor: pointer
}

.board-container .reminder-alert-strip span {
    font-size: 12px;
    color: #8a7950;
    flex: 1
}

.board-container .reminder-alert-strip > i:last-child {
    margin-left: auto
}

.board-container .client-ai-quick {
    width: 38px;
    height: 38px;
    border: 1px solid #e1e5ef;
    border-radius: 10px;
    background: #fff;
    color: #6b63d9;
    cursor: pointer;
    display:flex;
    justify-content: center;
}

.board-container .clients-directory {
    padding-bottom: 24px
}

.board-container .clients-directory-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 0 14px
}

.board-container .clients-directory-heading {
    display: flex;
    align-items: baseline;
    gap: 10px;
    min-width: 0
}

.board-container .clients-directory-heading strong {
    font-size: 15px;
    font-weight: 750;
    color: #27334a
}

.board-container .clients-directory-heading span {
    font-size: 11px;
    color: #8a94a7
}

.board-container .client-manual-create {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 40px;
    padding: 0 15px;
    border: 0;
    border-radius: 10px;
    background: linear-gradient(135deg, #626bd0, #7b80e8);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    box-shadow: 0 4px 12px #626bd02b;
    transition: transform .15s, box-shadow .15s, opacity .15s
}

.board-container .client-manual-create:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 7px 16px #626bd03b
}

.board-container .client-manual-create:disabled {
    opacity: .5;
    cursor: not-allowed
}

.board-container .clients-filters {
    display: grid;
    grid-template-columns:minmax(220px, 1fr) 210px 210px;
    gap: 10px;
    margin-bottom: 14px
}

.board-container .client-search {
    position: relative
}

.board-container .client-search i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #929bad;
    font-size: 13px
}

.board-container .client-search input, .board-container .clients-filters select {
    height: 40px;
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #e1e6ef;
    border-radius: 10px;
    background: #fff;
    padding: 0 12px;
    color: #465166;
    outline: none
}

.board-container .client-search input {
    padding-left: 35px
}

.board-container .clients-filters input:focus, .board-container .clients-filters select:focus {
    border-color: #7b80e8;
    box-shadow: 0 0 0 3px #7b80e818
}

.board-container .clients-directory-grid {
    display: grid;
    grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));
    gap: 12px
}

.board-container .directory-client-card {
    min-width: 0;
    padding: 15px;
    border: 1px solid #e6eaf1;
    border-radius: 14px;
    background: #fff;
    cursor: pointer;
    transition: transform .16s, box-shadow .16s, border-color .16s
}

.board-container .directory-client-card:hover {
    transform: translateY(-2px);
    border-color: #cdd2f3;
    box-shadow: 0 8px 24px #26365c12
}

.board-container .directory-client-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px
}

.board-container .directory-client-top .client-card-compact {
    flex: 1;
    min-width: 0
}

.board-container .directory-column {
    flex-shrink: 0;
    padding: 4px 7px;
    border-radius: 6px;
    background: #f0f2f8;
    color: #66718a;
    font-size: 10px
}

.board-container .directory-comment {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #edf0f5;
    color: #68738a;
    font-size: 12px;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden
}

.board-container .directory-card-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 12px;
    color: #8a94a7;
    font-size: 10px
}

.board-container .directory-card-footer .open-client {
    margin-left: auto;
    color: #626bd0;
    font-weight: 700
}

.board-container .clients-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 54px 15px;
    color: #8a94a7;
    text-align: center
}

.board-container .clients-empty > i {
    font-size: 30px;
    color: #b6bdd0
}

.board-container .clients-empty strong {
    color: #4d5870;
    font-size: 14px
}

.board-container .clients-empty span {
    font-size: 12px
}

.board-container .mobile-view-menu-trigger {
    display: none
}

.board-container .mobile-view-menu-overlay {
    position: fixed;
    inset: 0;
    z-index: 2500;
    background: rgba(15, 23, 42, .48);
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding: 12px
}

.board-container .mobile-view-menu-modal {
    width: min(100%, 520px);
    background: #fff;
    border-radius: 20px;
    padding: 16px;
    box-shadow: 0 18px 60px #10182840
}

.board-container .mobile-view-menu-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 2px 2px 12px;
    border-bottom: 1px solid #edf0f5;
    margin-bottom: 8px;
    color: #253047
}

.board-container .mobile-view-menu-head button {
    border: 0;
    background: #f1f3f8;
    border-radius: 9px;
    width: 34px;
    height: 34px;
    color: #58647a
}

.board-container .mobile-view-menu-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px 10px;
    border: 0;
    border-radius: 11px;
    background: #fff;
    color: #4b5870;
    text-align: left;
    font-weight: 650
}

.board-container .mobile-view-menu-item > i:first-child {
    width: 22px;
    text-align: center;
    color: #6670d5;
    font-size: 17px
}

.board-container .mobile-view-menu-item.active {
    background: #f0f2ff;
    color: #3946a5
}

.board-container .mobile-view-menu-item .menu-chevron {
    margin-left: auto;
    color: #a1a9b8;
    font-size: 11px
}

.board-container .mobile-view-menu-count {
    margin-left: auto;
    border-radius: 20px;
    background: #fee2e2;
    color: #b42318;
    padding: 2px 8px;
    font-size: 11px
}

@media (max-width: 700px) {
    .board-container .board-view-switch {
        display: none
    }

    .board-container .mobile-view-menu-trigger {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 40px;
        padding: 0 13px;
        border: 1px solid #e1e6ef;
        border-radius: 11px;
        background: #fff;
        color: #3f4b65;
        font-weight: 700
    }

    .board-container .mobile-view-menu-trigger i:last-child {
        font-size: 10px;
        color: #8b95a7;
        margin-left: 4px
    }

    .board-container .board-view-switch-wrap {
        justify-content: flex-start
    }

    .board-container .clients-directory-toolbar {
        align-items: flex-start
    }

    .board-container .clients-directory-heading {
        flex-direction: column;
        gap: 2px
    }

    .board-container .client-manual-create {
        min-height: 38px;
        padding: 0 11px;
        font-size: 11px
    }

    .board-container .clients-filters {
        grid-template-columns:1fr 1fr
    }

    .board-container .client-search {
        grid-column: 1/-1
    }

    .board-container .board-view-switch button {
        padding: 8px 11px
    }

    .board-container .clients-directory-grid {
        grid-template-columns:1fr
    }
}


/* Компактная панель фильтров клиентской базы */
.board-container .clients-filterbar {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 9px;
    padding: 8px;
    background: var(--bs-body-bg, #fff);
    border: 1px solid #e8ebf2;
    border-radius: 13px;
    box-shadow: 0 3px 12px #25365b08
}

.board-container .clients-filterbar .client-search {
    display: flex;
    align-items: center;
    position: relative;
    flex: 1;
    min-width: 190px;
    height: 34px;
    background: #f7f8fb;
    border: 1px solid transparent;
    border-radius: 9px
}

.board-container .clients-filterbar .client-search:focus-within {
    background: #fff;
    border-color: #aaa8f0;
    box-shadow: 0 0 0 3px #8585ed18
}

.board-container .clients-filterbar .client-search i {
    left: 11px;
    font-size: 11px
}

.board-container .clients-filterbar .client-search input {
    height: 32px;
    border: 0;
    background: transparent;
    padding: 0 50px 0 32px;
    font-size: 11px;
    box-shadow: none
}

.board-container .clients-filterbar .client-search kbd {
    position: absolute;
    right: 9px;
    font-size: 9px;
    color: #a0a8b7;
    background: #fff;
    border: 1px solid #e5e8ef;
    border-radius: 5px;
    padding: 1px 5px
}

.board-container .clients-filterbar .client-search .filter-clear-search {
    position: absolute;
    right: 7px;
    z-index: 2;
    border: 0;
    background: transparent;
    color: #8993a5;
    padding: 4px;
    cursor: pointer
}

.board-container .clients-filterbar .client-search:has(.filter-clear-search) kbd {
    display: none
}

.board-container .client-filter-select {
    height: 34px;
    min-width: 135px;
    max-width: 210px;
    display: flex;
    align-items: center;
    gap: 7px;
    position: relative;
    padding: 0 10px;
    border: 1px solid #e7eaf1;
    border-radius: 9px;
    background: #fff;
    color: #8b95a7
}

.board-container .client-filter-select > i:first-child {
    font-size: 11px
}

.board-container .client-filter-select select {
    appearance: none;
    min-width: 0;
    width: 100%;
    height: 100%;
    padding: 0 13px 0 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: #4d5870;
    font-size: 11px;
    font-weight: 650;
    cursor: pointer
}

.board-container .client-filter-select .select-chevron {
    position: absolute;
    right: 9px;
    font-size: 9px;
    pointer-events: none
}

.board-container .client-reset-filters {
    height: 32px;
    padding: 0 8px;
    border: 0;
    border-radius: 8px;
    background: #f2f0ff;
    color: #7066c7;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer
}

.board-container .client-active-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin: -1px 0 12px 3px
}

.board-container .active-filter-caption {
    font-size: 10px;
    color: #98a1b1
}

.board-container .active-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    max-width: 230px;
    padding: 4px 8px;
    border: 1px solid #e4e1ff;
    border-radius: 20px;
    background: #f7f6ff;
    color: #655bb8;
    font-size: 10px;
    cursor: pointer
}

.board-container .active-filter-chip i {
    font-size: 9px
}

.board-container .empty-reset-btn {
    margin-top: 5px;
    padding: 7px 12px;
    border: 0;
    border-radius: 8px;
    background: #f1efff;
    color: #665bc0;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer
}

@media (max-width: 700px) {
    .board-container .clients-filterbar {
        display: grid;
        grid-template-columns:1fr 1fr;
        gap: 7px;
        padding: 7px
    }

    .board-container .clients-filterbar .client-search {
        grid-column: 1/-1;
        min-width: 0
    }

    .board-container .client-filter-select {
        min-width: 0;
        max-width: none
    }

    .board-container .client-reset-filters {
        justify-self: start
    }
}
</style>
