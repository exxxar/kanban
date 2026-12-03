<template>
  <div class="ai-import-overlay" @click.self="$emit('close')">
    <div class="ai-import-modal">
      <header class="ai-import-header">
        <div class="ai-import-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
        <div><h3>AI создание карточек клиентов</h3><p>Вставьте текст, переписку или список контактов</p></div>
        <button class="ai-import-close" @click="$emit('close')"><i class="fa-solid fa-xmark"></i></button>
      </header>
      <div class="ai-import-body">
        <section v-if="stage === 'input'">
          <label class="ai-label">Исходный текст</label>
          <textarea v-model="sourceText" class="ai-textarea" placeholder="Например: Иван Петров из ООО СтройГрупп, телефон +7..., интересуется автоматизацией отдела продаж. Познакомились на выставке..." rows="8"></textarea>
          <div class="ai-hint"><i class="fa-solid fa-circle-info"></i> AI выделит контакты и данные по сделке. Можно вставлять сразу несколько контактов.</div>
          <div class="ai-footer"><button class="ai-btn secondary" @click="$emit('close')">Отмена</button><button class="ai-btn primary" :disabled="!sourceText.trim() || loading" @click="analyze"><i :class="loading ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-wand-magic-sparkles'"></i> {{ loading ? 'Анализируем…' : 'Разобрать текст' }}</button></div>
        </section>
        <section v-else>
          <div class="ai-results-top"><div><b>Найдено карточек: {{ records.length }}</b><p>Проверьте данные перед созданием</p></div><button class="ai-btn secondary small" @click="stage='input'">Изменить текст</button></div>
          <div class="ai-records">
            <article v-for="(record, index) in records" :key="index" class="ai-record">
              <div class="ai-record-title"><span>Клиент {{ index + 1 }}</span><button class="ai-remove" @click="records.splice(index,1)" title="Удалить"><i class="fa-solid fa-trash"></i></button></div>
              <div v-if="record.duplicate" class="ai-duplicate-warning">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div><strong>Возможный дубликат</strong><small>Совпадение по {{ duplicateLabel(record.duplicate.match_type) }} с карточкой «{{ record.duplicate.matched_task?.title || record.duplicate.matched_task?.client?.company_name || 'существующий клиент' }}»</small>
                  <small v-if="record.duplicate.matched_task?.client?.phone">Телефон: {{ record.duplicate.matched_task.client.phone }}</small>
                </div>
                <label class="ai-duplicate-override"><input type="checkbox" v-model="record.create_duplicate"> Создать всё равно</label>
              </div>
              <div class="ai-fields">
                <label>Компания<input v-model="record.company_name"></label>
                <label>Контактное лицо<input v-model="record.contact_person"></label>
                <label>Телефон<input v-model="record.phone"></label>
                <label>Источник<input v-model="record.source"></label>
                <label>Адрес<input v-model="record.address"></label>
                <label>Тип / услуга<input v-model="record.placement_type"></label>
                <label>Стоимость<input v-model.number="record.cost" type="number" min="0"></label>
                <label>Партнёр<input v-model="record.partner"></label>
                <label class="wide">Комментарий по сделке<textarea v-model="record.deal_comment" rows="2"></textarea></label>
              </div>
              <div v-if="record.confidence != null" class="ai-confidence">Уверенность AI: {{ Math.round(record.confidence * 100) }}%</div>
            </article>
          </div>
          <label class="ai-label">Колонка для новых карточек</label>
          <select v-model="columnId" class="ai-select"><option v-for="col in columns" :key="col.id" :value="col.id">{{ col.title }}</option></select>
          <div class="ai-footer"><button class="ai-btn secondary" @click="$emit('close')">Отмена</button><button class="ai-btn primary" :disabled="!createableCount || !columnId || creating" @click="create"><i :class="creating ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check'"></i> {{ creating ? `Создание ${createdCount}/${createableCount}…` : `Создать ${createableCount} карточек` }}</button></div>
        </section>
        <div v-if="error" class="ai-error"><i class="fa-solid fa-triangle-exclamation"></i> {{ error }}</div>
      </div>
    </div>
  </div>
