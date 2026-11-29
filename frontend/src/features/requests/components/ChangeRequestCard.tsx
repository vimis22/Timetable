import { useState } from 'react';
import { Button } from '@/shared/components';
import { formatDateTime } from '@/shared/lib/format';
import type { ChangeRequest, Decision } from '../types';
import { PriorityPills } from './PriorityPills';
import { RequestStatusBadge } from './RequestStatusBadge';
import styles from './ChangeRequestCard.module.css';

interface ChangeRequestCardProps {
  request: ChangeRequest;
  onDecide: (request: ChangeRequest, decision: Decision, response: string) => void;
}

/** One lecturer request in the admin review list. Pending requests get approve/reject controls. */
export function ChangeRequestCard({ request, onDecide }: ChangeRequestCardProps) {
  return (
    <article className={styles.card}>
      <header className={styles.header}>
        <div>
          <h3 className={styles.title}>{request.course.code} - {request.course.name}</h3>
          <div>Lecturer: {request.lecturer.fullName} ({request.lecturer.username})</div>
        </div>
        <RequestStatusBadge status={request.status} />
      </header>

      <div className={styles.details}>
        <Detail label="Semester" value={request.course.semester} />
        <Detail label="Request Type" value={request.type} />
        <Detail label="Submitted" value={formatDateTime(request.submittedAt)} />
      </div>

      <div className={styles.box}>
        <strong>Lecturer's Reason:</strong>
        <p className={styles.text}>{request.reason}</p>
        {request.requestedTimes.length > 0 && (
          <>
            <strong>Requested times:</strong>
            <PriorityPills times={request.requestedTimes} />
          </>
        )}
      </div>

      {request.status === 'Pending'
        ? <DecisionForm request={request} onDecide={onDecide} />
        : <DecisionResult request={request} />}
    </article>
  );
}

function Detail({ label, value }: { label: string; value: string }) {
  return (
    <div className={styles.detail}>
      <strong>{label}</strong>
      <span>{value}</span>
    </div>
  );
}

function DecisionForm({ request, onDecide }: ChangeRequestCardProps) {
  const [response, setResponse] = useState('');
  const id = `response-${request.id}`;
  return (
    <div>
      <label htmlFor={id}><strong>Admin Response (optional)</strong></label>
      <textarea id={id} className={styles.response} value={response} onChange={(e) => setResponse(e.target.value)}
                placeholder="Write a response to the lecturer..." />
      <div className={styles.actions}>
        <Button variant="success" onClick={() => onDecide(request, 'Approved', response.trim())}>Approve</Button>
        <Button variant="danger" onClick={() => onDecide(request, 'Rejected', response.trim())}>Reject</Button>
      </div>
    </div>
  );
}

function DecisionResult({ request }: { request: ChangeRequest }) {
  return (
    <div className={styles.box}>
      <strong>Admin Response:</strong>
      <p className={styles.text}>{request.adminResponse || 'No response provided.'}</p>
      {request.reviewedAt && <div><strong>Reviewed:</strong> {formatDateTime(request.reviewedAt)}</div>}
    </div>
  );
}
