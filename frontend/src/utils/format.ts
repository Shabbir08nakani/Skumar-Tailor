/** Dates and names shown the same way on every screen. */
export const formatDate = (value: string) => new Date(value).toLocaleDateString('en-IN')

export const capitalize = (value: string) => value.charAt(0).toUpperCase() + value.slice(1)

/** Today as YYYY-MM-DD in the browser's own time zone. */
export const today = () => new Date().toLocaleDateString('en-CA')
