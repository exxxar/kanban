<template>
    <section class="clients-directory">
        <div class="clients-directory-toolbar">
            <div class="clients-directory-heading">
                <strong>Клиентская база</strong>
                <span>{{ filteredClientTasks.length }} <i>из</i> {{ clientTasks.length }}</span>
            </div>
            <button type="button" class="client-manual-create" @click="$emit('add-client', defaultClientColumnId)" :disabled="!columns.length">
                <i class="fa-solid fa-plus"></i><span>Добавить клиента</span>
            </button>
        </div>

        <div class="clients-filterbar">
            <label class="client-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input :value="clientSearch" @input="$emit('update:client-search', $event.target.value)" placeholder="Компания, контакт, телефон…">
                <button v-if="clientSearch" type="button" class="filter-clear-search" aria-label="Очистить поиск" @click="$emit('update:client-search', '')"><i class="fa-solid fa-xmark"></i></button>
                <kbd>⌕</kbd>
            </label>
            <label class="client-filter-select">
                <i class="fa-solid fa-layer-group"></i>
                <select :value="clientColumnFilter" @change="$emit('update:client-column-filter', $event.target.value)">
                    <option value="all">Все этапы</option><option v-for="col in columns" :key="col.id" :value="String(col.id)">{{ col.title }}</option>
                </select><i class="fa-solid fa-chevron-down select-chevron"></i>
            </label>
            <label class="client-filter-select">
                <i class="fa-solid fa-bullseye"></i>
                <select :value="clientSourceFilter" @change="$emit('update:client-source-filter', $event.target.value)">
                    <option value="all">Все источники</option><option v-for="source in clientSources" :key="source" :value="source">{{ source }}</option>
                </select><i class="fa-solid fa-chevron-down select-chevron"></i>
            </label>
            <button v-if="hasActiveFilters" type="button" class="client-reset-filters" @click="resetFilters"><i class="fa-solid fa-rotate-left"></i><span>Сбросить</span></button>
        </div>
        <div v-if="hasActiveFilters" class="client-active-filters">
            <span class="active-filter-caption">Фильтры:</span>
            <button v-if="clientColumnFilter !== 'all'" type="button" class="active-filter-chip" @click="$emit('update:client-column-filter', 'all')">{{ columnTitle(clientColumnFilter) }} <i class="fa-solid fa-xmark"></i></button>
            <button v-if="clientSourceFilter !== 'all'" type="button" class="active-filter-chip" @click="$emit('update:client-source-filter', 'all')">{{ clientSourceFilter }} <i class="fa-solid fa-xmark"></i></button>
            <button v-if="clientSearch" type="button" class="active-filter-chip" @click="$emit('update:client-search', '')">Поиск: {{ clientSearch }} <i class="fa-solid fa-xmark"></i></button>
        </div>

        <div v-if="clientDirectoryLoading" class="clients-empty"><i class="fa-solid fa-spinner fa-spin"></i><strong>Загружаем клиентскую базу…</strong></div>
        <div v-else-if="clientDirectoryError" class="clients-empty"><i class="fa-solid fa-triangle-exclamation"></i><strong>{{ clientDirectoryError }}</strong><button type="button" class="client-manual-create" @click="$emit('retry')">Повторить загрузку</button></div>
        <div v-else-if="filteredClientTasks.length" class="clients-directory-grid">
            <article v-for="task in filteredClientTasks" :key="task.id" class="directory-client-card" @click="$emit('edit-client', task)">
                <div class="directory-client-top"><ClientCard :task="task"/><span class="directory-column"><i class="fa-solid fa-layer-group"></i>{{ task.column_title || columnTitle(task.column_id) }}</span></div>
                <div v-if="task.client?.deal_comment" class="directory-comment">{{ task.client.deal_comment }}</div>
                <div class="directory-card-footer"><span v-if="task.client?.source"><i class="fa-solid fa-bullseye"></i> {{ task.client.source }}</span><span v-if="task.client?.address"><i class="fa-solid fa-location-dot"></i> {{ task.client.address }}</span><span class="open-client">Открыть <i class="fa-solid fa-arrow-up-right-from-square"></i></span></div>
            </article>
        </div>
        <div v-else-if="!clientDirectoryLoading && !clientDirectoryError" class="clients-empty"><i class="fa-solid fa-users"></i><strong>{{ hasActiveFilters ? 'По этим условиям клиентов нет' : 'Пока нет клиентов' }}</strong><span>{{ hasActiveFilters ? 'Попробуйте изменить или сбросить фильтры.' : 'Добавьте первого клиента в базу.' }}</span><button v-if="hasActiveFilters" type="button" class="empty-reset-btn" @click="resetFilters">Сбросить фильтры</button></div>
    </section>
</template>

<script>
import ClientCard from '@/Components/Kanban/Clients/ClientCard.vue'

export default {
    name: 'ClientDirectory',
    components: { ClientCard },
    props: {
        filteredClientTasks: { type: Array, default: () => [] },
        clientTasks: { type: Array, default: () => [] },
        clientSearch: { type: String, default: '' },
        clientColumnFilter: { type: String, default: 'all' },
        clientSourceFilter: { type: String, default: 'all' },
        clientSources: { type: Array, default: () => [] },
        columns: { type: Array, default: () => [] },
        clientDirectoryLoading: { type: Boolean, default: false },
        clientDirectoryError: { type: String, default: '' },
        defaultClientColumnId: { type: [String, Number], default: null }
    },
    emits: ['add-client', 'retry', 'edit-client', 'update:client-search', 'update:client-column-filter', 'update:client-source-filter'],
    computed: {
        hasActiveFilters() { return !!this.clientSearch.trim() || this.clientColumnFilter !== 'all' || this.clientSourceFilter !== 'all' }
    },
    methods: {
        columnTitle(id) { return this.columns.find(c => String(c.id) === String(id))?.title || 'Без колонки' },
        resetFilters() { this.$emit('update:client-search', ''); this.$emit('update:client-column-filter', 'all'); this.$emit('update:client-source-filter', 'all') }
    }
}
</script>
