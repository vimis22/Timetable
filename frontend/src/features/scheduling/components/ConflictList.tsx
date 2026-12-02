import { Alert } from '@/shared/components';
import type { Conflict, SessionView } from '../types';
import { dayLabel, timeLabel } from '../lib/format';
import styles from './ConflictList.module.css';

interface ConflictListProps {
  conflicts: Conflict[];
  sessionsById: Map<number, SessionView>;
}

const describe = (s: SessionView | undefined) =>
  s ? `${s.courseCode} ${dayLabel(s.startAt)} ${timeLabel(s.startAt)}-${timeLabel(s.endAt)} · ${s.classroom}` : '';

export function ConflictList({ conflicts, sessionsById }: ConflictListProps) {
  if (conflicts.length === 0) return <Alert type="success">No conflicts. The schedule can be published.</Alert>;
  return (
    <ul className={styles.list}>
      {conflicts.map((c, i) => (
        <li key={i} className={styles.item}>
          <strong>{c.message}</strong>
          <span>{describe(sessionsById.get(c.sessionId ?? -1))}</span>
          {c.otherSessionId !== null && <span>collides with {describe(sessionsById.get(c.otherSessionId))}</span>}
        </li>
      ))}
    </ul>
  );
}
