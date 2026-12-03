<template>
    <section class="client-finance-panel">
        <div class="finance-head">
            <div><h4><i class="fa-solid fa-wallet"></i> Платежи и счета</h4>
                <p>Фактические поступления и выставленные счета по клиенту</p></div>
            <button class="finance-refresh" :disabled="loading" @click="load"><i class="fa-solid fa-rotate"
                                                                                 :class="{spin:loading}"></i></button>
        </div>
        <div v-if="error" class="finance-error">{{ error }}</div>

        <!-- НОВЫЙ БЛОК: Воронка по этапам -->
        <div class="funnel-stats" v-if="summary && summary.stages && summary.stages.length">
            <div class="funnel-stage" v-for="(stage, index) in summary.stages" :key="index">
                <div class="funnel-stage-header">
                    <span class="funnel-stage-title">{{ stage.title }}</span>
                    <span class="funnel-stage-count">{{ stage.count }}</span>
                </div>
                <div class="funnel-stage-sum">{{ money(stage.placement_total) }}</div>
            </div>
        </div>

        <div class="finance-summary" v-if="summary">
            <div><small>Оплачено клиентом</small><b>{{ money(summary.client_paid) }}</b></div>
            <div><small>Оплачено компанией</small><b>{{ money(summary.company_paid) }}</b></div>
            <div><small>Всего поступило</small><b>{{ money(summary.total_paid) }}</b></div>
        </div>

        <div class="finance-actions">
            <button class="finance-primary" @click="showPayment = !showPayment"><i class="fa-solid fa-plus"></i>
                Записать платёж
            </button>
            <button class="finance-secondary" @click="openInvoice"><i class="fa-solid fa-file-invoice"></i> Выставить
                счёт
            </button>
        </div>

        <form v-if="showPayment" class="finance-form" @submit.prevent="savePayment">
            <h5>Новый платёж</h5>
            <div class="finance-form-grid">
                <label>Кто оплатил<select v-model="payment.payer">
                    <option value="client">Клиент</option>
                    <option value="company">Наша компания</option>
                </select></label>
                <label>Сумма, ₽<input v-model.number="payment.amount" type="number" min="0.01" step="0.01"
                                      required></label>
                <label>Дата оплаты<input v-model="payment.paid_at" type="date" required></label>
                <label>Способ оплаты<select v-model="payment.method">
                    <option value="bank_transfer">Банковский перевод</option>
                    <option value="cash">Наличные</option>
                    <option value="card">Карта</option>
                    <option value="other">Другое</option>
                </select></label>
                <label class="wide">Назначение / комментарий<input v-model="payment.notes" type="text"
                                                                   placeholder="Например, предоплата по договору"></label>
                <label class="wide">Номер платёжного документа<input v-model="payment.reference" type="text"
                                                                     placeholder="Платёжное поручение, чек…"></label>
            </div>
            <div class="form-buttons">
                <button type="button" @click="showPayment=false">Отмена</button>
                <button type="submit" :disabled="saving">{{ saving ? 'Сохраняем…' : 'Сохранить платёж' }}</button>
            </div>
        </form>

        <div class="finance-list-block">
            <h5>История платежей <span>{{ payments.length }}</span></h5>
            <div v-if="!payments.length" class="finance-empty">Платежей пока нет</div>
            <article v-for="p in payments" :key="p.id" class="finance-row">
                <div class="finance-row-icon"><i class="fa-solid fa-arrow-down"></i></div>
                <div class="finance-row-main"><b>{{
                        p.payer === 'client' ? 'Оплата клиента' : 'Оплата нашей компании'
                    }}</b><small>{{ date(p.paid_at) }} · {{ methodLabel(p.method) }}<span
                    v-if="p.reference"> · {{ p.reference }}</span></small><small v-if="p.notes">{{ p.notes }}</small>
                </div>
                <strong>{{ money(p.amount) }}</strong>
            </article>
        </div>

        <div class="finance-list-block">
            <h5>Счета <span>{{ invoices.length }}</span></h5>
            <div v-if="!invoices.length" class="finance-empty">Счета ещё не выставлялись</div>
            <article v-for="inv in invoices" :key="inv.id" class="finance-row invoice-row">
                <div class="finance-row-icon invoice-icon"><i class="fa-solid fa-file-invoice"></i></div>
                <div class="finance-row-main"><b>{{ inv.number }}</b><small>{{ inv.issue_date }} · срок оплаты:
                    {{ inv.due_date || 'не указан' }}</small><small>{{ inv.recipient_name }} ·
                    {{ invoiceStatus(inv.status) }}</small></div>
                <strong>{{ money(inv.total) }}</strong>
                <button class="print-invoice" title="Печать счёта" @click="printInvoice(inv)"><i
                    class="fa-solid fa-print"></i></button>
            </article>
        </div>

        <div v-if="showInvoice" class="invoice-overlay" @click.self="showInvoice=false">
            <form class="invoice-modal" @submit.prevent="saveInvoice">
                <div class="invoice-modal-head">
                    <div><h4>Выставление счёта</h4>
                        <p>Сформируйте счёт для клиента</p></div>
                    <button type="button" @click="showInvoice=false"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="invoice-grid">
                    <label>Получатель<input v-model="invoice.recipient_name" required></label>
                    <label>ИНН<input v-model="invoice.recipient_inn" placeholder="Необязательно"></label>
                    <label class="wide">Адрес получателя<input v-model="invoice.recipient_address"></label>
                    <label>Дата счёта<input v-model="invoice.issue_date" type="date" required></label>
                    <label>Оплатить до<input v-model="invoice.due_date" type="date"></label>
                </div>
                <div class="invoice-items-head"><b>Позиции счёта</b>
                    <button type="button" @click="addItem"><i class="fa-solid fa-plus"></i> Добавить позицию</button>
                </div>
                <div v-for="(item,index) in invoice.items" :key="index" class="invoice-item">
                    <input v-model="item.description" placeholder="Наименование услуги" required>
                    <input v-model.number="item.quantity" type="number" min="0.01" step="0.01" placeholder="Кол-во"
                           required>
                    <input v-model.number="item.unit_price" type="number" min="0" step="0.01" placeholder="Цена"
                           required>
                    <b>{{ money(Number(item.quantity || 0) * Number(item.unit_price || 0)) }}</b>
                    <button type="button" @click="removeItem(index)" :disabled="invoice.items.length===1"><i
                        class="fa-solid fa-trash"></i></button>
                </div>
                <div class="invoice-grid tax-grid"><label>НДС, %<input v-model.number="invoice.tax_rate" type="number"
                                                                       min="0" max="100" step="0.01"></label><label>Примечание<input
                    v-model="invoice.notes"></label></div>
                <div class="invoice-total">Итого: <strong>{{ money(invoiceTotal) }}</strong></div>
                <div class="form-buttons">
                    <button type="button" @click="showInvoice=false">Отмена</button>
                    <button type="submit" :disabled="saving">{{ saving ? 'Сохраняем…' : 'Создать счёт' }}</button>
                </div>
            </form>
        </div>
    </section>
