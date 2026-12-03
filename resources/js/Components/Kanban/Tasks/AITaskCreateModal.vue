<template>
  <div class="ai-task-overlay" @click.self="$emit('close')">
    <div class="ai-task-modal">
      <header><div class="ai-task-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div><div><h3>AI создание задачи</h3><p>Опишите задачу обычным текстом — AI заполнит карточку</p></div><button class="ai-close" @click="$emit('close')"><i class="fa-solid fa-xmark"></i></button></header>
      <main>
        <section v-if="stage==='input'">
          <label>Описание задачи</label><textarea v-model="sourceText" rows="7" placeholder="Например: До 15 декабря подготовить коммерческое предложение для клиники Медлайн. Ответственный — Алексей. Высокий приоритет, нужно согласовать бюджет и отправить PDF. Добавить метки продажи и документы."></textarea>
          <p class="hint">AI попробует определить название, описание, приоритет, срок, метки и подзадачи. Все значения можно проверить перед сохранением.</p>
          <div class="actions"><button class="secondary" @click="$emit('close')">Отмена</button><button class="primary" :disabled="!sourceText.trim()||loading" @click="analyze"><i :class="loading?'fa-solid fa-spinner fa-spin':'fa-solid fa-wand-magic-sparkles'"></i> {{loading?'Анализируем…':'Разобрать текст'}}</button></div>
        </section>
        <section v-else>
          <div class="fields">
            <label class="wide">Название<input v-model="task.title"></label>
            <label class="wide">Описание<textarea v-model="task.description" rows="3"></textarea></label>
            <label>Приоритет<select v-model="task.priority"><option value="low">Низкий</option><option value="medium">Средний</option><option value="high">Высокий</option></select></label>
            <label>Срок<input v-model="task.due_date" type="date"></label>
            <label>Колонка<select v-model="columnId"><option v-for="col in columns" :key="col.id" :value="col.id">{{col.title}}</option></select></label>
            <label>Метки (через запятую)<input v-model="labelsText" placeholder="development, urgent"></label>
            <label class="wide">Подзадачи<textarea v-model="subtasksText" rows="3" placeholder="Одна подзадача на строку"></textarea></label>
          </div>
          <p class="hint">Проверьте автоматически заполненные поля. AI не назначает ответственного, если он не может однозначно определить пользователя.</p>
          <div class="actions"><button class="secondary" @click="stage='input'">Назад</button><button class="primary" :disabled="!task.title.trim()||!columnId||creating" @click="create"><i :class="creating?'fa-solid fa-spinner fa-spin':'fa-solid fa-check'"></i> {{creating?'Создаём…':'Создать задачу'}}</button></div>
        </section>
        <div v-if="error" class="error">{{error}}</div>
      </main>
    </div>
  </div>
</template>
<script>
import axios from 'axios'
export default {
  props:{boardUuid:{type:String,required:true},columns:{type:Array,default:()=>[]}},emits:['close','created'],
  data(){return{sourceText:'',stage:'input',loading:false,creating:false,error:'',columnId:this.columns[0]?.id||null,task:{title:'',description:'',priority:'medium',due_date:'',labels:[],subtasks:[]},labelsText:'',subtasksText:''}},
  methods:{
    async analyze(){this.loading=true;this.error='';try{const {data}=await axios.post('/api/ai/tasks/analyze',{text:this.sourceText,board_uuid:this.boardUuid});const x=data.task||data.data||data;this.task={title:x.title||'',description:x.description||'',priority:['low','medium','high','urgent'].includes(x.priority)?x.priority:'medium',due_date:x.due_date||'',labels:Array.isArray(x.labels)?x.labels:[],subtasks:Array.isArray(x.subtasks)?x.subtasks:[]};this.labelsText=this.task.labels.join(', ');this.subtasksText=this.task.subtasks.map(s=>typeof s==='string'?s:s.title||s.name||'').filter(Boolean).join('\n');if(x.column_id&&this.columns.some(c=>String(c.id)===String(x.column_id)))this.columnId=x.column_id;this.stage='preview'}catch(e){this.error=e.response?.data?.message||e.message||'Не удалось разобрать задачу. Проверьте подключение AI.'}finally{this.loading=false}},
    async create(){this.creating=true;this.error='';try{const payload={title:this.task.title.trim(),description:this.task.description,priority:this.task.priority,due_date:this.task.due_date||null,column_id:this.columnId,type:1,labels:this.labelsText.split(',').map(x=>x.trim()).filter(Boolean),subtasks:this.subtasksText.split('\n').map(x=>x.trim()).filter(Boolean),tag_ids:[],custom_data:{ai_generated:true}};const {data}=await axios.post(`/api/boards/${this.boardUuid}/tasks`,payload);this.$emit('created',data);this.$emit('close')}catch(e){this.error=e.response?.data?.message||'Не удалось создать задачу'}finally{this.creating=false}}
  }
}
</script>
<style scoped>
.ai-task-overlay{position:fixed;inset:0;z-index:3100;background:#10182bcc;backdrop-filter:blur(5px);display:grid;place-items:center;padding:16px}.ai-task-modal{width:min(720px,96vw);max-height:92vh;overflow:auto;background:#fff;border-radius:18px;color:#172033;box-shadow:0 24px 80px #0004}.ai-task-modal header{display:flex;align-items:center;gap:13px;padding:20px 24px;border-bottom:1px solid #e8edf4}.ai-task-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:linear-gradient(135deg,#6675f5,#8c50db);color:#fff}.ai-task-modal h3{margin:0;font-size:18px}.ai-task-modal header p{margin:4px 0 0;color:#7a8497;font-size:12px}.ai-close{margin-left:auto;border:0;border-radius:9px;width:34px;height:34px;background:#f1f3f8;cursor:pointer}.ai-task-modal main{padding:22px 24px}.ai-task-modal label{display:block;font-size:12px;font-weight:700;color:#5e6a80}.ai-task-modal textarea,.ai-task-modal input,.ai-task-modal select{display:block;box-sizing:border-box;width:100%;margin-top:6px;border:1px solid #dce2ec;border-radius:9px;padding:10px;background:#fafbfe;color:#172033;font:inherit;font-weight:400;outline:none}.ai-task-modal textarea{resize:vertical}.fields{display:grid;grid-template-columns:1fr 1fr;gap:13px}.fields .wide{grid-column:1/-1}.hint{font-size:12px;color:#7b879a;line-height:1.5;margin:12px 0}.actions{display:flex;justify-content:flex-end;gap:9px;margin-top:18px}.actions button{border:0;border-radius:9px;padding:11px 15px;font-weight:700;cursor:pointer}.actions button:disabled{opacity:.5;cursor:not-allowed}.actions .primary{background:linear-gradient(135deg,#6675f5,#8155dd);color:white}.actions .secondary{background:#f0f2f7;color:#465166}.error{margin-top:14px;padding:10px;border-radius:8px;background:#fff0f0;color:#b83845;font-size:13px}@media(max-width:600px){.fields{grid-template-columns:1fr}.fields .wide{grid-column:auto}.ai-task-modal main{padding:16px}.actions{flex-direction:column-reverse}.actions button{width:100%}}
</style>
