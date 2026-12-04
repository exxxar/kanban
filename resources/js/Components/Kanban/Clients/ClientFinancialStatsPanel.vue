<template>
  <section class="financial-stats">
    <div class="stats-heading">
      <div>
        <h3><i class="fa-solid fa-chart-pie"></i> Финансовая статистика</h3>
        <p>Сводка по клиентским сделкам текущей доски</p>
      </div>
      <button class="stats-refresh" :disabled="loading" @click="load">
        <i class="fa-solid fa-rotate" :class="{ spinning: loading }"></i>
        Обновить
      </button>
    </div>

    <div v-if="error" class="stats-error"><i class="fa-solid fa-circle-exclamation"></i> {{ error }}</div>
    <div v-if="loading && !stats" class="stats-loading"><i class="fa-solid fa-spinner spinning"></i> Загружаем статистику…</div>

    <template v-if="stats">
      <div class="stats-kpis">
        <article class="stats-kpi"><span class="kpi-icon purple"><i class="fa-solid fa-users"></i></span><div><small>Клиентов / сделок</small><strong>{{ number(stats.clients_count) }}</strong></div></article>
        <article class="stats-kpi"><span class="kpi-icon blue"><i class="fa-solid fa-bullseye"></i></span><div><small>Стоимость размещения</small><strong>{{ money(stats.placement_total) }}</strong></div></article>
        <article class="stats-kpi"><span class="kpi-icon green"><i class="fa-solid fa-user-check"></i></span><div><small>План оплаты клиентов</small><strong>{{ money(stats.client_payment_total) }}</strong></div></article>
        <article class="stats-kpi"><span class="kpi-icon orange"><i class="fa-solid fa-building"></i></span><div><small>План оплаты компании</small><strong>{{ money(stats.company_payment_total) }}</strong></div></article>
        <article class="stats-kpi"><span class="kpi-icon green"><i class="fa-solid fa-money-bill-transfer"></i></span><div><small>Фактически поступило</small><strong>{{ money(stats.actual_paid_total) }}</strong></div></article>
        <article class="stats-kpi"><span class="kpi-icon orange"><i class="fa-solid fa-hourglass-half"></i></span><div><small>Остаток к оплате</small><strong>{{ money(stats.outstanding_total) }}</strong></div></article>
      </div>

      <div class="stats-grid">
        <article class="stats-card">
          <div class="stats-card-title"><h4>Статусы оплаты</h4><span>{{ number(stats.clients_count) }} сделок</span></div>
          <div v-for="item in stats.payment_statuses" :key="item.key" class="status-row">
            <div class="status-label"><span class="status-dot" :class="item.key"></span>{{ item.label }}<b>{{ item.count }}</b></div>
            <div class="status-track"><span :class="item.key" :style="{ width: percent(item.count) + '%' }"></span></div>
          </div>
        </article>
        <article class="stats-card">
          <div class="stats-card-title"><h4>Документы</h4><span>Готовность сделок</span></div>
          <div class="document-stat"><div><i class="fa-solid fa-file-contract"></i><span>Договоры подписаны</span></div><strong>{{ stats.contracts_signed }} <small>/ {{ stats.clients_count }}</small></strong></div>
          <div class="document-stat"><div><i class="fa-solid fa-file-circle-check"></i><span>Акты подписаны</span></div><strong>{{ stats.acts_signed }} <small>/ {{ stats.clients_count }}</small></strong></div>
          <div class="document-stat"><div><i class="fa-solid fa-paper-plane"></i><span>Договоры отправлены</span></div><strong>{{ stats.contracts_sent }}</strong></div>
          <div class="document-stat"><div><i class="fa-solid fa-paper-plane"></i><span>Акты отправлены</span></div><strong>{{ stats.acts_sent }}</strong></div>
        </article>
        <article class="stats-card">
          <div class="stats-card-title"><h4>Типы клиентов</h4><span>Распределение</span></div>
          <div v-for="item in stats.client_types" :key="item.key" class="type-row">
            <div><span>{{ item.label }}</span><b>{{ item.count }}</b></div>
            <div class="status-track"><span :class="item.key" :style="{ width: percent(item.count) + '%' }"></span></div>
          </div>
        </article>
        <article class="stats-card stages-card">
            <div class="stats-card-title">
                <h4>Сделки по этапам воронки</h4>
                <span>{{ stats.stages?.length || 0 }} этапов</span>
            </div>
            <div v-if="stats.stages?.length" class="stage-list">
            <div v-for="stage in stats.stages" :key="stage.title" class="stage-row"><span class="stage-name">{{ stage.title }}</span><div class="stage-track"><span :style="{ width: percent(stage.count) + '%' }"></span></div><b>{{ stage.count }}</b><small>{{ money(stage.placement_total) }}</small></div>
          </div>
          <p v-else class="stats-empty">Пока нет клиентских сделок</p>
        </article>
      </div>
      <p class="stats-footnote"><i class="fa-solid fa-circle-info"></i> Фактические поступления и остаток рассчитываются по журналу платежей. Плановые суммы берутся из карточек клиентов; вносите каждый платёж в карточке соответствующего клиента.</p>
    </template>
  </section>
