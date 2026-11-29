import { useState } from 'react';
import { DAY_PARTS, PRIORITY_LABELS, WEEKDAYS, dayPartLabel, sameSlot } from '@/shared/lib/timeSlots';
import type { TimeSlot } from '@/shared/types';
import styles from './TimePreferencePicker.module.css';

interface TimePreferencePickerProps {
  value: TimeSlot[];
  onChange: (times: TimeSlot[]) => void;
  max?: number;
}

/**
 * Weekday × session grid. The first slot clicked is 1st priority, the second 2nd, and so on.
 * Clicking a selected slot removes it. Used for both requirements and change requests.
 */
export function TimePreferencePicker({ value, onChange, max = 3 }: TimePreferencePickerProps) {
  const [notice, setNotice] = useState<string | null>(null);

  const toggle = (slot: TimeSlot) => {
    const index = value.findIndex((t) => sameSlot(t, slot));
    if (index >= 0) {
      setNotice(null);
      onChange(value.filter((_, i) => i !== index));
    } else if (value.length >= max) {
      setNotice(`You have selected all ${max} preferred times. Remove one first to choose another.`);
    } else {
      setNotice(null);
      onChange([...value, slot]);
    }
  };

  return (
    <div>
      <div className={styles.grid}>
        {WEEKDAYS.map((day) => (
          <div key={day} className={styles.day}>
            <h3 className={styles.dayName}>{day}</h3>
            {DAY_PARTS.map((part) => {
              const priority = value.findIndex((t) => sameSlot(t, { day, slot: part.value }));
              return (
                <button
                  key={part.value}
                  type="button"
                  aria-pressed={priority >= 0}
                  className={`${styles.slot} ${priority >= 0 ? styles[`priority${priority + 1}`] : ''}`}
                  onClick={() => toggle({ day, slot: part.value })}
                >
                  {part.label}
                  {priority >= 0 && <small>{PRIORITY_LABELS[priority]} Priority</small>}
                </button>
              );
            })}
          </div>
        ))}
      </div>

      <div className={styles.status} aria-live="polite">
        <b>{value.length} of {max} preferred times selected</b>
        {value.map((time, index) => (
          <div key={`${time.day}-${time.slot}`}>{PRIORITY_LABELS[index]} priority: {time.day} · {dayPartLabel(time.slot)}</div>
        ))}
        {notice && <div className={styles.notice}>{notice}</div>}
      </div>
    </div>
  );
}
