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
            <div class="board-centered">
                <TransitionGroup name="board-columns" tag="div" class="kanban-board">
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
  methods: {
    openColumn(column) { this.$emit('update:activeColumn', column.id) },
    forwardNotification(...args) { this.$emit('open-notification', ...args) },
    forwardAddTask(...args) { this.$emit('add-task', ...args) },
    forwardAddClient(...args) { this.$emit('add-client', ...args) },
    forwardEditTask(...args) { this.$emit('edit-task', ...args) },
    forwardEditClient(...args) { this.$emit('edit-client', ...args) }
  }
}
</script>
