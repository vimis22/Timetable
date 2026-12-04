/**
 * Date helpers for the week timetable. The backend sends local date-times without a time zone
 * ("2026-12-08T10:15:00"), so everything here works on local dates and never goes through UTC.
 */

const pad = (n: number) => String(n).padStart(2, '0');

/** "2026-12-08T10:15:00" -> local Date */
export function parseLocal(iso: string): Date {
  const [y, mo, d, h = 0, mi = 0] = iso.split(/[-T:]/).map(Number);
  return new Date(y, mo - 1, d, h, mi);
}

/** Date -> "2026-12-08" */
export function dateKey(date: Date): string {
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** "2026-12-08" + 615 minutes -> "2026-12-08T10:15:00" */
export function toLocalIso(day: string, minutes: number): string {
  return `${day}T${pad(Math.floor(minutes / 60))}:${pad(minutes % 60)}:00`;
}

/** Minutes since midnight of an ISO local date-time. */
export function minutesOf(iso: string): number {
  return Number(iso.slice(11, 13)) * 60 + Number(iso.slice(14, 16));
}

/** 615 -> "10:15" */
export function minutesLabel(minutes: number): string {
  return `${pad(Math.floor(minutes / 60))}:${pad(minutes % 60)}`;
}

export function addDays(date: Date, days: number): Date {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
}

/** Monday of the week the date is in. */
export function mondayOf(date: Date): Date {
  return addDays(date, -((date.getDay() + 6) % 7));
}

/** ISO 8601 week number. */
export function isoWeek(date: Date): number {
  const thursday = addDays(mondayOf(date), 3);
  const firstThursday = addDays(mondayOf(new Date(thursday.getFullYear(), 0, 4)), 3);
  return 1 + Math.round((thursday.getTime() - firstThursday.getTime()) / (7 * 24 * 3600 * 1000));
}

/** "Monday" */
export function weekdayName(date: Date): string {
  return date.toLocaleDateString('en-GB', { weekday: 'long' });
}

/** "30/11" */
export function dayMonth(date: Date): string {
  return `${pad(date.getDate())}/${pad(date.getMonth() + 1)}`;
}

/** "30 Nov – 4 Dec 2026" */
export function weekRangeLabel(monday: Date, days: number): string {
  const last = addDays(monday, days - 1);
  const fmt = (d: Date, withYear: boolean) =>
    d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', ...(withYear && { year: 'numeric' }) });
  return `${fmt(monday, false)} – ${fmt(last, true)}`;
}
