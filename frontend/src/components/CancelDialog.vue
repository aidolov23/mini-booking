<script setup lang="ts">
import { computed } from 'vue'
import { useDisplay } from 'vuetify'

import type { Slot } from '@/types'
import { formatDate, slotTime } from '@/utils/datetime'

const props = defineProps<{
  modelValue: boolean
  slot: Slot | null
  submitting: boolean
  errorMessage: string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  confirm: []
}>()

const { smAndDown } = useDisplay()

const open = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const slotLabel = computed(() => {
  const slot = props.slot
  if (!slot) return ''
  return `${formatDate(slot.starts_at)}, ${slotTime(slot.starts_at)} – ${slotTime(slot.ends_at)}`
})
</script>

<template>
  <v-dialog v-model="open" :fullscreen="smAndDown" max-width="500">
    <v-card>
      <v-card-title>Отменить бронь?</v-card-title>
      <v-card-text>
        <p>Бронь на {{ slotLabel }} будет отменена.</p>
        <v-alert v-if="errorMessage" type="error" density="compact">
          {{ errorMessage }}
        </v-alert>
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" :disabled="submitting" @click="open = false">Назад</v-btn>
        <v-btn
          color="error"
          :loading="submitting"
          :disabled="submitting"
          @click="emit('confirm')"
        >
          Да, отменить
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
