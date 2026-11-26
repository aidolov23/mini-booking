<script setup lang="ts">
import { computed } from 'vue'

import { formatDate } from '@/utils/datetime'

const props = defineProps<{
  dates: string[]
  modelValue: string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

// v-tabs может попытаться снять выбор (null) — игнорируем, выбор обязателен
const selected = computed<string | null>({
  get: () => props.modelValue,
  set: (value) => {
    if (typeof value === 'string') emit('update:modelValue', value)
  },
})
</script>

<template>
  <!-- show-arrows даёт стрелки прокрутки на узком экране -->
  <v-tabs v-model="selected" color="primary" density="compact" show-arrows class="mb-4">
    <v-tab v-for="date in dates" :key="date" :value="date">{{ formatDate(date) }}</v-tab>
  </v-tabs>
</template>
