<template>
    <section class="notes-panel">
        <div class="notes-toolbar-top">
            <div class="notes-filterbar">
                <label class="notes-search"><i class="fa-solid fa-magnifying-glass"></i><input v-model="search"
                                                                                               placeholder="Найти заметку…">
                    <button v-if="search" type="button" aria-label="Очистить поиск" @click="search = ''"><i
                        class="fa-solid fa-xmark"></i></button>
                </label>
                <label class="notes-filter-select"><i class="fa-solid fa-calendar-days"></i><select v-model="period">
                    <option value="all">За всё время</option>
                    <option value="7">За 7 дней</option>
                    <option value="30">За 30 дней</option>
                    <option value="365">За год</option>
                </select><i class="fa-solid fa-chevron-down"></i></label>
                <label class="notes-filter-select"><i class="fa-solid fa-arrow-down-wide-short"></i><select
                    v-model="sortBy">
                    <option value="updated">Сначала изменённые</option>
                    <option value="created">Сначала новые</option>
                    <option value="title">По названию</option>
                </select><i class="fa-solid fa-chevron-down"></i></label>
                <button v-if="hasActiveFilters" type="button" class="notes-reset-filters" @click="resetFilters"><i
                    class="fa-solid fa-rotate-left"></i><span>Сбросить</span></button>
            </div>
            <button class="note-new-btn" @click="openEditor()"><i
                class="fa-solid fa-plus"></i><span>Новая заметка</span></button>
        </div>
        <div class="notes-results-line"><span>{{ filteredNotes.length }} {{
                noteCountLabel(filteredNotes.length)
            }}</span><span v-if="hasActiveFilters">Фильтры применены</span></div>
        <div v-if="loading" class="notes-state"><i class="fa-solid fa-spinner fa-spin"></i> Загружаем заметки…</div>
        <div v-else-if="filteredNotes.length" class="notes-grid">
            <article v-for="note in filteredNotes" :key="note.id" class="note-card" @click="openEditor(note)">
                <div class="note-card-head"><h3>{{ note.title || 'Без названия' }}</h3>
                    <span>{{ formatDate(note.updated_at || note.created_at) }}</span></div>
                <div class="note-preview" v-html="note.content"></div>
                <div class="note-card-foot"><span><i class="fa-regular fa-clock"></i> {{ formatDate(note.created_at) }}</span>
                    <button title="Удалить заметку" @click.stop="removeNote(note)"><i
                        class="fa-regular fa-trash-can"></i></button>
                </div>
            </article>
        </div>
        <div v-else class="notes-state empty"><i class="fa-regular fa-note-sticky"></i><strong>{{
                search ? 'Ничего не найдено' : 'Пока нет заметок'
            }}</strong><span>Создайте первую заметку — она появится здесь.</span></div>
        <div v-if="editorOpen" class="note-overlay" @mousedown.self="closeEditor">
            <div class="note-editor-modal">
                <header>
                    <div><h3>{{ editingId ? 'Редактировать заметку' : 'Новая заметка' }}</h3>
                        <p>Сохраните мысли, идеи, договорённости и важную информацию</p></div>
                    <button class="note-close" @click="closeEditor"><i class="fa-solid fa-xmark"></i></button>
                </header>
                <main><input v-model="draft.title" class="note-title-input" placeholder="Название заметки">
                    <div class="editor-toolbar">
                        <button title="Жирный" @click="command('bold')"><b>B</b></button>
                        <button title="Курсив" @click="command('italic')"><i>I</i></button>
                        <button title="Подчёркнутый" @click="command('underline')"><u>U</u></button>
                        <i></i>
                        <button title="Заголовок" @click="command('formatBlock','h2')">H</button>
                        <button title="Маркированный список" @click="command('insertUnorderedList')"><i
                            class="fa-solid fa-list-ul"></i></button>
                        <button title="Нумерованный список" @click="command('insertOrderedList')"><i
                            class="fa-solid fa-list-ol"></i></button>
                        <button title="Цитата" @click="command('formatBlock','blockquote')"><i
                            class="fa-solid fa-quote-left"></i></button>
                        <button title="Ссылка" @click="insertLink"><i class="fa-solid fa-link"></i></button>
                        <button class="ai-improve" :disabled="improving" @click="improveText"><i
                            :class="improving?'fa-solid fa-spinner fa-spin':'fa-solid fa-wand-magic-sparkles'"></i>
                            {{ improving ? 'Улучшаем…' : 'Улучшить с AI' }}
                        </button>
                    </div>
                    <div ref="editor" class="note-content-editor" contenteditable="true"
                         data-placeholder="Начните писать заметку…" @input="readEditor"></div>
                    <div v-if="aiSuggestion" class="ai-suggestion">
                        <div class="ai-suggestion-head"><strong><i class="fa-solid fa-sparkles"></i> Предложение
                            AI</strong>
                            <button @click="aiSuggestion = ''"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div class="ai-suggestion-content">{{ aiSuggestion }}</div>
                        <div class="ai-suggestion-actions">
                            <button @click="applySuggestion">Заменить текст</button>
                            <button @click="aiSuggestion = ''">Оставить исходный</button>
                        </div>
                    </div>
                    <p v-if="error" class="note-error">{{ error }}</p>
                </main>
                <footer><span>{{ plainText.length }} символов</span>
                    <div>
                        <button class="note-cancel" @click="closeEditor">Отмена</button>
                        <button class="note-save" :disabled="saving || !plainText.trim()" @click="saveNote"><i
                            class="fa-solid fa-check"></i> {{ saving ? 'Сохраняем…' : 'Сохранить заметку' }}
                        </button>
                    </div>
                </footer>
            </div>
        </div>

        <!-- Подтверждение удаления заметки -->
        <div v-if="deleteConfirmOpen" class="note-overlay note-delete-overlay" @mousedown.self="cancelDelete">
            <div class="note-delete-modal" role="dialog" aria-modal="true" aria-labelledby="delete-note-title">
                <div class="note-delete-icon"><i class="fa-solid fa-trash-can"></i></div>
                <h3 id="delete-note-title">Удалить заметку?</h3>
                <p>Вы действительно хотите удалить заметку
                    <strong>«{{ noteToDelete?.title || 'Без названия' }}»</strong>?
                </p>
                <span class="note-delete-hint">Это действие нельзя будет отменить.</span>
                <div class="note-delete-actions">
                    <button type="button" class="note-delete-cancel" :disabled="deleting" @click="cancelDelete">Отмена
                    </button>
                    <button type="button" class="note-delete-confirm" :disabled="deleting" @click="confirmRemoveNote">
                        <i :class="deleting ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-trash-can'"></i>
                        {{ deleting ? 'Удаляем…' : 'Да, удалить' }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
<script>
import axios from 'axios'

export default {
    props: {boardUuid: {type: String, required: true}},
    data() {
        return {
            notes: [],
            loading: false,
            saving: false,
            improving: false,
            search: '',
            period: 'all',
            sortBy: 'updated',
            editorOpen: false,
            deleteConfirmOpen: false,
            deleting: false,
            noteToDelete: null,
            editingId: null,
            draft: {title: '', content: ''},
            plainText: '',
            aiSuggestion: '',
            error: ''
        }
    },
    computed: {
        hasActiveFilters() {
            return !!this.search.trim() || this.period !== 'all' || this.sortBy !== 'updated'
        },
        filteredNotes() {
            const q = this.search.trim().toLocaleLowerCase('ru');
            const now = Date.now();
            const days = this.period === 'all' ? null : Number(this.period);
            return this.notes.filter(n => {
                const haystack = `${n.title || ''} ${this.toText(n.content)}`.toLocaleLowerCase('ru');
                const date = new Date(n.updated_at || n.created_at || 0).getTime();
                return (!q || haystack.includes(q)) && (days === null || (Number.isFinite(date) && date >= now - days * 86400000));
            }).sort((a, b) => {
                if (this.sortBy === 'title') return (a.title || '').localeCompare(b.title || '', 'ru');
                const av = new Date(this.sortBy === 'created' ? (a.created_at || 0) : (a.updated_at || a.created_at || 0)).getTime();
                const bv = new Date(this.sortBy === 'created' ? (b.created_at || 0) : (b.updated_at || b.created_at || 0)).getTime();
                return bv - av;
            });
        }
    },
    mounted() {
        this.loadNotes()
    },
    methods: {
        resetFilters() {
            this.search = '';
            this.period = 'all';
            this.sortBy = 'updated'
        },
        noteCountLabel(count) {
            const n = Math.abs(count) % 100;
            const last = n % 10;
            return n > 10 && n < 20 ? 'заметок' : last === 1 ? 'заметка' : last >= 2 && last <= 4 ? 'заметки' : 'заметок'
        },
        async loadNotes() {
            this.loading = true;
            try {
                const r = await axios.get(`/api/boards/${this.boardUuid}/notes`);
                this.notes = r.data.notes || r.data
            } catch (e) {
                console.error(e);
                this.error = e.response?.data?.message || 'Не удалось загрузить заметки'
            } finally {
                this.loading = false
            }
        },
        openEditor(note = null) {
            this.editingId = note?.id || null;
            this.draft = {title: note?.title || '', content: note?.content || ''};
            this.plainText = this.toText(this.draft.content);
            this.aiSuggestion = '';
            this.error = '';
            this.editorOpen = true;
            this.$nextTick(() => {
                if (this.$refs.editor) this.$refs.editor.innerHTML = this.draft.content
            })
        },
        closeEditor() {
            this.editorOpen = false;
            this.aiSuggestion = '';
            this.error = ''
        },
        command(cmd, value = null) {
            this.$refs.editor?.focus();
            document.execCommand(cmd, false, value);
            this.readEditor()
        },
        insertLink() {
            const url = prompt('Введите URL ссылки');
            if (url && /^https?:\/\//i.test(url)) this.command('createLink', url)
        },
        readEditor() {
            const el = this.$refs.editor;
            if (!el) return;
            this.draft.content = el.innerHTML;
            this.plainText = el.innerText || ''
        },
        async improveText() {
            this.readEditor();
            if (!this.plainText.trim()) return;
            this.improving = true;
            this.error = '';
            try {
                const r = await axios.post('/api/ai/notes/improve', {
                    board_uuid: this.boardUuid,
                    title: this.draft.title,
                    text: this.draft.content
                });
                this.aiSuggestion = r.data.content || '';
                if (!this.aiSuggestion) throw new Error('AI не вернул улучшенный текст')
            } catch (e) {
                this.error = e.response?.data?.message || e.message || 'Не удалось улучшить текст'
            } finally {
                this.improving = false
            }
        },
        applySuggestion() {
            if (this.$refs.editor) this.$refs.editor.innerText = this.aiSuggestion;
            this.readEditor();
            this.aiSuggestion = ''
        },
        async saveNote() {
            this.readEditor();
            this.saving = true;
            this.error = '';
            try {
                const p = {title: this.draft.title, content: this.draft.content};
                const r = this.editingId ? await axios.put(`/api/boards/${this.boardUuid}/notes/${this.editingId}`, p) : await axios.post(`/api/boards/${this.boardUuid}/notes`, p);
                const note = r.data.note || r.data;
                const i = this.notes.findIndex(n => n.id === note.id);
                if (i >= 0) this.notes.splice(i, 1, note); else this.notes.unshift(note);
                this.notes.sort((a, b) => new Date(b.updated_at || b.created_at) - new Date(a.updated_at || a.created_at));
                this.closeEditor()
            } catch (e) {
                this.error = e.response?.data?.message || 'Не удалось сохранить заметку'
            } finally {
                this.saving = false
            }
        },
        removeNote(note) {
            this.noteToDelete = note;
            this.deleteConfirmOpen = true
        },
        cancelDelete() {
            if (this.deleting) return;
            this.deleteConfirmOpen = false;
            this.noteToDelete = null
        },
        async confirmRemoveNote() {
            if (!this.noteToDelete || this.deleting) return;
            this.deleting = true;
            try {
                await axios.delete(`/api/boards/${this.boardUuid}/notes/${this.noteToDelete.id}`);
                this.notes = this.notes.filter(n => n.id !== this.noteToDelete.id);
                this.deleteConfirmOpen = false;
                this.noteToDelete = null;
            } catch (e) {
                this.error = e.response?.data?.message || 'Не удалось удалить заметку';
                this.deleteConfirmOpen = false;
                this.noteToDelete = null;
            } finally {
                this.deleting = false
            }
        },
        toText(html = '') {
            const d = document.createElement('div');
            d.innerHTML = html;
            return d.innerText || d.textContent || ''
        }, formatDate(v) {
            return v ? new Date(v).toLocaleDateString('ru-RU', {day: '2-digit', month: 'short', year: 'numeric'}) : ''
        }
    }
}
</script>
<style scoped>
.notes-panel {
    padding-bottom: 28px
}

.notes-toolbar-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 7px
}

.notes-filterbar {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    min-width: 0
}

.notes-search {
    position: relative;
    max-width: 390px;
    min-width: 170px;
    flex: 1
}

.notes-search > i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #929bad;
    font-size: 12px
}

