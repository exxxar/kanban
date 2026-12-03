
<template>
    <div class="my-2">
        <h5 class="mb-3">Информация о клиенте</h5>

        <div v-if="clientData" class="client-info">
            <ul class="list-group">
                <li class="list-group-item">
                    <strong>Телефон:</strong>
                    {{ clientData.phone || 'Не указан' }}
                </li>
                <li class="list-group-item">
                    <strong>Email:</strong>
                    {{ clientData.email || 'Не указан' }}
                </li>
                <li class="list-group-item">
                    <strong>Город:</strong>
                    {{ clientData.city || 'Не указан' }}
                </li>
                <li class="list-group-item">
                    <strong>Компания:</strong>
                    {{ clientData.company || 'Не указана' }}
                </li>
                <li class="list-group-item">
                    <strong>Должность:</strong>
                    {{ clientData.position || 'Не указана' }}
                </li>
                <li class="list-group-item">
                    <strong>Заметки:</strong>
                    {{ clientData.notes || 'Нет заметок' }}
                </li>
            </ul>
        </div>

        <div v-else class="alert alert-warning mb-0">
            <i class="fa-solid fa-circle-exclamation me-2"></i>
            Информация о клиенте отсутствует.
        </div>
    </div>
</template>

<script>
export default {
    props: {
        card: {
            type: Object,
            default: () => ({})
        }
    },

    computed: {
        clientData() {
            return this.card?.data || null
        }
    }
}
</script>
