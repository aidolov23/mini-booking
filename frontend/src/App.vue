<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import { useBookings } from '@/composables/useBookings'
import { slotDate } from '@/utils/datetime'
import type { BookingPayload, Slot } from '@/types'

import BookingDialog from '@/components/BookingDialog.vue'
import CancelDialog from '@/components/CancelDialog.vue'
import DateFilter from '@/components/DateFilter.vue'
import SlotCard from '@/components/SlotCard.vue'

const {
  slots,
  loading,
  submitting,
  loadError,
  fieldErrors,
  fetchSlots,
  createBooking,
  cancelBooking,
} = useBookings()

onMounted(fetchSlots)

// уникальные даты из загруженных слотов; фильтрация — в браузере, без запросов
const dates = computed(() => [...new Set(slots.value.map((s) => slotDate(s.starts_at)))].sort())

// дата по умолчанию — первый слот не в прошлом
const defaultDate = computed(() => {
  const first = slots.value.find((s) => s.status !== 'past') ?? slots.value[0]
  return first ? slotDate(first.starts_at) : null
})

const selectedDate = ref<string | null>(null)

const activeDate = computed(() => {
  // если выбранная дата пропала после обновления списка — возвращаемся к дате по умолчанию
  if (selectedDate.value && dates.value.includes(selectedDate.value)) return selectedDate.value
  return defaultDate.value
})

const daySlots = computed(() =>
  slots.value.filter((s) => slotDate(s.starts_at) === activeDate.value),
)

// --- диалоги и уведомления ---

const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

function showSnackbar(text: string, color = 'success') {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

const bookingOpen = ref(false)
const bookingSlot = ref<Slot | null>(null)
const bookingError = ref<string | null>(null)

function openBooking(slot: Slot) {
  bookingSlot.value = slot
  bookingError.value = null
  fieldErrors.value = {}
  bookingOpen.value = true
}

async function onBookingSubmit(payload: BookingPayload) {
  const result = await createBooking(payload)
  if (result.kind === 'ok') {
    bookingOpen.value = false
    showSnackbar('Бронь создана')
  } else if (result.kind === 'conflict') {
    // диалог закрываем, список уже обновлён в composable
    bookingOpen.value = false
    showSnackbar(result.message, 'error')
  } else if (result.kind === 'error') {
    // диалог остаётся открытым — пользователь может повторить
    bookingError.value = result.message
  }
  // 'validation': ошибки уже в fieldErrors, 'busy': запрос уже идёт — ничего не делаем
}

const cancelOpen = ref(false)
const cancelSlot = ref<Slot | null>(null)
const cancelError = ref<string | null>(null)

function openCancel(slot: Slot) {
  cancelSlot.value = slot
  cancelError.value = null
  cancelOpen.value = true
}

async function onCancelConfirm() {
  const id = cancelSlot.value?.booking_id
  if (id === null || id === undefined) return
  const result = await cancelBooking(id)
  if (result.kind === 'ok') {
    cancelOpen.value = false
    showSnackbar('Бронь отменена')
  } else if (result.kind === 'error') {
    // диалог остаётся открытым — пользователь может повторить
    cancelError.value = result.message
  }
}
</script>

<template>
  <v-app>
    <v-app-bar color="primary">
      <v-app-bar-title>Переговорная</v-app-bar-title>
      <template #append>
        <v-btn
          icon="mdi-refresh"
          variant="text"
          :loading="loading"
          aria-label="Обновить расписание"
          @click="fetchSlots"
        />
      </template>
    </v-app-bar>

    <v-main>
      <v-container>
        <!-- индикатор при любой загрузке: и первой, и фоновой после действий -->
        <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-4" />

        <v-alert v-if="loadError" type="error" class="mb-4">
          {{ loadError }}
          <template #append>
            <v-btn size="small" variant="outlined" @click="fetchSlots">Повторить</v-btn>
          </template>
        </v-alert>

        <template v-if="dates.length > 0">
          <DateFilter :dates="dates" :model-value="activeDate" @update:model-value="(d) => (selectedDate = d)" />
          <p v-if="daySlots.length === 0" class="text-medium-emphasis">
            Нет слотов на выбранную дату
          </p>
          <v-row v-else>
            <v-col v-for="slot in daySlots" :key="slot.id" cols="12" sm="6" md="4" lg="3">
              <SlotCard :slot-item="slot" @book="openBooking" @cancel="openCancel" />
            </v-col>
          </v-row>
        </template>
        <p v-else-if="!loading && !loadError" class="text-medium-emphasis">
          Нет слотов на выбранную дату
        </p>
      </v-container>
    </v-main>

    <BookingDialog
      v-model="bookingOpen"
      :slot="bookingSlot"
      :submitting="submitting"
      :field-errors="fieldErrors"
      :error-message="bookingError"
      @submit="onBookingSubmit"
    />
    <CancelDialog
      v-model="cancelOpen"
      :slot="cancelSlot"
      :submitting="submitting"
      :error-message="cancelError"
      @confirm="onCancelConfirm"
    />
    <v-snackbar v-model="snackbar" :color="snackbarColor" :timeout="3000">
      {{ snackbarText }}
    </v-snackbar>
  </v-app>
</template>
