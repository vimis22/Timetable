import { useEffect, useState } from 'react';
import { Button, Field, FieldGrid, Modal } from '@/shared/components';
import { splitDateTime } from '../lib/format';
import type { ClassroomOption, SessionMove, SessionView } from '../types';

interface MoveSessionModalProps {
  session: SessionView | null;
  classrooms: ClassroomOption[];
  busy: boolean;
  onClose: () => void;
  onSubmit: (session: SessionView, move: SessionMove) => void;
}

/** "Only this time": a new date, time (to the minute) and/or classroom for one session. */
export function MoveSessionModal({ session, classrooms, busy, onClose, onSubmit }: MoveSessionModalProps) {
  const [date, setDate] = useState('');
  const [start, setStart] = useState('');
  const [end, setEnd] = useState('');
  const [classroomId, setClassroomId] = useState(0);
  const [reason, setReason] = useState('');

  useEffect(() => {
    if (!session) return;
    setDate(splitDateTime(session.startAt).date);
    setStart(splitDateTime(session.startAt).time);
    setEnd(splitDateTime(session.endAt).time);
    setClassroomId(session.classroomId);
    setReason('');
  }, [session]);

  if (!session) return null;

  const submit = () => onSubmit(session, {
    startAt: `${date}T${start}:00`, endAt: `${date}T${end}:00`, classroomId, reason: reason.trim(),
  });

  return (
    <Modal
      open
      width={620}
      title="Move session (only this time)"
      subtitle={`${session.courseCode} ${session.courseName} · ${session.teacher}`}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button onClick={submit} disabled={busy || !date || !start || !end}>Move session</Button>
        </>
      }
    >
      <FieldGrid>
        <Field label="Date" htmlFor="move-date">
          <input id="move-date" type="date" value={date} onChange={(e) => setDate(e.target.value)} />
        </Field>
        <Field label="Classroom" htmlFor="move-room">
          <select id="move-room" value={classroomId} onChange={(e) => setClassroomId(Number(e.target.value))}>
            {classrooms.map((c) => (
              <option key={c.id} value={c.id}>{c.roomNumber} · {c.buildingName} ({c.capacity ?? '?'} seats)</option>
            ))}
          </select>
        </Field>
        <Field label="Start" htmlFor="move-start">
          <input id="move-start" type="time" value={start} onChange={(e) => setStart(e.target.value)} />
        </Field>
        <Field label="End" htmlFor="move-end">
          <input id="move-end" type="time" value={end} onChange={(e) => setEnd(e.target.value)} />
        </Field>
        <Field label="Reason (shown to the teacher)" htmlFor="move-reason" fullWidth>
          <input id="move-reason" value={reason} onChange={(e) => setReason(e.target.value)} placeholder="e.g. Room clash" />
        </Field>
      </FieldGrid>
    </Modal>
  );
}
