import { useEffect, useRef, useState, type DragEvent } from 'react';
import type { Conflict, SessionView } from '../types';
import { dateKey, dayMonth, minutesLabel, minutesOf, weekdayName } from '../lib/week';
import styles from './WeekTimetable.module.css';

/** Height of one minute in the grid. 1 hour = 64 px. */
const PX_PER_MIN = 64 / 60;
/** Dropped sessions snap to quarter hours. */
const SNAP_MIN = 15;

const PALETTE = [
  { bg: '#ebe7fb', border: '#4b32a8', text: '#33207f' },
  { bg: '#fbefe6', border: '#b55f1f', text: '#8a420d' },
  { bg: '#e7eefb', border: '#3a5fb0', text: '#23468f' },
  { bg: '#f8e8f1', border: '#a23a78', text: '#7d2159' },
  { bg: '#e6f3ea', border: '#3c8a56', text: '#246b3c' },
  { bg: '#f7f1df', border: '#94761e', text: '#6c5410' },
  { bg: '#e3f3f4', border: '#2a8790', text: '#15666e' },
  { bg: '#f1ece6', border: '#7b5d43', text: '#5a412b' },
];

function colorOf(courseCode: string) {
  let hash = 0;
  for (const ch of courseCode) hash = (hash * 31 + ch.charCodeAt(0)) >>> 0;
  return PALETTE[hash % PALETTE.length];
}

/** Sessions that overlap in time are placed side by side in "lanes". */
function layoutLanes(sessions: SessionView[]): Map<number, { lane: number; lanes: number }> {
  const sorted = [...sessions].sort((a, b) => a.startAt.localeCompare(b.startAt) || b.endAt.localeCompare(a.endAt));
  const result = new Map<number, { lane: number; lanes: number }>();
  let cluster: { s: SessionView; lane: number }[] = [];
  let laneEnds: string[] = [];
  let clusterEnd = '';

  const flush = () => {
    cluster.forEach(({ s, lane }) => result.set(s.id, { lane, lanes: laneEnds.length }));
    cluster = [];
    laneEnds = [];
  };

  for (const s of sorted) {
    if (cluster.length > 0 && s.startAt >= clusterEnd) flush();
    let lane = laneEnds.findIndex((end) => end <= s.startAt);
    if (lane === -1) lane = laneEnds.push(s.endAt) - 1;
    else laneEnds[lane] = s.endAt;
    cluster.push({ s, lane });
    clusterEnd = cluster.length === 1 || s.endAt > clusterEnd ? s.endAt : clusterEnd;
  }
  flush();
  return result;
}

function durationLabel(minutes: number): string {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  return h === 0 ? `${m} min` : m === 0 ? `${h} h` : `${h} h ${m} min`;
}

export interface DropTarget {
  day: string;
  start: number;
}

interface DragState {
  session: SessionView;
  duration: number;
  /** Where on the card the planner grabbed it, so the card does not jump under the cursor. */
  grabOffset: number;
}

interface WeekTimetableProps {
  days: Date[];
  sessions: SessionView[];
  conflictsBySession: Map<number, Conflict[]>;
  /** Visible time range, minutes since midnight. */
  startMinute: number;
  endMinute: number;
  /** Conflicts the session would have at the target (not saved). */
  checkMove: (session: SessionView, target: DropTarget) => Promise<Conflict[]>;
  onDrop: (session: SessionView, target: DropTarget, conflicts: Conflict[] | undefined) => void;
  onOpen: (session: SessionView) => void;
}