.notes-search input {
    width: 100%;
    height: 36px;
    box-sizing: border-box;
    padding: 0 34px 0 34px;
    border: 1px solid #e5e9f1;
    border-radius: 10px;
    background: #fff;
    outline: none;
    color: #354158;
    font-size: 12px;
    transition: .18s
}

.notes-search input:focus, .notes-filter-select:focus-within {
    border-color: #9b9cf0;
    box-shadow: 0 0 0 3px #8585ed18
}

.notes-search > button {
    position: absolute;
    right: 7px;
    top: 50%;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #8993a5;
    cursor: pointer
}

.notes-filter-select {
    height: 36px;
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 0 10px;
    border: 1px solid #e5e9f1;
    border-radius: 10px;
    background: #fff;
    color: #8993a5;
    position: relative
}

.notes-filter-select > i:first-child {
    font-size: 11px
}

.notes-filter-select select {
    appearance: none;
    border: 0;
    outline: 0;
    background: transparent;
    color: #4d5870;
    font-size: 11px;
    font-weight: 650;
    max-width: 150px;
    padding-right: 13px;
    cursor: pointer
}

.notes-filter-select > i:last-child {
    position: absolute;
    right: 9px;
    font-size: 9px;
    pointer-events: none
}

.notes-reset-filters {
    height: 34px;
    border: 0;
    background: transparent;
    color: #7773d1;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap
}