</template>

<script>
import axios from 'axios'

export default {
    name: 'ClientFinancePanel',
    props: {
        boardUuid: {type: String, required: true},
        clientId: {type: [Number, String], required: true},
        client: {type: Object, default: () => ({})}
    },
    data() {
        return {
            loading: false,
            saving: false,
            error: '',
            summary: null,
            payments: [],
            invoices: [],
            showPayment: false,
            showInvoice: false,
            payment: { payer: 'client', amount: null, paid_at: new Date().toISOString().slice(0,10), method: 'bank_transfer', notes: '', reference: '' },
            invoice: { recipient_name: this.client.company_name || this.client.contact_person || '', recipient_inn: '', recipient_address: this.client.address || '', issue_date: new Date().toISOString().slice(0,10), due_date: '', tax_rate: 0, notes: '', items: [{ description: this.client.placement_type || 'Услуги по размещению', quantity: 1, unit_price: Number(this.client.cost || 0) }] }
        }
    },
    computed: {
        invoiceSubtotal() { return this.invoice.items.reduce((s, i) => s + Number(i.quantity || 0) * Number(i.unit_price || 0), 0) },
        invoiceTotal() { return this.invoiceSubtotal * (1 + Number(this.invoice.tax_rate || 0) / 100) }
    },
    mounted() {
        this.load()
    },
    methods: {
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const { data } = await axios.get(`/api/boards/${this.boardUuid}/clients/${this.clientId}/finance`);
                // Теперь читаем data.summary, так как мы исправили контроллер
                this.summary = data.summary;
                this.payments = data.payments || [];
                this.invoices = data.invoices || [];
            } catch (e) {
                this.error = e.response?.data?.message || 'Не удалось загрузить платежи и счета.';
            } finally {
                this.loading = false;
            }
        },
        async savePayment() {
            this.saving = true;
            this.error = '';
            try {
                await axios.post(`/api/boards/${this.boardUuid}/clients/${this.clientId}/payments`, this.payment);
                this.payment = {
                    payer: 'client',
                    amount: null,
                    paid_at: new Date().toISOString().slice(0, 10),
                    method: 'bank_transfer',
                    notes: '',
                    reference: ''
                };
                this.showPayment = false;
                await this.load();
                this.$emit('updated')
            } catch (e) {
                this.error = e.response?.data?.message || 'Не удалось сохранить платёж.'
            } finally {
                this.saving = false
            }
        },
        openInvoice() {
            this.invoice.recipient_name = this.client.company_name || this.client.contact_person || '';
            this.invoice.recipient_address = this.client.address || '';
            this.invoice.items = [{
                description: this.client.placement_type || 'Услуги по размещению',
                quantity: 1,
                unit_price: Number(this.client.cost || 0)
            }];
            this.showInvoice = true
        },
        addItem() {
            this.invoice.items.push({description: '', quantity: 1, unit_price: 0})
        }, removeItem(i) {
            if (this.invoice.items.length > 1) this.invoice.items.splice(i, 1)
        },
        async saveInvoice() {
            this.saving = true;
            this.error = '';
            try {
                const {data} = await axios.post(`/api/boards/${this.boardUuid}/clients/${this.clientId}/invoices`, this.invoice);
                this.showInvoice = false;
                await this.load();
                if (data.invoice) this.printInvoice(data.invoice);
                this.$emit('updated')
            } catch (e) {
                this.error = e.response?.data?.message || 'Не удалось создать счёт.'
            } finally {
                this.saving = false
            }
        },
        printInvoice(inv) {
            const items = (inv.items || []).map(i => `<tr><td>${this.escape(i.description)}</td><td>${i.quantity}</td><td>${this.money(i.unit_price)}</td><td>${this.money(i.total)}</td></tr>`).join('');
            const html = `<!doctype html><html lang="ru"><meta charset="utf-8"><title>Счёт ${this.escape(inv.number)}</title><style>body{font:14px Arial;margin:40px;color:#222}h1{text-align:center}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border:1px solid #bbb;padding:10px;text-align:left}.total{text-align:right;font-size:20px;margin-top:24px}</style><h1>СЧЁТ НА ОПЛАТУ</h1><p><b>№ ${this.escape(inv.number)}</b> от ${this.escape(inv.issue_date)}</p><p>Плательщик: ${this.escape(inv.recipient_name)}<br>ИНН: ${this.escape(inv.recipient_inn || '—')}<br>Адрес: ${this.escape(inv.recipient_address || '—')}</p><table><thead><tr><th>Наименование</th><th>Кол-во</th><th>Цена</th><th>Сумма</th></tr></thead><tbody>${items}</tbody></table><div class="total">Итого: <b>${this.money(inv.total)}</b></div><p>${this.escape(inv.notes || '')}</p><script>window.onload=()=>window.print()<\/script></html>`;
            const w = window.open('', '_blank');
            if (w) {
                w.document.write(html);
                w.document.close()
            }
        },
        escape(v) {
            return String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[c]))
        },
        money(v) {
            return new Intl.NumberFormat('ru-RU', {style: 'currency', currency: 'RUB'}).format(Number(v || 0))
        }, date(v) {
            return v ? new Date(v).toLocaleDateString('ru-RU') : '—'
        }, methodLabel(v) {
            return ({bank_transfer: 'Перевод', cash: 'Наличные', card: 'Карта', other: 'Другое'})[v] || v
        }, invoiceStatus(v) {
            return ({draft: 'Черновик', issued: 'Выставлен', paid: 'Оплачен', cancelled: 'Отменён'})[v] || v
        }
    }
}
</script>

