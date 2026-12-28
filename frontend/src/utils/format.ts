/** Dates and names shown the same way on every screen. */
export const formatDate = (value: string) => new Date(value).toLocaleDateString('en-IN')

export const capitalize = (value: string) => value.charAt(0).toUpperCase() + value.slice(1)

export const formatMoney = (value: string | number) =>
  new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' }).format(Number(value))

/** "partially_paid" reads as "Partially paid". */
export const readable = (value: string) =>
  value === 'upi' ? 'UPI' : capitalize(value.replaceAll('_', ' '))

/** Today as YYYY-MM-DD in the browser's own time zone. */
export const today = () => new Date().toLocaleDateString('en-CA')
