<template>
        <!-- Панель фильтра (под шапкой) -->
        <div class="filter-wrapper">
            <BoardFilter />
        </div>

        <!-- Переключение представления -->
        <div class="board-view-switch-wrap">
            <button type="button" class="mobile-view-menu-trigger" @click="$emit('update:mobileViewMenuOpen', true)">
                <i class="fa-solid fa-layer-group"></i>
                <span>{{ activeViewLabel }}</span>
                <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="board-view-switch">
                <button :class="{active: activeView === 'tasks'}" @click="$emit('update:activeView', 'tasks')"><i class="fa-solid fa-list-check"></i> Задачи <span>{{ taskCount }}</span></button>
                <button :class="{active: activeView === 'clients'}" @click="$emit('update:activeView', 'clients')"><i class="fa-solid fa-building-user"></i> Клиенты <span>{{ clientCount }}</span></button>
                <button :class="{active: activeView === 'notes'}" @click="$emit('update:activeView', 'notes')"><i class="fa-regular fa-note-sticky"></i> Заметки</button>
                <button :class="{active: activeView === 'reminders'}" @click="$emit('update:activeView', 'reminders')"><i class="fa-regular fa-bell"></i> Напоминания <span v-if="unviewedRemindersCount">{{ unviewedRemindersCount }}</span></button>
                <button :class="{active: activeView === 'stats'}" @click="$emit('update:activeView', 'stats')"><i class="fa-solid fa-chart-pie"></i> Статистика</button>
            </div>
            <button v-if="activeView === 'clients'"
                    class="client-ai-quick d-flex justify-content-center" @click="$emit('ai-client')" title="Добавить клиентов с помощью AI"><i class="fa-solid fa-wand-magic-sparkles"></i></button>
            <button v-else-if="activeView === 'tasks'" class="client-ai-quick" @click="$emit('ai-task')" title="Создать задачу с помощью AI"><i class="fa-solid fa-wand-magic-sparkles"></i></button>
        </div>

        <div v-if="mobileViewMenuOpen" class="mobile-view-menu-overlay" @click.self="$emit('update:mobileViewMenuOpen', false)">
            <div class="mobile-view-menu-modal" role="dialog" aria-modal="true" aria-label="Разделы доски">
                <div class="mobile-view-menu-head"><strong>Разделы доски</strong><button type="button" @click="$emit('update:mobileViewMenuOpen', false)" aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button></div>
                <button v-for="item in viewMenuItems" :key="item.id" type="button" class="mobile-view-menu-item" :class="{active: activeView === item.id}" @click="$emit('select-view', item.id)">
                    <i :class="item.icon"></i><span>{{ item.label }}</span><span v-if="item.id === 'reminders' && unviewedRemindersCount" class="mobile-view-menu-count">{{ unviewedRemindersCount }}</span><i class="fa-solid fa-chevron-right menu-chevron"></i>
                </button>
            </div>
        </div>

        <div v-if="unviewedRemindersCount && activeView !== 'reminders'" class="reminder-alert-strip" @click="$emit('update:activeView', 'reminders')">
            <i class="fa-solid fa-bell"></i><strong>{{ unviewedRemindersCount }} непросмотренных напоминаний</strong><span>Откройте, чтобы проверить ближайшие действия по клиентам</span><i class="fa-solid fa-chevron-right"></i>
        </div>
</template>

<script>
import BoardFilter from '@/Components/Kanban/Support/BoardFilter.vue'

export default {
  name: 'BoardViewSwitcher',
  components: { BoardFilter },
  props: {
    activeView: { type: String, required: true },
    mobileViewMenuOpen: { type: Boolean, default: false },
    taskCount: { type: Number, default: 0 },
    clientCount: { type: Number, default: 0 },
    unviewedRemindersCount: { type: Number, default: 0 },
    viewMenuItems: { type: Array, default: () => [] },
    activeViewLabel: { type: String, default: '' }
  },
  emits: ['update:activeView', 'update:mobileViewMenuOpen', 'select-view', 'ai-client', 'ai-task']
}
</script>