</template>
<script>
import axios from 'axios'
export default {
  props: { boardUuid: {type:String,required:true}, columns:{type:Array,default:()=>[]} },
  emits:['close','created'],
  data(){return {sourceText:'',stage:'input',loading:false,creating:false,checkingDuplicates:false,createdCount:0,records:[],columnId:this.columns[0]?.id||null,error:''}},
  computed:{ createableCount(){return this.records.filter(r=>!r.duplicate||r.create_duplicate).length} },
  methods:{
    async analyze(){this.loading=true;this.error='';try{
      const {data}=await axios.post('/api/ai/clients/analyze',{text:this.sourceText,board_uuid:this.boardUuid})
      const raw=data.clients||data.records||data.data||data
      this.records=(Array.isArray(raw)?raw:[raw]).filter(Boolean).map(x=>({company_name:x.company_name||x.company||'',contact_person:x.contact_person||x.name||x.full_name||'',phone:x.phone||'',source:x.source||'AI импорт',address:x.address||'',placement_type:x.placement_type||x.service||x.category||'',cost:x.cost??null,client_type:x.client_type||'our_business',client_payment_amount:x.client_payment_amount??null,company_payment_amount:x.company_payment_amount??null,payment_status:x.payment_status||'unpaid',contract_status:x.contract_status||'not_prepared',act_status:x.act_status||'not_prepared',partner:x.partner||'',deal_comment:x.deal_comment||x.comment||x.notes||'',links:Array.isArray(x.links)?x.links:[],custom_data:x.custom_data||{},confidence:x.confidence??null,duplicate:null,create_duplicate:false}))
      if(!this.records.length)throw new Error('AI не смог найти контакты. Попробуйте подробнее описать текст.')
      this.stage='preview'
      this.checkingDuplicates=true
      try {
        const check=await axios.post('/api/ai/clients/check-duplicates',{board_uuid:this.boardUuid,clients:this.records.map(({company_name,contact_person,phone})=>({company_name,contact_person,phone}))})
        ;(check.data.duplicates||[]).forEach(item=>{if(item.is_duplicate&&this.records[item.index])this.records[item.index].duplicate=item})
        // Также выявляем повторы внутри текущего импортируемого набора.
        const norm = value => String(value||'').toLowerCase().replace(/[^\p{L}\p{N}]/gu,'')
        const phoneNorm = value => String(value||'').replace(/\D/g,'').slice(-10)
        this.records.forEach((record,index)=>{
          if(record.duplicate) return
          const phone=phoneNorm(record.phone), company=norm(record.company_name), person=norm(record.contact_person)
          const prior=this.records.slice(0,index).find(other=>{
            const otherPhone=phoneNorm(other.phone), otherCompany=norm(other.company_name), otherPerson=norm(other.contact_person)
            return (phone.length>=10&&phone===otherPhone)||(company.length>=4&&company===otherCompany)||(person.length>=5&&person===otherPerson&&(!company||!otherCompany||company===otherCompany))
          })
          if(prior) record.duplicate={is_duplicate:true,match_type:phone.length>=10&&phone===phoneNorm(prior.phone)?'phone':company&&company===norm(prior.company_name)?'company':'contact',matched_task:{title:'Дубликат в текущем импорте',client:{company_name:prior.company_name,contact_person:prior.contact_person,phone:prior.phone}}}
        })
      } catch (checkError) {
        this.error='Не удалось проверить дубликаты. Проверьте соединение или повторите анализ.'
      } finally { this.checkingDuplicates=false }
    }catch(e){this.error=e.response?.data?.message||e.message||'Ошибка анализа. Проверьте подключение AI.'}finally{this.loading=false}},
    duplicateLabel(type){return ({phone:'телефону',company:'названию компании',contact:'контактному лицу'})[type]||'данным'},
    async create(){this.creating=true;this.error='';this.createdCount=0;const eligible=this.records.filter(r=>!r.duplicate||r.create_duplicate);try{for(const r of eligible){const payload={title:r.company_name||r.contact_person||'Новый клиент',column_id:this.columnId,type:2,priority:'low',description:'',due_date:null,labels:[],subtasks:[],tag_ids:[],client:{company_name:r.company_name,contact_person:r.contact_person,phone:r.phone,source:r.source,address:r.address,placement_type:r.placement_type,cost:r.cost,client_type:r.client_type,client_payment_amount:r.client_payment_amount,company_payment_amount:r.company_payment_amount,payment_status:r.payment_status,contract_status:r.contract_status,act_status:r.act_status,partner:r.partner,deal_comment:r.deal_comment,links:r.links,custom_data:r.custom_data||{}}};const {data}=await axios.post(`/api/boards/${this.boardUuid}/tasks`,payload);this.$emit('created',data);this.createdCount++}this.$emit('close')}catch(e){this.error=e.response?.data?.message||`Создано ${this.createdCount} из ${eligible.length}. Ошибка при создании следующей карточки.`}finally{this.creating=false}}
  }
}
</script>
<style scoped>
.ai-import-overlay{position:fixed;inset:0;z-index:3000;background:rgba(12,18,35,.68);backdrop-filter:blur(5px);display:flex;align-items:center;justify-content:center;padding:16px}.ai-import-modal{width:min(900px,96vw);max-height:92vh;overflow:hidden;background:#fff;border-radius:20px;box-shadow:0 24px 80px #0004;color:#172033;display:flex;flex-direction:column}.ai-import-header{display:flex;align-items:center;gap:14px;padding:22px 24px;border-bottom:1px solid #e8edf4}.ai-import-icon{width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#6675f5,#8c50db);color:white;display:grid;place-items:center;font-size:19px}.ai-import-header h3{margin:0;font-size:19px;font-weight:750}.ai-import-header p{margin:4px 0 0;color:#7a8497;font-size:13px}.ai-import-close{margin-left:auto;border:0;background:#f2f4f8;border-radius:9px;width:34px;height:34px;cursor:pointer}.ai-import-body{padding:22px 24px;overflow:auto}.ai-label{display:block;font-weight:700;font-size:13px;margin:0 0 8px}.ai-textarea,.ai-select{width:100%;border:1px solid #dce2ec;border-radius:11px;padding:12px;background:#fafbfe;outline:none;color:#172033}.ai-textarea:focus,.ai-select:focus{border-color:#7778ee;box-shadow:0 0 0 3px #7778ee18}.ai-hint{margin-top:10px;font-size:12px;color:#7b879a}.ai-hint i{color:#7778ee;margin-right:5px}.ai-footer{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}.ai-btn{border:0;border-radius:10px;padding:11px 16px;font-weight:700;cursor:pointer;display:inline-flex;gap:8px;align-items:center}.ai-btn:disabled{opacity:.5;cursor:not-allowed}.ai-btn.primary{background:linear-gradient(135deg,#6675f5,#8155dd);color:white}.ai-btn.secondary{background:#f0f2f7;color:#465166}.ai-btn.small{padding:8px 11px;font-size:12px}.ai-results-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}.ai-results-top p{margin:4px 0;color:#7b879a;font-size:13px}.ai-records{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px}.ai-record{border:1px solid #e5e9f1;border-radius:14px;padding:14px}.ai-record-title{display:flex;justify-content:space-between;color:#4f5b73;font-size:13px;font-weight:700;margin-bottom:10px}.ai-remove{border:0;background:#fff0f0;color:#d34b54;border-radius:7px;padding:5px 8px;cursor:pointer}.ai-fields{display:grid;grid-template-columns:1fr 1fr;gap:9px}.ai-fields label{font-size:11px;font-weight:700;color:#667187}.ai-fields input,.ai-fields textarea{display:block;width:100%;box-sizing:border-box;margin-top:4px;border:1px solid #e0e5ed;border-radius:8px;padding:8px;font-size:12px;outline:none}.ai-fields .wide{grid-column:1/-1}.ai-confidence{margin-top:8px;font-size:11px;color:#929bad}.ai-duplicate-warning{display:flex;align-items:flex-start;gap:9px;padding:10px;margin-bottom:10px;background:#fff7e6;border:1px solid #f3d28b;border-radius:10px;color:#8a5a00}.ai-duplicate-warning>i{margin-top:2px}.ai-duplicate-warning div{display:flex;flex-direction:column;gap:3px;flex:1}.ai-duplicate-warning small{font-size:11px;color:#86651c}.ai-duplicate-override{display:flex;align-items:center;gap:5px;font-size:11px;white-space:nowrap;cursor:pointer}.ai-duplicate-override input{accent-color:#d58b14}.ai-error{margin-top:14px;padding:10px 12px;border-radius:9px;background:#fff1f1;color:#b83845;font-size:13px}@media(max-width:650px){.ai-import-header{padding:16px}.ai-import-body{padding:16px}.ai-records{grid-template-columns:1fr}.ai-fields{grid-template-columns:1fr}.ai-fields .wide{grid-column:auto}.ai-footer{flex-direction:column-reverse}.ai-footer .ai-btn{justify-content:center}}
</style>
