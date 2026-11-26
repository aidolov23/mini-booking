import { ref } from 'vue'

import type {
  BookingPayload,
  CancelBookingResult,
  CreateBookingResult,
  FieldErrors,
  Slot,
} from '@/types'

// Ответ apiFetch: либо HTTP-статус с распарсенным JSON, либо 'network'
// (сбой сети или невалидный JSON — оба считаются ошибкой сервера).
type ApiResult = { status: number; data: unknown } | { status: 'network'; data: null }

// Единственный helper для всех запросов к API.
async function apiFetch(method: string, path: string, body?: unknown): Promise<ApiResult> {
  let response: Response
  try {
    response = await fetch(path, {
      method,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    return { status: 'network', data: null }
  }

  // 204 приходит без тела
  if (response.status === 204) return { status: 204, data: null }

  try {
    return { status: response.status, data: await response.json() }
  } catch {
    return { status: 'network', data: null }
  }
}

// Достаёт message из тела ошибки вида { "message": "..." }
function serverMessage(data: unknown, fallback: string): string {
  if (typeof data === 'object' && data !== null && 'message' in data) {
    const message = (data as { message: unknown }).message
    if (typeof message === 'string' && message.length > 0) return message
  }
  return fallback
}

export function useBookings() {
  const slots = ref<Slot[]>([])
  const loading = ref(false)
  const submitting = ref(false)
  const loadError = ref<string | null>(null)
  const fieldErrors = ref<FieldErrors>({})

  async function fetchSlots(): Promise<void> {
    loading.value = true
    loadError.value = null
    const res = await apiFetch('GET', '/api/slots')
    if (res.status === 'network') {
      loadError.value = 'Не удалось связаться с сервером. Проверьте соединение.'
    } else if (res.status !== 200) {
      loadError.value = serverMessage(res.data, 'Не удалось загрузить расписание')
    } else {
      slots.value = Array.isArray(res.data) ? (res.data as Slot[]) : []
    }
    loading.value = false
  }

  async function createBooking(payload: BookingPayload): Promise<CreateBookingResult> {
    if (submitting.value) return { kind: 'busy' }
    submitting.value = true
    fieldErrors.value = {}

    const res = await apiFetch('POST', '/api/bookings', payload)
    submitting.value = false

    if (res.status === 'network') {
      return { kind: 'error', message: 'Не удалось связаться с сервером. Попробуйте ещё раз.' }
    }
    if (res.status === 201) {
      await fetchSlots()
      return { kind: 'ok' }
    }
    if (res.status === 422) {
      // ошибки валидации Laravel: { "errors": { "customer_name": [...], ... } }
      const errors = (res.data as { errors?: FieldErrors } | null)?.errors
      fieldErrors.value = errors ?? {}
      return { kind: 'validation' }
    }
    if (res.status === 409) {
      // слот мог быть занят, пока форма была открыта — обновляем список
      await fetchSlots()
      return { kind: 'conflict', message: serverMessage(res.data, 'Слот уже недоступен') }
    }
    return { kind: 'error', message: serverMessage(res.data, 'Ошибка сервера. Попробуйте ещё раз.') }
  }

  async function cancelBooking(id: number): Promise<CancelBookingResult> {
    if (submitting.value) return { kind: 'busy' }
    submitting.value = true

    const res = await apiFetch('DELETE', `/api/bookings/${id}`)
    submitting.value = false

    if (res.status === 204) {
      await fetchSlots()
      return { kind: 'ok' }
    }
    if (res.status === 404) {
      // бронь уже отменена — обновляем список и сообщаем об этом
      await fetchSlots()
      return { kind: 'error', message: serverMessage(res.data, 'Бронь не найдена') }
    }
    if (res.status === 'network') {
      return { kind: 'error', message: 'Не удалось связаться с сервером. Попробуйте ещё раз.' }
    }
    return { kind: 'error', message: serverMessage(res.data, 'Не удалось отменить бронь') }
  }

  return {
    slots,
    loading,
    submitting,
    loadError,
    fieldErrors,
    fetchSlots,
    createBooking,
    cancelBooking,
  }
}
