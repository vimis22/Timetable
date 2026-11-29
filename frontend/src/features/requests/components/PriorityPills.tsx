import { PRIORITY_LABELS, dayPartLabel } from '@/shared/lib/timeSlots';
import type { TimeSlot } from '@/shared/types';
import styles from './PriorityPills.module.css';

/** Colour-coded list of preferred times, darkest = highest priority. */
export function PriorityPills({ times }: { times: TimeSlot[] }) {
  if (times.length === 0) return <>Not set</>;
  return (
    <div className={styles.list}>
      {times.map((time, index) => (
        <span key={`${time.day}-${time.slot}`} className={`${styles.pill} ${styles[`priority${Math.min(index, 2) + 1}`]}`}>
          {PRIORITY_LABELS[index] ?? `${index + 1}th`} priority: {time.day}, {dayPartLabel(time.slot)}
        </span>
      ))}
    </div>
  );
}
