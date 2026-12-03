<template>
    <div class="client-tasks-panel">
        <div class="tasks-header">
            <h4><i class="fa-solid fa-list-check"></i> Задачи клиента</h4>
            <button class="btn-add-task" @click="createNewTask">
                <i class="fa-solid fa-plus"></i> Новая задача
            </button>
        </div>

        <div v-if="loading" class="tasks-loading">
            <div class="spinner"></div>
            <span>Загрузка задач...</span>
        </div>

        <div v-else-if="error" class="tasks-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ error }}
        </div>

        <div v-else-if="tasks.length === 0" class="tasks-empty">
            <i class="fa-regular fa-folder-open"></i>
            <p>У этого клиента пока нет других задач</p>
        </div>

        <div v-else class="tasks-list">
            <div v-for="task in tasks" :key="task.id" class="task-item" @click="openTask(task)">
                <div class="task-item-header">
                    <span class="task-title">#{{ task.id }} {{ task.title }}</span>
                    <span class="task-column" :style="{ background: task.column?.config?.color || '#e9ecef', color: '#333' }">
                        {{ task.column?.title || 'Без этапа' }}
                    </span>
                </div>
                <div class="task-item-meta">
                    <span v-if="task.priority" class="priority-badge" :class="`priority-${task.priority}`">
                        {{ priorityLabel(task.priority) }}
                    </span>
                    <span v-if="task.due_date" class="due-date">
                        <i class="fa-regular fa-calendar"></i> {{ formatDate(task.due_date) }}
                    </span>
                    <span v-if="task.comments_count > 0" class="comments-count">
                        <i class="fa-regular fa-comment"></i> {{ task.comments_count }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios'

export default {
    name: 'ClientTasksPanel',
    props: {
        clientId: { type: [Number, String], required: true },
        boardUuid: { type: String, required: true }
    },
    data() {
        return {
            loading: false,
            error: null,
            tasks: []
        }
    },
    mounted() {
        this.loadTasks()
    },
    methods: {
        async loadTasks() {
            this.loading = true
            this.error = null
            try {
                const { data } = await axios.get(`/api/clients/${this.clientId}/tasks`)
                this.tasks = data.tasks || []
            } catch (e) {
                console.error(e)
                this.error = 'Не удалось загрузить задачи клиента'
            } finally {
                this.loading = false
            }
        },
        priorityLabel(priority) {
            const labels = { low: 'Низкий', medium: 'Средний', high: 'Высокий' }
            return labels[priority] || priority
        },
        formatDate(date) {
            if (!date) return ''
            return new Date(date).toLocaleDateString('ru-RU')
        },
        createNewTask() {
            // Передаем событие наверх, чтобы родительское окно открыло модалку задачи с предзаполненным client_id
            this.$emit('create-task', this.clientId)
        },
        openTask(task) {
            this.$emit('open-task', task)
        }
    }
}
</script>

<style scoped>
.client-tasks-panel { padding: 10px 0; }
.tasks-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.tasks-header h4 { font-size: 16px; font-weight: 700; margin: 0; color: #212529; display: flex; align-items: center; gap: 8px; }
.tasks-header h4 i { color: #667eea; }

.btn-add-task {
    display: flex; align-items: center; gap: 6px; padding: 8px 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 600;
    cursor: pointer; transition: all 0.2s;
}
.btn-add-task:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3); }

.tasks-loading, .tasks-empty, .tasks-error { text-align: center; padding: 40px 20px; color: #6c757d; }
.tasks-loading .spinner {
    width: 24px; height: 24px; border: 3px solid #e9ecef; border-top-color: #667eea;
    border-radius: 50%; animation: spin 0.8s linear infinite; margin: 0 auto 12px;
}
@keyframes spin { to { transform: rotate(360deg); } }
.tasks-empty i { font-size: 40px; margin-bottom: 12px; opacity: 0.4; }

.tasks-list { display: flex; flex-direction: column; gap: 10px; }
.task-item {
    background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 10px;
    padding: 14px; cursor: pointer; transition: all 0.2s;
}
.task-item:hover { background: #ffffff; border-color: #667eea; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); }

.task-item-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 10px; }
.task-title { font-size: 14px; font-weight: 600; color: #212529; flex: 1; }
.task-column { font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 6px; white-space: nowrap; }

.task-item-meta { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.priority-badge { font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 6px; }
.priority-low { background: #d1e7dd; color: #0f5132; }
.priority-medium { background: #fff3cd; color: #664d03; }
.priority-high { background: #f8d7da; color: #842029; }
.due-date, .comments-count { font-size: 12px; color: #6c757d; display: flex; align-items: center; gap: 4px; }
</style>