/** Week grid (days × hours) of the semester's sessions. Scheduled sessions can be dragged to another time. */
export function WeekTimetable({ days, sessions, conflictsBySession, startMinute, endMinute, checkMove, onDrop, onOpen }: WeekTimetableProps) {
  const [drag, setDrag] = useState<DragState | null>(null);
  const [target, setTarget] = useState<DropTarget | null>(null);
  const [preview, setPreview] = useState<{ key: string; conflicts: Conflict[] } | null>(null);
  const previewCache = useRef(new Map<string, Conflict[]>());

  const height = (endMinute - startMinute) * PX_PER_MIN;
  const hours = Array.from({ length: Math.floor((endMinute - startMinute) / 60) + 1 }, (_, i) => startMinute + i * 60);
  const targetKey = drag && target ? `${drag.session.id}@${target.day}T${target.start}` : null;

  // Ask the backend which conflicts the session would have at the hovered place (debounced, cached per place).
  useEffect(() => {
    if (!drag || !target || !targetKey) return;
    const cached = previewCache.current.get(targetKey);
    if (cached) {
      setPreview({ key: targetKey, conflicts: cached });
      return;
    }
    const timer = setTimeout(() => {
      checkMove(drag.session, target)
        .then((conflicts) => {
          previewCache.current.set(targetKey, conflicts);
          setPreview((p) => (p?.key === targetKey ? p : { key: targetKey, conflicts }));
        })
        .catch(() => undefined);
    }, 150);
    return () => clearTimeout(timer);
  }, [targetKey]);

  // The schedule changed (e.g. after a move): old previews are no longer true.
  useEffect(() => previewCache.current.clear(), [sessions]);

  const reset = () => {
    setDrag(null);
    setTarget(null);
    setPreview(null);
  };

  const startDrag = (e: DragEvent<HTMLDivElement>, session: SessionView) => {
    const rect = e.currentTarget.getBoundingClientRect();
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', String(session.id));
    setDrag({
      session,
      duration: minutesOf(session.endAt) - minutesOf(session.startAt),
      grabOffset: (e.clientY - rect.top) / PX_PER_MIN,
    });
  };

  const placeAt = (e: DragEvent<HTMLDivElement>, day: string): DropTarget | null => {
    if (!drag) return null;
    const rect = e.currentTarget.getBoundingClientRect();
    const raw = startMinute + (e.clientY - rect.top) / PX_PER_MIN - drag.grabOffset;
    const snapped = Math.round(raw / SNAP_MIN) * SNAP_MIN;
    return { day, start: Math.max(startMinute, Math.min(endMinute - drag.duration, snapped)) };
  };

  const dragOver = (e: DragEvent<HTMLDivElement>, day: string) => {
    if (!drag) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    const next = placeAt(e, day);
    if (next && (next.day !== target?.day || next.start !== target?.start)) setTarget(next);
  };

  const drop = (e: DragEvent<HTMLDivElement>, day: string) => {
    e.preventDefault();
    const at = placeAt(e, day);
    if (drag && at) {
      const unchanged = at.day === drag.session.startAt.slice(0, 10) && at.start === minutesOf(drag.session.startAt);
      if (!unchanged) {
        const key = `${drag.session.id}@${at.day}T${at.start}`;
        onDrop(drag.session, at, previewCache.current.get(key));
      }
    }
    reset();
  };

  const previewConflicts = preview && preview.key === targetKey ? preview.conflicts : undefined;

  return (
    <div className={styles.grid} style={{ gridTemplateColumns: `56px repeat(${days.length}, minmax(150px, 1fr))` }}>
      <div className={styles.corner} />
      {days.map((d) => (
        <div key={dateKey(d)} className={`${styles.dayHead} ${dateKey(d) === dateKey(new Date()) ? styles.today : ''}`}>
          <span className={styles.dayName}>{weekdayName(d)}</span>
          <span className={styles.dayDate}>{dayMonth(d)}</span>
        </div>
      ))}

      <div className={styles.gutter} style={{ height }}>
        {hours.map((m) => (
          <span key={m} className={styles.hourLabel} style={{ top: (m - startMinute) * PX_PER_MIN }}>{minutesLabel(m)}</span>
        ))}
      </div>

      {days.map((d) => {
        const day = dateKey(d);
        const daySessions = sessions.filter((s) => s.startAt.startsWith(day));
        const lanes = layoutLanes(daySessions.filter((s) => s.status === 'SCHEDULED'));
        const cancelledLanes = layoutLanes(daySessions.filter((s) => s.status !== 'SCHEDULED'));
        const isTarget = drag && target?.day === day;

        return (
          <div
            key={day}
            className={`${styles.dayColumn} ${isTarget ? styles.dropColumn : ''}`}
            style={{ height }}
            onDragOver={(e) => dragOver(e, day)}
            onDrop={(e) => drop(e, day)}
          >
            {hours.map((m) => (
              <div key={m} className={styles.hourLine} style={{ top: (m - startMinute) * PX_PER_MIN }} />
            ))}

            {daySessions.map((s) => {
              const start = minutesOf(s.startAt);
              const end = minutesOf(s.endAt);
              const cancelled = s.status !== 'SCHEDULED';
              const { lane, lanes: laneCount } = (cancelled ? cancelledLanes : lanes).get(s.id) ?? { lane: 0, lanes: 1 };
              const conflicts = cancelled ? [] : conflictsBySession.get(s.id) ?? [];
              const color = colorOf(s.courseCode);
              const classes = [
                styles.session,
                conflicts.length > 0 && styles.conflict,
                cancelled && styles.cancelled,
                drag?.session.id === s.id && styles.dragging,
              ].filter(Boolean).join(' ');

              return (
                <div
                  key={s.id}
                  role="button"
                  tabIndex={0}
                  className={classes}
                  draggable={!cancelled}
                  onDragStart={(e) => startDrag(e, s)}
                  onDragEnd={reset}
                  onClick={() => onOpen(s)}
                  onKeyDown={(e) => (e.key === 'Enter' || e.key === ' ') && onOpen(s)}
                  title={[
                    `${s.courseCode} ${s.courseName}`,
                    `${minutesLabel(start)}–${minutesLabel(end)} · ${s.classroom} · ${s.teacher}`,
                    ...conflicts.map((c) => `⚠ ${c.message}`),
                    cancelled ? 'Cancelled' : 'Drag to another time, or click to change room/time.',
                  ].join('\n')}
                  style={{
                    top: (start - startMinute) * PX_PER_MIN,
                    height: Math.max((end - start) * PX_PER_MIN - 3, 22),
                    left: `calc(${(lane / laneCount) * 100}% + 3px)`,
                    width: `calc(${100 / laneCount}% - 6px)`,
                    background: color.bg,
                    borderColor: conflicts.length > 0 ? undefined : color.border,
                    color: color.text,
                  }}
                >
                  <div className={styles.code}>{s.courseCode}</div>
                  <div className={styles.time}>{minutesLabel(start)}–{minutesLabel(end)} <span className={styles.duration}>· {durationLabel(end - start)}</span></div>
                  <div className={styles.name}>{s.courseName}</div>
                  <div className={styles.muted}>{s.teacher}</div>
                  <div className={styles.room}>{s.classroom}</div>
                  {conflicts.length > 0 && <div className={styles.flag}>⚠ {conflicts.length === 1 ? 'Conflict' : `${conflicts.length} conflicts`}</div>}
                  {cancelled && <div className={styles.muted}>Cancelled</div>}
                  {s.modified && !cancelled && <div className={styles.muted}>Changed</div>}
                </div>
              );
            })}

            {isTarget && drag && target && (
              <div
                className={`${styles.ghost} ${previewConflicts === undefined ? styles.ghostChecking : previewConflicts.length > 0 ? styles.ghostBad : styles.ghostGood}`}
                style={{ top: (target.start - startMinute) * PX_PER_MIN, height: drag.duration * PX_PER_MIN - 3 }}
              >
                <strong>{drag.session.courseCode} · {minutesLabel(target.start)}–{minutesLabel(target.start + drag.duration)}</strong>
                {previewConflicts === undefined && <span>Checking…</span>}
                {previewConflicts?.length === 0 && <span>✓ No conflicts here</span>}
                {previewConflicts && previewConflicts.length > 0 && (
                  <>
                    <span>⚠ {previewConflicts.length} conflict(s)</span>
                    {previewConflicts.slice(0, 2).map((c, i) => <span key={i} className={styles.ghostMessage}>{c.message}</span>)}
                  </>
                )}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
}
