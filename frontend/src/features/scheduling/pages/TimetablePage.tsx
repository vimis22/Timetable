import { useEffect, useMemo, useState } from 'react';
import { Alert, AsyncContent, Button, Field, FlashAlert, PageHeader, Panel } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useFlashMessage } from '@/shared/hooks/useFlashMessage';
import { schedulingApi } from '../api';
import { ConfirmMoveModal, type PendingMove } from '../components/ConfirmMoveModal';
import { ConflictList } from '../components/ConflictList';
import { MoveSessionModal } from '../components/MoveSessionModal';
import { WeekTimetable, type DropTarget } from '../components/WeekTimetable';
import { addDays, dateKey, isoWeek, minutesOf, mondayOf, parseLocal, toLocalIso, weekRangeLabel } from '../lib/week';
import type { Conflict, SessionMove, SessionView } from '../types';
import styles from './TimetablePage.module.css';

const DEFAULT_START = 8 * 60;
const DEFAULT_END = 18 * 60;

/** Planner: week overview of all courses in a semester. Sessions can be dragged to another time to solve conflicts. */
export function TimetablePage() {
  const semesters = useAsync(schedulingApi.semesters, []);
  const [chosen, setChosen] = useState<string>();
  const semester = chosen ?? semesters.data?.[0];
  const sessions = useAsync(semester ? () => schedulingApi.sessions(semester) : null, [semester]);
  const conflicts = useAsync(semester ? () => schedulingApi.conflicts(semester) : null, [semester]);
  const classrooms = useAsync(schedulingApi.classrooms, []);
  const flash = useFlashMessage();
  const [monday, setMonday] = useState<Date | null>(null);
  /** The semester the starting week was chosen for. */
  const [weekFor, setWeekFor] = useState<string>();
  const [pending, setPending] = useState<PendingMove | null>(null);
  const [editing, setEditing] = useState<SessionView | null>(null);
  const [busy, setBusy] = useState(false);

  const all = sessions.data ?? [];

  // Start in the current week if the semester has sessions around today, otherwise in the week of its first session.
  useEffect(() => {
    if (!semester || sessions.loading || weekFor === semester || all.length === 0) return;
    const sorted = [...all].sort((a, b) => a.startAt.localeCompare(b.startAt));
    const today = dateKey(new Date());
    const inSemester = sorted[0].startAt.slice(0, 10) <= today && today <= sorted[sorted.length - 1].startAt.slice(0, 10);
    setMonday(mondayOf(inSemester ? new Date() : parseLocal(sorted[0].startAt)));
    setWeekFor(semester);
  }, [all, semester, sessions.loading, weekFor]);

  const conflictsBySession = useMemo(() => {
    const map = new Map<number, Conflict[]>();
    for (const c of conflicts.data ?? []) {
      for (const id of [c.sessionId, c.otherSessionId]) {
        if (id !== null) map.set(id, [...(map.get(id) ?? []), c]);
      }
    }
    return map;
  }, [conflicts.data]);

  const sessionsById = useMemo(() => new Map(all.map((s) => [s.id, s])), [all]);

  // Monday–Friday, plus the weekend if something is scheduled then.
  const week = monday ?? mondayOf(new Date());
  const weekKeys = Array.from({ length: 7 }, (_, i) => dateKey(addDays(week, i)));
  const weekSessions = all.filter((s) => weekKeys.includes(s.startAt.slice(0, 10)));
  const dayCount = weekSessions.some((s) => s.startAt.slice(0, 10) === weekKeys[6]) ? 7
    : weekSessions.some((s) => s.startAt.slice(0, 10) === weekKeys[5]) ? 6 : 5;
  const days = Array.from({ length: dayCount }, (_, i) => addDays(week, i));

  // Show 08–18, widened to whole hours if a session in the semester lies outside.
  const startMinute = Math.min(DEFAULT_START, ...all.map((s) => Math.floor(minutesOf(s.startAt) / 60) * 60));
  const endMinute = Math.max(DEFAULT_END, ...all.map((s) => Math.ceil(minutesOf(s.endAt) / 60) * 60));

  const weekConflicts = (conflicts.data ?? []).filter((c) =>
    [c.sessionId, c.otherSessionId].some((id) => id !== null && weekSessions.some((s) => s.id === id)));
  const conflictedThisWeek = weekSessions.filter((s) => s.status === 'SCHEDULED' && conflictsBySession.has(s.id)).length;

  const nextConflictWeek = () => {
    const after = dateKey(addDays(week, 7));
    const conflicted = all.filter((s) => s.status === 'SCHEDULED' && conflictsBySession.has(s.id))
      .sort((a, b) => a.startAt.localeCompare(b.startAt));
    const next = conflicted.find((s) => s.startAt.slice(0, 10) >= after) ?? conflicted[0];
    if (next) setMonday(mondayOf(parseLocal(next.startAt)));
  };

  const reload = () => {
    sessions.reload();
    conflicts.reload();
  };

  const candidateAt = (session: SessionView, target: DropTarget) => {
    const duration = minutesOf(session.endAt) - minutesOf(session.startAt);
    return { startAt: toLocalIso(target.day, target.start), endAt: toLocalIso(target.day, target.start + duration) };
  };

  const checkMove = (session: SessionView, target: DropTarget) => schedulingApi.checkConflicts({
    sessionId: session.id,
    courseOfferingId: session.courseOfferingId,
    courseTypeId: session.courseTypeId,
    classroomId: session.classroomId,
    teacherId: session.teacherId,
    ...candidateAt(session, target),
  });

  const handleDrop = (session: SessionView, target: DropTarget, known: Conflict[] | undefined) => {
    const move: PendingMove = { session, ...candidateAt(session, target), conflicts: known };
    setPending(move);
    if (!known) {
      checkMove(session, target)
        .then((found) => setPending((p) => (p && p.session.id === session.id && p.startAt === move.startAt ? { ...p, conflicts: found } : p)))
        .catch(() => setPending((p) => (p ? { ...p, conflicts: [] } : p)));
    }
  };

  const save = async (session: SessionView, change: SessionMove, close: () => void) => {
    setBusy(true);
    try {
      const remaining = await schedulingApi.moveSession(session.id, change);
      close();
      if (remaining.length === 0) flash.success(`${session.courseCode} was moved. It has no conflicts now.`);
      else flash.error(`${session.courseCode} was moved, but it still has ${remaining.length} conflict(s): ${remaining.map((c) => c.message).join(' ')}`);
      reload();
    } catch (e) {
      flash.error((e as Error).message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <>
      <PageHeader
        title="Timetable"
        subtitle="Week overview of all courses. Drag a course to another time to solve a conflict. Click a course to change its room or time."
      />
      <FlashAlert message={flash.message} onDismiss={flash.clear} />

      <div className={styles.toolbar}>
        <div className={styles.semester}>
          <Field label="Semester" htmlFor="timetable-semester">
            <select id="timetable-semester" value={semester ?? ''} onChange={(e) => setChosen(e.target.value)}>
              {(semesters.data ?? []).map((s) => <option key={s} value={s}>{s}</option>)}
            </select>
          </Field>
        </div>

        <div className={styles.weekNav}>
          <Button variant="secondary" onClick={() => setMonday(addDays(week, -7))} aria-label="Previous week">‹</Button>
          <div className={styles.weekLabel}>
            <strong>Week {isoWeek(week)}</strong>
            <span>{weekRangeLabel(week, dayCount)}</span>
          </div>
          <Button variant="secondary" onClick={() => setMonday(addDays(week, 7))} aria-label="Next week">›</Button>
          <Button variant="secondary" onClick={() => setMonday(mondayOf(new Date()))}>This week</Button>
          <Button variant="secondary" onClick={nextConflictWeek} disabled={(conflicts.data ?? []).length === 0}>Next conflict ›</Button>
        </div>

        <div className={styles.stats}>
          <span>{weekSessions.length} session(s) this week</span>
          <span className={conflictedThisWeek > 0 ? styles.bad : styles.good}>
            {conflictedThisWeek > 0 ? `⚠ ${conflictedThisWeek} with conflicts` : '✓ No conflicts'}
          </span>
        </div>
      </div>

      <AsyncContent state={sessions}>
        {() => (
          <WeekTimetable
            days={days}
            sessions={weekSessions}
            conflictsBySession={conflictsBySession}
            startMinute={startMinute}
            endMinute={endMinute}
            checkMove={checkMove}
            onDrop={handleDrop}
            onOpen={(s) => s.status === 'SCHEDULED' && setEditing(s)}
          />
        )}
      </AsyncContent>

      <div className={styles.legend}>
        <span><i className={styles.swatchConflict} /> Conflict</span>
        <span><i className={styles.swatchCancelled} /> Cancelled</span>
        <span><i className={styles.swatchGood} /> Drop here: no conflicts</span>
        <span><i className={styles.swatchBad} /> Drop here: conflicts</span>
      </div>

      <Panel title={`Conflicts this week (${weekConflicts.length})`}>
        {weekConflicts.length === 0
          ? <Alert type="success">No conflicts in this week.</Alert>
          : <ConflictList conflicts={weekConflicts} sessionsById={sessionsById} />}
      </Panel>

      <ConfirmMoveModal
        move={pending}
        busy={busy}
        onClose={() => setPending(null)}
        onConfirm={(m, reason) => save(m.session, { startAt: m.startAt, endAt: m.endAt, classroomId: m.session.classroomId, reason }, () => setPending(null))}
      />
      <MoveSessionModal
        session={editing}
        classrooms={classrooms.data ?? []}
        busy={busy}
        onClose={() => setEditing(null)}
        onSubmit={(s, change) => save(s, change, () => setEditing(null))}
      />
    </>
  );
}