<style scoped>
.client-finance-panel {
    color: #29344a
}

.finance-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px
}

.finance-head h4 {
    font-size: 17px;
    margin: 0;
    font-weight: 750
}

.finance-head h4 i {
    color: #7478dc;
    margin-right: 8px
}

.finance-head p {
    font-size: 11px;
    color: #8b95a8;
    margin: 4px 0 0
}

.finance-refresh, .print-invoice, .invoice-modal-head > button {
    border: 1px solid #e4e8f0;
    background: #fff;
    border-radius: 8px;
    padding: 8px 10px;
    color: #68738a
}

.finance-summary {
    display: grid;
    grid-template-columns:repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 14px
}

.finance-summary > div {
    background: #f7f8fc;
    border: 1px solid #eaedf4;
    border-radius: 10px;
    padding: 12px
}

.finance-summary small {
    display: block;
    color: #8b95a8;
    font-size: 10px;
    margin-bottom: 5px
}

.finance-summary b {
    font-size: 16px
}

.finance-actions {
    display: flex;
    gap: 8px;
    margin-bottom: 16px
}

.finance-primary, .finance-secondary {
    border: 0;
    border-radius: 9px;
    padding: 10px 13px;
    font-size: 12px;
    font-weight: 700
}

.finance-primary {
    background: #666fd1;
    color: #fff
}

