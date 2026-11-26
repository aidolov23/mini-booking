<script setup lang="ts">
import { computed } from 'vue'

import type { Slot } from '@/types'
import { formatDate, slotTime } from '@/utils/datetime'

const props = defineProps<{
  slotItem: Slot
}>()

const emit = defineEmits<{
  book: [slot: Slot]
  cancel: [slot: Slot]
}>()

const timeRange = computed(
  () => `${slotTime(props.slotItem.starts_at)} – ${slotTime(props.slotItem.ends_at)}`,
)

// статус приходит с сервера, на клиенте не пересчитываем
const statusConfig = computed(() => {
  if (props.slotItem.status === 'free') return { label: 'Свободно', color: 'success' }
  if (props.slotItem.status === 'booked') return { label: 'Занято', color: 'error' }
  return { label: 'Прошло', color: 'default' }
})
</script>

<template>
  <v-card
    variant="outlined"
    class="fill-height"
    :class="{ 'slot-card--past': slotItem.status === 'past' }"
  >
    <v-card-item>
      <v-card-title class="text-subtitle-1">{{ timeRange }}</v-card-title>
      <v-card-subtitle>{{ formatDate(slotItem.starts_at) }}</v-card-subtitle>
      <template #append>
        <v-chip :color="statusConfig.color" variant="flat" size="small">
          {{ statusConfig.label }}
        </v-chip>
      </template>
    </v-card-item>
    <v-card-actions v-if="slotItem.status !== 'past'">
      <v-btn
        v-if="slotItem.status === 'free'"
        color="success"
        @click="emit('book', slotItem)"
      >
        Забронировать
      </v-btn>
      <v-btn v-else color="error" variant="tonal" @click="emit('cancel', slotItem)">
        Отменить
      </v-btn>
    </v-card-actions>
  </v-card>
</template>

<style scoped>
.slot-card--past {
  opacity: 0.55;
}
</style>
