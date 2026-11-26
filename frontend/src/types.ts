export type SlotStatus = 'free' | 'booked' | 'past'

export interface Slot {
  id: number
  starts_at: string
  ends_at: string
  status: SlotStatus
  booking_id: number | null
}

export interface BookingPayload {
  slot_id: number
  customer_name: string
  customer_email: string
}

export type FieldErrors = Record<string, string[]>

// Результат попытки создать бронь.
// 'busy' — запрос не отправлялся, т.к. уже идёт другой запрос.
export type CreateBookingResult =
  | { kind: 'ok' }
  | { kind: 'validation' }
  | { kind: 'conflict'; message: string }
  | { kind: 'error'; message: string }
  | { kind: 'busy' }

export type CancelBookingResult =
  | { kind: 'ok' }
  | { kind: 'error'; message: string }
  | { kind: 'busy' }