</template>

<script>
import axios from 'axios'
export default {
  name: 'ClientFinancialStatsPanel',
  props: { boardUuid: { type: String, required: true } },
  data() { return { stats: null, loading: false, error: '' } },
  mounted() { this.load() },
  methods: {

      async load() {
          this.loading = true
          this.error = ''

          try {
              const { data } = await axios.get(
                  `/api/boards/${this.boardUuid}/financial-stats`
              )

              const raw = data.summary || data.stats || data

              this.stats = {
                  clients_count: Number(raw.clients_count || 0),
                  placement_total: Number(raw.placement_total || 0),
                  client_payment_total: Number(raw.client_payment_total || 0),
                  company_payment_total: Number(raw.company_payment_total || 0),
                  actual_client_paid: Number(raw.actual_client_paid || 0),
                  actual_company_paid: Number(raw.actual_company_paid || 0),
                  actual_paid_total: Number(raw.actual_paid_total || 0),
                  outstanding_total: Number(raw.outstanding_total || 0),

                  payment_statuses: Array.isArray(raw.payment_statuses)
                      ? raw.payment_statuses
                      : [],

                  client_types: Array.isArray(raw.client_types)
                      ? raw.client_types
                      : [],

                  contracts_signed: Number(raw.contracts_signed || 0),
                  contracts_sent: Number(raw.contracts_sent || 0),
                  acts_signed: Number(raw.acts_signed || 0),
                  acts_sent: Number(raw.acts_sent || 0),

                  stages: Array.isArray(raw.stages)
                      ? raw.stages
                      : []
              }

              this.stats.payment_statuses = Array.isArray(this.stats.payment_statuses)
                  ? this.stats.payment_statuses
                  : []

              this.stats.client_types = Array.isArray(this.stats.client_types)
                  ? this.stats.client_types
                  : []

              this.stats.stages = Array.isArray(this.stats.stages)
                  ? this.stats.stages
                  : []

          } catch (e) {
              console.error('Ошибка загрузки финансовой статистики:', e)

              this.error = e.response?.data?.message
                  || 'Не удалось загрузить финансовую статистику.'

          } finally {
              this.loading = false
          }
      },

      number(value) { return new Intl.NumberFormat('ru-RU').format(Number(value || 0)) },
    money(value) { return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(Number(value || 0)) },
    percent(value) { return this.stats?.clients_count ? Math.min(100, Number(value || 0) / Number(this.stats.clients_count) * 100) : 0 }
  }
}
</script>