.notes-results-line {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin: 0 0 13px 2px;
    color: #929bad;
    font-size: 10px
}

.notes-results-line span + span {
    color: #7773d1
}

.note-new-btn, .note-save {
    border: 0;
    border-radius: 10px;
    background: linear-gradient(135deg, #6675f5, #8155dd);
    color: white;
    padding: 10px 15px;
    font-weight: 700;
    cursor: pointer
}

.notes-grid {
    display: grid;
    grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));
    gap: 13px
}

.note-card {
    padding: 16px;
    border: 1px solid #e6eaf1;
    border-radius: 14px;
    background: white;
    cursor: pointer;
    transition: .18s;
    min-height: 145px
}

.note-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px #26365c12;
    border-color: #cdd2f3
}

.note-card-head {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    align-items: flex-start
}

.note-card h3 {
    margin: 0;
    color: #27334b;
    font-size: 15px
}

.note-card-head span, .note-card-foot {
    font-size: 11px;
    color: #929bad
}

.note-preview {
    margin: 12px 0;
    color: #68738a;
    font-size: 12px;
    line-height: 1.55;
    max-height: 76px;
    overflow: hidden;
    overflow-wrap: anywhere
}

.note-preview :deep(*) {
    font-size: inherit !important
}

.note-card-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #edf0f5;
    padding-top: 9px
}

