import { useMemo, useState } from 'react';
import { AsyncContent, Button, Field, FlashAlert, PageHeader, Panel } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useFlashMessage } from '@/shared/hooks/useFlashMessage';
import { schedulingApi } from '../api';
import { ConflictList } from '../components/ConflictList';
import { MoveSessionModal } from '../components/MoveSessionModal';
import { SessionTable } from '../components/SessionTable';
import type { SessionMove, SessionView } from '../types';
import styles from './SchedulePage.module.css';

/** Planner: the sessions of a semester, its conflicts, and publishing. */
export function SchedulePage() {
  const semesters = useAsync(schedulingApi.semesters, []);
  const [chosen, setChosen] = useState<string>();
  const semester = chosen ?? semesters.data?.[0];
  const sessions = useAsync(semester ? () => schedulingApi.sessions(semester) : null, [semester]);
  const conflicts = useAsync(semester ? () => schedulingApi.conflicts(semester) : null, [semester]);
  const classrooms = useAsync(schedulingApi.classrooms, []);
  const flash = useFlashMessage();
  const [moving, setMoving] = useState<SessionView | null>(null);
  const [busy, setBusy] = useState(false);
  const [onlyConflicts, setOnlyConflicts] = useState(false);

  const sessionsById = useMemo(() => new Map((sessions.data ?? []).map((s) => [s.id, s])), [sessions.data]);
  const conflictIds = useMemo(() => new Set((conflicts.data ?? [])
    .flatMap((c) => [c.sessionId, c.otherSessionId]).filter((id): id is number => id !== null)), [conflicts.data]);

  const reload = () => {
    sessions.reload();
    conflicts.reload();
  };

  const run = async (action: () => Promise<unknown>, success: string) => {
    setBusy(true);
    try {
      await action();
      flash.success(success);
      reload();
    } catch (e) {
      flash.error((e as Error).message);
    } finally {
      setBusy(false);
    }
  };

  const move = async (session: SessionView, change: SessionMove) => {
    setBusy(true);
    try {
      const remaining = await schedulingApi.moveSession(session.id, change);
      setMoving(null);
      if (remaining.length === 0) flash.success(`${session.courseCode} was moved. It has no conflicts now.`);
      else flash.error(`${session.courseCode} was moved, but it still has ${remaining.length} conflict(s): ${remaining.map((c) => c.message).join(' ')}`);
      reload();
    } catch (e) {
      flash.error((e as Error).message);
    } finally {
      setBusy(false);
    }
  };

  const cancel = (s: SessionView) => {
    const reason = prompt(`Why is ${s.courseCode} on this day cancelled?`);
    if (reason !== null) run(() => schedulingApi.cancelSession(s.id, reason), `${s.courseCode} was cancelled for this day.`);
  };

  return (
    <>
      <PageHeader
        title="Schedule"
        subtitle="Sessions of the semester. Move a single session to solve a conflict; publish when there are none."
        actions={semester && (
          <Button disabled={busy} onClick={() => run(() => schedulingApi.publish(semester), `The schedule for ${semester} is published.`)}>
            Publish {semester}
          </Button>
        )}
      />
      <FlashAlert message={flash.message} onDismiss={flash.clear} />

      <div className={styles.toolbar}>
        <Field label="Semester" htmlFor="schedule-semester">
          <select id="schedule-semester" value={semester ?? ''} onChange={(e) => setChosen(e.target.value)}>
            {(semesters.data ?? []).map((s) => <option key={s} value={s}>{s}</option>)}
          </select>
        </Field>
        <label className={styles.filter}>
          <input type="checkbox" checked={onlyConflicts} onChange={(e) => setOnlyConflicts(e.target.checked)} />
          Only sessions with conflicts
        </label>
      </div>

      <Panel title={`Conflicts (${conflicts.data?.length ?? '…'})`}>
        <AsyncContent state={conflicts}>
          {(list) => <ConflictList conflicts={list} sessionsById={sessionsById} />}
        </AsyncContent>
      </Panel>

      <Panel title="Sessions">
        <AsyncContent state={sessions}>
          {(list) => (
            <SessionTable
              sessions={onlyConflicts ? list.filter((s) => conflictIds.has(s.id)) : list}
              conflictIds={conflictIds}
              onMove={setMoving}
              onCancel={cancel}
              onRestore={(s) => run(() => schedulingApi.restoreSession(s.id), `${s.courseCode} was restored.`)}
            />
          )}
        </AsyncContent>
      </Panel>

      <MoveSessionModal session={moving} classrooms={classrooms.data ?? []} busy={busy} onClose={() => setMoving(null)} onSubmit={move} />
    </>
  );
}
