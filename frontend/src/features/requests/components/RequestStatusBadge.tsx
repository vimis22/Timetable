import { StatusBadge, type BadgeTone } from '@/shared/components';
import type { RequestStatus } from '../types';

const TONES: Record<RequestStatus, BadgeTone> = {
  Pending: 'warning',
  Approved: 'success',
  Rejected: 'danger',
};

export function RequestStatusBadge({ status }: { status: RequestStatus }) {
  return <StatusBadge tone={TONES[status]}>{status}</StatusBadge>;
}