.note-card-foot button {
    border: 0;
    background: transparent;
    color: #9aa3b3;
    cursor: pointer
}

.notes-state {
    padding: 50px 12px;
    text-align: center;
    color: #8792a6
}

.notes-state.empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px
}

.notes-state.empty > i {
    font-size: 30px;
    color: #b8c0d0
}

.notes-state strong {
    color: #4d5870
}

.note-overlay {
    position: fixed;
    inset: 0;
    z-index: 3200;
    background: #10182bcc;
    backdrop-filter: blur(5px);
    display: grid;
    place-items: center;
    padding: 16px
}

.note-editor-modal {
    width: min(850px, 96vw);
    max-height: 94vh;
    overflow: auto;
    background: white;
    border-radius: 18px;
    box-shadow: 0 24px 80px #0004;
    color: #172033
}

.note-editor-modal header {
    display: flex;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #e8edf4
}

.note-editor-modal header h3 {
    margin: 0;
    font-size: 19px
}

.note-editor-modal header p {
    margin: 4px 0 0;
    color: #7a8497;
    font-size: 12px
}

.note-close {
    margin-left: auto;
    border: 0;
    border-radius: 9px;
    width: 34px;
    height: 34px;
    background: #f1f3f8;
    cursor: pointer
}

.note-editor-modal main {
    padding: 20px 24px
}

