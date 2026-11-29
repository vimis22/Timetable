import type { DayPart, TimeSlot, Weekday } from '@/shared/types';

export const WEEKDAYS: Weekday[] = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

export const DAY_PARTS: { value: DayPart; label: string }[] = [
  { value: 'morning', label: '08:00–12:00' },
  { value: 'afternoon', label: '12:00–16:00' },
];

export const PRIORITY_LABELS = ['1st', '2nd', '3rd'];

export function dayPartLabel(part: DayPart): string {
  return DAY_PARTS.find((p) => p.value === part)?.label ?? part;
}

export function sameSlot(a: TimeSlot, b: TimeSlot): boolean {
  return a.day === b.day && a.slot === b.slot;
}