.finance-secondary {
    background: #edf1fb;
    color: #485b91
}

.finance-form {
    background: #f8f9fc;
    border: 1px solid #e8ebf2;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 18px
}

.finance-form h5, .finance-list-block h5 {
    font-size: 13px;
    font-weight: 750;
    margin: 0 0 12px
}

.finance-form-grid, .invoice-grid {
    display: grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap: 10px
}

.finance-form label, .invoice-grid label {
    display: flex;
    flex-direction: column;
    gap: 5px;
    font-size: 11px;
    color: #68738a
}

.finance-form input, .finance-form select, .invoice-grid input, .invoice-item input {
    border: 1px solid #dfe4ed;
    border-radius: 7px;
    padding: 9px;
    background: #fff;
    min-width: 0;
    font-size: 12px;
    color: #303b53
}

.wide {
    grid-column: 1/-1
}

.form-buttons {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 13px
}

.form-buttons button {
    border: 1px solid #dfe4ed;
    border-radius: 8px;
    padding: 9px 13px;
    background: #fff;
    color: #5d687e;
    font-size: 12px
}

.form-buttons button[type=submit] {
    background: #626dce;
    border-color: #626dce;
    color: white;
    font-weight: 700
}

.form-buttons button:disabled {
    opacity: .6
}

.finance-list-block {
    margin-top: 20px
}

.finance-list-block h5 span {
    display: inline-grid;
    place-items: center;
    min-width: 20px;
    height: 20px;
    background: #edf0fa;
    color: #6873bd;
    border-radius: 10px;
    margin-left: 5px;
    font-size: 10px
}

.finance-empty {
    padding: 18px;
    text-align: center;
    border: 1px dashed #e1e5ed;
    border-radius: 9px;
    color: #9aa3b4;
    font-size: 11px
}

.finance-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 2px;
    border-bottom: 1px solid #edf0f5
}

.finance-row-icon {
    width: 31px;
    height: 31px;
    border-radius: 9px;
    background: #eaf7ef;
    color: #329363;
    display: grid;
    place-items: center;
    flex: none
}

.invoice-icon {
    background: #eef1ff;
    color: #6670c9
}

.finance-row-main {
    flex: 1;
    min-width: 0
}

.finance-row-main b, .finance-row-main small {
    display: block
}

.finance-row-main b {
    font-size: 12px;
    color: #35415a
}

.finance-row-main small {
    font-size: 10px;
    color: #8c96a8;
    margin-top: 3px;
    overflow-wrap: anywhere
}

.finance-row > strong {
    font-size: 12px;
    white-space: nowrap
}

.print-invoice {
    padding: 6px 8px
}

.finance-error {
    background: #fff0ef;
    color: #b74e4e;
    padding: 10px;
    border-radius: 8px;
    font-size: 11px;
    margin-bottom: 12px
}

.invoice-overlay {
    position: fixed;
    inset: 0;
    background: #15203980;
    z-index: 3000;
    display: grid;
    place-items: center;
    padding: 15px
}

.invoice-modal {
    background: #fff;
    border-radius: 15px;
    width: min(760px, 100%);
    max-height: 92vh;
    overflow: auto;
    padding: 20px;
    box-shadow: 0 20px 70px #0003
}

.invoice-modal-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 17px
}

.invoice-modal-head h4 {
    font-size: 18px;
    margin: 0
}

