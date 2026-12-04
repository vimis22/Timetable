import { useEffect, useState } from 'react';
import { Alert, Button, Field, Modal } from '@/shared/components';
import { dayLabel, timeLabel } from '../lib/format';
import type { Conflict, SessionView } from '../types';

export interface PendingMove {
  session: SessionView;
  startAt: string;
  endAt: string;
  /** Conflicts at the new place; undefined while they are being checked. */
  conflicts: Conflict[] | undefined;
}

interface ConfirmMoveModalProps {
  move: PendingMove | null;
  busy: boolean;
  onClose: () => void;
  onConfirm: (move: PendingMove, reason: string) => void;
}

/** Shown after a drag-and-drop: the planner confirms the move (only this session) and gives a reason. */
export function ConfirmMoveModal({ move, busy, onClose, onConfirm }: ConfirmMoveModalProps) {
  const [reason, setReason] = useState('');
  useEffect(() => setReason(''), [move?.session.id, move?.startAt]);

  if (!move) return null;
  const { session, startAt, endAt, conflicts } = move;

  return (
    <Modal
      open
      width={560}
      title="Move session (only this time)"
      subtitle={`${session.courseCode} ${session.courseName} · ${session.teacher}`}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button variant={conflicts && conflicts.length > 0 ? 'danger' : 'primary'} disabled={busy} onClick={() => onConfirm(move, reason.trim())}>
            {conflicts && conflicts.length > 0 ? 'Move anyway' : 'Move session'}
          </Button>
        </>
      }
    >
      <p>
        <strong>From:</strong> {dayLabel(session.startAt)} {timeLabel(session.startAt)}–{timeLabel(session.endAt)}<br />
        <strong>To:</strong> {dayLabel(startAt)} {timeLabel(startAt)}–{timeLabel(endAt)}<br />
        <strong>Classroom:</strong> {session.classroom} (unchanged)
      </p>

      {conflicts === undefined && <Alert type="info">Checking conflicts at the new time…</Alert>}
      {conflicts?.length === 0 && <Alert type="success">The session has no conflicts at the new time.</Alert>}
      {conflicts && conflicts.length > 0 && (
        <Alert type="error">
          The session will still have {conflicts.length} conflict(s) at the new time:
          <ul>{conflicts.map((c, i) => <li key={i}>{c.message}</li>)}</ul>
        </Alert>
      )}

      <Field label="Reason (shown to the teacher)" htmlFor="confirm-move-reason">
        <input id="confirm-move-reason" value={reason} onChange={(e) => setReason(e.target.value)} placeholder="e.g. Room clash" autoFocus />
      </Field>
    </Modal>
  );
}