.note-title-input {
    width: 100%;
    box-sizing: border-box;
    border: 0;
    border-bottom: 1px solid #e8edf4;
    padding: 8px 2px 14px;
    font-size: 21px;
    font-weight: 750;
    outline: none;
    color: #27334b
}

.editor-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    padding: 12px 0;
    border-bottom: 1px solid #edf0f5
}

.editor-toolbar button {
    min-width: 32px;
    height: 32px;
    border: 1px solid #e3e7ef;
    border-radius: 7px;
    background: white;
    color: #536078;
    cursor: pointer
}

.editor-toolbar > i {
    width: 1px;
    background: #e1e5ed;
    margin: 3px 4px
}

.editor-toolbar .ai-improve {
    margin-left: auto;
    padding: 0 11px;
    background: #f1efff;
    color: #6656c7;
    border-color: #e2ddff;
    font-size: 12px;
    font-weight: 700
}

.note-content-editor {
    min-height: 260px;
    max-height: 48vh;
    overflow: auto;
    padding: 17px 3px;
    outline: none;
    color: #354158;
    font-size: 14px;
    line-height: 1.7
}

.note-content-editor:empty:before {
    content: attr(data-placeholder);
    color: #aab2c0
}

.note-content-editor blockquote {
    border-left: 3px solid #8980e8;
    margin: 12px 0;
    padding: 5px 13px;
    color: #727d92;
    background: #f7f6ff
}

.ai-suggestion {
    border: 1px solid #ded9ff;
    border-radius: 11px;
    background: #faf9ff;
    padding: 12px;
    margin-top: 12px
}

.ai-suggestion-head {
    display: flex;
    justify-content: space-between;
    color: #6254b9
}

.ai-suggestion-head button {
    border: 0;
    background: none;
    cursor: pointer
}

.ai-suggestion-content {
    padding: 10px 0;
    font-size: 13px;
    line-height: 1.6;
    max-height: 180px;
    overflow: auto
}

.ai-suggestion-actions {
    display: flex;
    gap: 8px
}

.ai-suggestion-actions button {
    border: 0;
    border-radius: 7px;
    padding: 8px 11px;
    background: #ece9ff;
    color: #5849b2;
    cursor: pointer;
    font-size: 12px
}

.ai-suggestion-actions button + button {
    background: #f0f2f7;
    color: #59657a
}

.note-error {
    color: #bd3544;
    font-size: 12px
}

.note-editor-modal footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 24px;
    border-top: 1px solid #e8edf4;
    color: #929bad;
    font-size: 11px
}

.note-editor-modal footer > div {
    display: flex;
    gap: 8px
}

