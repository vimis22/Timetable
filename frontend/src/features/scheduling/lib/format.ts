/** "2026-12-08T11:00:00" -> "Tue 8 Dec 2026" */
export function dayLabel(iso: string): string {
  return new Date(iso).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
}

/** "2026-12-08T11:00:00" -> "11:00" */
export function timeLabel(iso: string): string {
  return iso.slice(11, 16);
}

/** Date and time parts of an ISO local date-time, for form inputs. */
export function splitDateTime(iso: string): { date: string; time: string } {
  return { date: iso.slice(0, 10), time: iso.slice(11, 16) };
}
