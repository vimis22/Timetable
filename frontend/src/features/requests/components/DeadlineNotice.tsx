import { Alert } from '@/shared/components';
import { formatDateTime } from '@/shared/lib/format';

export function DeadlineNotice({ deadline }: { deadline: string | null }) {
  return (
    <Alert type="warning">
      <strong>Requirements submission deadline: </strong>
      {deadline ? formatDateTime(deadline) : 'The administrator has not set the deadline yet.'}
    </Alert>
  );
}
