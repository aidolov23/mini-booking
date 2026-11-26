// Короткие названия дней недели, индекс совпадает с Date.getDay() (0 — воскресенье)
const WEEKDAYS = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб']

// '2026-11-26T09:00:00+02:00' -> '2026-11-26'
export function slotDate(iso: string): string {
  return iso.slice(0, 10)
}

// '2026-11-26T09:00:00+02:00' -> '09:00'
export function slotTime(iso: string): string {
  return iso.slice(11, 16)
}

// '2026-11-26T09:00:00+02:00' -> '26.11, чт'
// Дату и время берём срезами строки: сервер отдаёт время в поясе расписания,
// а new Date + toLocaleString показали бы его в поясе браузера.
export function formatDate(iso: string): string {
  const date = slotDate(iso)
  const day = date.slice(8, 10)
  const month = date.slice(5, 7)
  // полдень локального времени — чтобы вычисление дня недели не зависело от полуночи и DST
  const weekday = WEEKDAYS[new Date(`${date}T12:00:00`).getDay()] ?? ''
  return `${day}.${month}, ${weekday}`
}