.note-cancel {
    border: 0;
    border-radius: 9px;
    padding: 10px 14px;
    background: #f0f2f7;
    color: #536078;
    cursor: pointer
}

.note-save:disabled {
    opacity: .5;
    cursor: not-allowed
}

@media (max-width: 700px) {
    .notes-toolbar-top {
        align-items: stretch;
        flex-direction: column
    }

    .notes-filterbar {
        flex-wrap: wrap
    }

    .notes-search {
        max-width: none;
        flex-basis: 100%
    }

    .notes-filter-select {
        flex: 1;
        min-width: 0
    }

    .notes-filter-select select {
        max-width: none;
        width: 100%
    }

    .notes-reset-filters {
        padding: 0 5px
    }

    .note-new-btn {
        align-self: flex-end;
        white-space: nowrap
    }

    .note-editor-modal main {
        padding: 15px
    }

    .note-editor-modal header, .note-editor-modal footer {
        padding: 14px
    }

    .editor-toolbar .ai-improve {
        margin-left: 0
    }

    .note-editor-modal footer {
        align-items: flex-start;
        gap: 10px;
        flex-direction: column
    }

    .note-editor-modal footer > div {
        width: 100%
    }

    .note-editor-modal footer button {
        flex: 1
    }
}

/* Красивое подтверждение удаления */
.note-delete-overlay {
    z-index: 3300
}

.note-delete-modal {
    width: min(420px, calc(100vw - 32px));
    box-sizing: border-box;
    padding: 30px 28px 24px;
    border: 1px solid #eef0f6;
    border-radius: 22px;
    background: #fff;
    text-align: center;
    color: #26334b;
    box-shadow: 0 28px 90px #10182b55;
    animation: noteDeleteIn .2s ease-out;
}

.note-delete-icon {
    width: 62px;
    height: 62px;
    margin: 0 auto 17px;
    border-radius: 19px;
    display: grid;
    place-items: center;
    background: linear-gradient(145deg, #fff0f0, #ffe3e5);
    color: #df4857;
    font-size: 25px;
    box-shadow: inset 0 0 0 1px #ffd9dd;
}

.note-delete-modal h3 {
    margin: 0 0 9px;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.35px;
    color: #26334b
}

.note-delete-modal p {
    margin: 0 auto;
    color: #68748a;
    font-size: 13px;
    line-height: 1.65;
    overflow-wrap: anywhere
}

.note-delete-modal p strong {
    color: #34415a;
    font-weight: 750
}

.note-delete-hint {
    display: block;
    margin-top: 10px;
    color: #a0a8b7;
    font-size: 11px
}

.note-delete-actions {
    display: flex;
    gap: 10px;
    margin-top: 25px
}

.note-delete-actions button {
    flex: 1;
    min-height: 43px;
    border: 0;
    border-radius: 11px;
    padding: 0 14px;
    font-size: 12px;
    font-weight: 750;
    cursor: pointer;
    transition: transform .16s, box-shadow .16s, opacity .16s;
}

.note-delete-actions button:hover:not(:disabled) {
    transform: translateY(-1px)
}

.note-delete-actions button:disabled {
    opacity: .6;
    cursor: wait
}

.note-delete-cancel {
    background: #f1f3f8;
    color: #59657a
}

.note-delete-cancel:hover:not(:disabled) {
    background: #e9edf4
}

.note-delete-confirm {
    background: linear-gradient(135deg, #ef5966, #d9364a);
    color: #fff;
    box-shadow: 0 5px 13px #d9364a30
}

.note-delete-confirm:hover:not(:disabled) {
    box-shadow: 0 8px 18px #d9364a45
}

@keyframes noteDeleteIn {
    from {
        opacity: 0;
        transform: translateY(8px) scale(.97)
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1)
    }
}

@media (max-width: 480px) {
    .note-delete-modal {
        padding: 25px 19px 20px;
        border-radius: 18px
    }

    .note-delete-actions {
        flex-direction: column-reverse
    }
}
</style>