.invoice-modal-head p {
    font-size: 11px;
    color: #8b95a8;
    margin: 4px 0 0
}

.invoice-items-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 20px 0 10px;
    font-size: 12px
}

.invoice-items-head button {
    border: 0;
    background: #eef0ff;
    color: #5c65bd;
    border-radius: 7px;
    padding: 7px 10px;
    font-size: 11px
}

.invoice-item {
    display: grid;
    grid-template-columns:minmax(120px, 1fr) 75px 100px 100px 30px;
    gap: 7px;
    align-items: center;
    margin-bottom: 8px
}

.invoice-item b {
    font-size: 11px
}

.invoice-item button {
    border: 0;
    background: transparent;
    color: #bd6464
}

.tax-grid {
    margin-top: 12px
}

.invoice-total {
    text-align: right;
    font-size: 13px;
    margin-top: 15px
}

.invoice-total strong {
    font-size: 20px;
    color: #333d69;
    margin-left: 10px
}

.spin {
    animation: sp .8s linear infinite
}

@keyframes sp {
    to {
        transform: rotate(360deg)
    }
}

@media (max-width: 600px) {
    .finance-summary {
        grid-template-columns:1fr
    }

    .finance-form-grid, .invoice-grid {
        grid-template-columns:1fr
    }

    .invoice-item {
        grid-template-columns:minmax(100px, 1fr) 55px 75px 75px 25px
    }

    .invoice-item input {
        padding: 7px 5px;
        font-size: 10px
    }
}

