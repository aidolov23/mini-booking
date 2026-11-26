<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { VForm } from 'vuetify/components'
import { useDisplay } from 'vuetify'

import type { BookingPayload, FieldErrors, Slot } from '@/types'
import { formatDate, slotTime } from '@/utils/datetime'

const props = defineProps<{
  modelValue: boolean
  slot: Slot | null
  submitting: boolean
  fieldErrors: FieldErrors
  errorMessage: string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [payload: BookingPayload]
}>()

const { smAndDown } = useDisplay()

const open = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const form = ref<InstanceType<typeof VForm> | null>(null)
const name = ref('')
const email = ref('')

const nameRules = [(value: string) => !!value?.trim() || 'Укажите имя']
const emailRules = [
  (value: string) => !!value || 'Укажите email',
  (value: string) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) || 'Некорректный email',
]

// при каждом открытии диалога поля начинаются пустыми
watch(open, (value) => {
  if (value) {
    name.value = ''
    email.value = ''
  }
})

const slotLabel = computed(() => {
  const slot = props.slot
  if (!slot) return ''
  return `${formatDate(slot.starts_at)}, ${slotTime(slot.starts_at)} – ${slotTime(slot.ends_at)}`
})

// у slot_id нет своего поля — показываем отдельно
const slotErrors = computed(() => props.fieldErrors.slot_id ?? [])

async function onSubmit() {
  const result = await form.value?.validate()
  if (!result?.valid || !props.slot) return
  emit('submit', {
    slot_id: props.slot.id,
    customer_name: name.value.trim(),
    customer_email: email.value.trim(),
  })
}
</script>

<template>
  <v-dialog v-model="open" :fullscreen="smAndDown" max-width="500">
    <v-card>
      <v-card-title>Новая бронь</v-card-title>
      <v-card-subtitle>{{ slotLabel }}</v-card-subtitle>
      <v-card-text>
        <v-alert v-if="slotErrors.length > 0" type="error" density="compact" class="mb-3">
          <div v-for="(error, index) in slotErrors" :key="index">{{ error }}</div>
        </v-alert>
        <v-alert v-if="errorMessage" type="error" density="compact" class="mb-3">
          {{ errorMessage }}
        </v-alert>
        <v-form ref="form" @submit.prevent="onSubmit">
          <v-text-field
            v-model="name"
            label="Имя"
            :rules="nameRules"
            :error-messages="fieldErrors.customer_name ?? []"
            autocomplete="name"
          />
          <v-text-field
            v-model="email"
            label="Email"
            type="email"
            :rules="emailRules"
            :error-messages="fieldErrors.customer_email ?? []"
            autocomplete="email"
          />
        </v-form>
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" :disabled="submitting" @click="open = false">Отмена</v-btn>
        <v-btn
          color="primary"
          :loading="submitting"
          :disabled="submitting"
          @click="onSubmit"
        >
          Забронировать
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
