import { useEffect, useState } from 'react';
import { Alert, Button, Field, Modal } from '@/shared/components';
import type { TimeSlot } from '@/shared/types';
import { CHANGE_REQUEST_TYPES } from '../constants';
import { validateChangeRequest } from '../lib/validate';
import type { ChangeRequestType, NewChangeRequest } from '../types';
import { TimePreferencePicker } from './TimePreferencePicker';
import styles from './RequestChangeModal.module.css';

interface RequestChangeModalProps {
  open: boolean;
  busy: boolean;
  serverError: string | null;
  onClose: () => void;
  onSubmit: (request: NewChangeRequest) => void;
}

export function RequestChangeModal({ open, busy, serverError, onClose, onSubmit }: RequestChangeModalProps) {
  const [type, setType] = useState<ChangeRequestType | ''>('');
  const [reason, setReason] = useState('');
  const [times, setTimes] = useState<TimeSlot[]>([]);
  const [error, setError] = useState<string | null>(null);

  // Start with an empty form every time the modal is opened.
  useEffect(() => {
    if (!open) return;
    setType('');
    setReason('');
    setTimes([]);
    setError(null);
  }, [open]);

  const wantsNewTimes = type === 'Preferred time change';

  const submit = () => {
    if (!type) {
      setError('Please choose a request type and explain why you need the change.');
      return;
    }
    const request: NewChangeRequest = { type, reason: reason.trim(), requestedTimes: wantsNewTimes ? times : [] };
    const problem = validateChangeRequest(request);
    setError(problem);
    if (!problem) onSubmit(request);
  };

  return (
    <Modal
      open={open}
      title="Request Changes"
      subtitle="Your request will be sent to the administrator for review. Please choose a request type and provide a reason. Preferred time changes require exactly three new times."
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button onClick={submit} disabled={busy}>Submit Request</Button>
        </>
      }
    >
      {(error || serverError) && <Alert type="error">{error ?? serverError}</Alert>}

      <Field label="What would you like to change?" htmlFor="request-type" required>
        <select id="request-type" value={type} onChange={(e) => setType(e.target.value as ChangeRequestType | '')}>
          <option value="">Select request type</option>
          {CHANGE_REQUEST_TYPES.map((t) => <option key={t} value={t}>{t}</option>)}
        </select>
      </Field>

      {wantsNewTimes && (
        <Field label="New Preferred Teaching Times" required
               hint="The first selection is 1st priority, the second 2nd, the third 3rd. Click a selected slot again to remove it.">
          <TimePreferencePicker value={times} onChange={setTimes} />
          <div className={styles.clear}>
            <Button variant="secondary" onClick={() => setTimes([])}>Clear selections</Button>
          </div>
        </Field>
      )}

      <Field label="Why do you need this change?" htmlFor="reason" required>
        <textarea id="reason" maxLength={2000} value={reason} onChange={(e) => setReason(e.target.value)}
                  placeholder="Explain why this change is needed..." />
      </Field>
    </Modal>
  );
}