.client-finance-panel { color: #29344a }
.finance-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px }
.finance-head h4 { font-size: 17px; margin: 0; font-weight: 750 }
.finance-head h4 i { color: #7478dc; margin-right: 8px }
.finance-head p { font-size: 11px; color: #8b95a8; margin: 4px 0 0 }
.finance-refresh, .print-invoice, .invoice-modal-head > button { border: 1px solid #e4e8f0; background: #fff; border-radius: 8px; padding: 8px 10px; color: #68738a }
.finance-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px }
.finance-summary > div { background: #f7f8fc; border: 1px solid #eaedf4; border-radius: 10px; padding: 12px }
.finance-summary small { display: block; color: #8b95a8; font-size: 10px; margin-bottom: 5px }
.finance-summary b { font-size: 16px }
.finance-actions { display: flex; gap: 8px; margin-bottom: 16px }
.finance-primary, .finance-secondary { border: 0; border-radius: 9px; padding: 10px 13px; font-size: 12px; font-weight: 700 }
.finance-primary { background: #666fd1; color: #fff }
.finance-secondary { background: #edf1fb; color: #485b91 }
.finance-form { background: #f8f9fc; border: 1px solid #e8ebf2; border-radius: 12px; padding: 15px; margin-bottom: 18px }
.finance-form h5, .finance-list-block h5 { font-size: 13px; font-weight: 750; margin: 0 0 12px }
.finance-form-grid, .invoice-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px }
.finance-form label, .invoice-grid label { display: flex; flex-direction: column; gap: 5px; font-size: 11px; color: #68738a }
.finance-form input, .finance-form select, .invoice-grid input, .invoice-item input { border: 1px solid #dfe4ed; border-radius: 7px; padding: 9px; background: #fff; min-width: 0; font-size: 12px; color: #303b53 }
.wide { grid-column: 1 / -1 }
.form-buttons { display: flex; justify-content: flex-end; gap: 8px; margin-top: 13px }
.form-buttons button { border: 1px solid #dfe4ed; border-radius: 8px; padding: 9px 13px; background: #fff; color: #5d687e; font-size: 12px }
.form-buttons button[type=submit] { background: #626dce; border-color: #626dce; color: white; font-weight: 700 }
.form-buttons button:disabled { opacity: .6 }
.finance-list-block { margin-top: 20px }
.finance-list-block h5 span { display: inline-grid; place-items: center; min-width: 20px; height: 20px; background: #edf0fa; color: #6873bd; border-radius: 10px; margin-left: 5px; font-size: 10px }
.finance-empty { padding: 18px; text-align: center; border: 1px dashed #e1e5ed; border-radius: 9px; color: #9aa3b4; font-size: 11px }
.finance-row { display: flex; align-items: center; gap: 10px; padding: 11px 2px; border-bottom: 1px solid #edf0f5 }
.finance-row-icon { width: 31px; height: 31px; border-radius: 9px; background: #eaf7ef; color: #329363; display: grid; place-items: center; flex: none }
.invoice-icon { background: #eef1ff; color: #6670c9 }
.finance-row-main { flex: 1; min-width: 0 }
.finance-row-main b, .finance-row-main small { display: block }
.finance-row-main b { font-size: 12px; color: #35415a }
.finance-row-main small { font-size: 10px; color: #8c96a8; margin-top: 3px; overflow-wrap: anywhere }
.finance-row > strong { font-size: 12px; white-space: nowrap }
.print-invoice { padding: 6px 8px }
.finance-error { background: #fff0ef; color: #b74e4e; padding: 10px; border-radius: 8px; font-size: 11px; margin-bottom: 12px }
.invoice-overlay { position: fixed; inset: 0; background: #15203980; z-index: 3000; display: grid; place-items: center; padding: 15px }
.invoice-modal { background: #fff; border-radius: 15px; width: min(760px, 100%); max-height: 92vh; overflow: auto; padding: 20px; box-shadow: 0 20px 70px #0003 }
.invoice-modal-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 17px }
.invoice-modal-head h4 { font-size: 18px; margin: 0 }
.invoice-modal-head p { font-size: 11px; color: #8b95a8; margin: 4px 0 0 }
.invoice-items-head { display: flex; justify-content: space-between; align-items: center; margin: 20px 0 10px; font-size: 12px }
.invoice-items-head button { border: 0; background: #eef0ff; color: #5c65bd; border-radius: 7px; padding: 7px 10px; font-size: 11px }
.invoice-item { display: grid; grid-template-columns: minmax(120px, 1fr) 75px 100px 100px 30px; gap: 7px; align-items: center; margin-bottom: 8px }
.invoice-item b { font-size: 11px }
.invoice-item button { border: 0; background: transparent; color: #bd6464 }
.tax-grid { margin-top: 12px }
.invoice-total { text-align: right; font-size: 13px; margin-top: 15px }
.invoice-total strong { font-size: 20px; color: #333d69; margin-left: 10px }
.spin { animation: sp .8s linear infinite }
@keyframes sp { to { transform: rotate(360deg) } }

/* ========================================== */
/* НОВЫЕ СТИЛИ ДЛЯ ВОРОНКИ ЭТАПОВ             */
/* ========================================== */
.funnel-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
    margin-bottom: 18px;
    padding: 14px;
    background: #f8f9fc;
    border: 1px solid #e8ebf2;
    border-radius: 12px;
}

.funnel-stage {
    background: #ffffff;
    border: 1px solid #e4e8f0;
    border-radius: 10px;
    padding: 12px 10px;
    text-align: center;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    position: relative;
}

.funnel-stage:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(102, 111, 209, 0.1);
    border-color: #c5caf0;
}

/* Стрелочка между этапами (для десктопа) */
.funnel-stage:not(:last-child)::after {
    content: '›';
    position: absolute;
    right: -14px;
    top: 50%;
    transform: translateY(-50%);
    color: #b0b8cc;
    font-size: 20px;
    font-weight: bold;
    z-index: 2;
}

.funnel-stage-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.funnel-stage-title {
    font-size: 11px;
    font-weight: 700;
    color: #5d687e;
    text-align: left;
    flex: 1;
    padding-right: 6px;
    line-height: 1.2;
}

.funnel-stage-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 24px;
    background: #666fd1;
    color: #fff;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 800;
    flex-shrink: 0;
}

.funnel-stage-sum {
    font-size: 14px;
    font-weight: 800;
    color: #29344a;
    margin-top: 4px;
}

@media (max-width: 600px) {
    .finance-summary { grid-template-columns: 1fr }
    .finance-form-grid, .invoice-grid { grid-template-columns: 1fr }
    .invoice-item { grid-template-columns: minmax(100px, 1fr) 55px 75px 75px 25px }
    .invoice-item input { padding: 7px 5px; font-size: 10px }

    /* На мобильных убираем стрелочки и делаем этапы компактнее */
    .funnel-stats { grid-template-columns: repeat(2, 1fr) }
    .funnel-stage:not(:last-child)::after { display: none }
    .funnel-stage-header { flex-direction: column; align-items: flex-start; gap: 4px }
    .funnel-stage-count { align-self: flex-start; }
}
</style>