<style scoped>
.financial-stats{padding:4px 2px 28px;color:#27324a}.stats-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:4px 0 18px}.stats-heading h3{margin:0;font-size:19px;font-weight:750;color:#202b45}.stats-heading h3 i{color:#7478dc;margin-right:8px}.stats-heading p{margin:5px 0 0;color:#8a94a8;font-size:12px}.stats-refresh{border:1px solid #e3e7f0;background:#fff;border-radius:9px;padding:9px 13px;color:#59647c;font-size:12px;font-weight:650}.stats-refresh:disabled{opacity:.6}.stats-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}.stats-kpi{display:flex;align-items:center;gap:12px;min-width:0;background:#fff;border:1px solid #e8ebf2;border-radius:14px;padding:16px;box-shadow:0 3px 12px #25365a08}.kpi-icon{width:39px;height:39px;display:grid;place-items:center;flex:none;border-radius:11px;font-size:15px}.kpi-icon.purple{background:#f0efff;color:#7470d8}.kpi-icon.blue{background:#eaf3ff;color:#4384d5}.kpi-icon.green{background:#eaf8f0;color:#369765}.kpi-icon.orange{background:#fff3e7;color:#d88b3b}.stats-kpi small{display:block;color:#8b95a8;font-size:11px;margin-bottom:5px}.stats-kpi strong{display:block;font-size:19px;line-height:1.2;color:#26324a;overflow-wrap:anywhere}.stats-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.stats-card{background:#fff;border:1px solid #e8ebf2;border-radius:14px;padding:17px;min-width:0}.stats-card-title{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:17px}.stats-card-title h4{margin:0;color:#303b53;font-size:13px;font-weight:750}.stats-card-title>span{font-size:10px;color:#9aa3b4}.status-row,.type-row{margin:0 0 14px}.status-label,.type-row>div:first-child{display:flex;align-items:center;gap:8px;font-size:11px;color:#69748a;margin-bottom:7px}.status-label b,.type-row b{margin-left:auto;color:#344058}.status-dot{width:8px;height:8px;border-radius:50%;background:#aab2c2}.status-dot.paid{background:#36a36b}.status-dot.partial{background:#e2a33e}.status-dot.pending{background:#5b91db}.status-dot.unpaid{background:#dc6a6a}.status-track,.stage-track{height:7px;border-radius:10px;background:#f0f2f6;overflow:hidden}.status-track span,.stage-track span{height:100%;display:block;border-radius:10px;background:#9ba2b5}.status-track span.paid{background:#43ad78}.status-track span.partial{background:#e7ad4d}.status-track span.pending{background:#6599df}.status-track span.unpaid{background:#df7777}.status-track span.placement_copay{background:#4b9bd5}.status-track span.our_business{background:#7c79d9}.document-stat{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #f0f2f6;color:#69748a;font-size:11px}.document-stat:last-child{border:0}.document-stat>div{display:flex;align-items:center;gap:8px}.document-stat i{color:#8b91c9}.document-stat strong{color:#35415a;font-size:13px}.document-stat small{font-weight:500;color:#9ba4b5}.stage-list{display:grid;gap:12px}.stage-row{display:grid;grid-template-columns:minmax(90px,1fr) minmax(70px,1.3fr) 25px minmax(90px,.8fr);align-items:center;gap:9px;font-size:10px}.stage-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#68738a}.stage-track{height:8px}.stage-track span{background:linear-gradient(90deg,#777be0,#63a4d8)}.stage-row b{text-align:right;color:#344058}.stage-row small{text-align:right;color:#8993a6;white-space:nowrap}.stats-footnote{display:flex;gap:8px;align-items:flex-start;margin:14px 2px 0;color:#8993a6;font-size:10px;line-height:1.5}.stats-footnote i{margin-top:2px;color:#7e88b8}.stats-error{padding:12px;border-radius:9px;background:#fff0ef;color:#b74e4e;font-size:12px;margin-bottom:12px}.stats-loading,.stats-empty{padding:25px;text-align:center;color:#8c96a8;font-size:12px}.spinning{animation:spin 1s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:900px){.stats-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:620px){.stats-grid{grid-template-columns:1fr}.stats-kpi{padding:12px;gap:9px}.stats-kpi strong{font-size:16px}.kpi-icon{width:34px;height:34px}.stage-row{grid-template-columns:minmax(75px,1fr) minmax(45px,1fr) 20px}.stage-row small{display:none}.stats-heading h3{font-size:16px}}
</style>
