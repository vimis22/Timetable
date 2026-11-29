import { AsyncContent, EmptyState, FlashAlert, PageHeader, StatCard, StatGrid } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useFlashMessage } from '@/shared/hooks/useFlashMessage';
import { useCurrentUser } from '@/features/user';
import { requestsApi } from '../api';
import { ChangeRequestCard } from '../components/ChangeRequestCard';
import type { ChangeRequest, Decision } from '../types';

/** Admin: review lecturers' change requests. Pending requests are listed first. */
export function ChangeRequestsPage() {
  const user = useCurrentUser();
  const requests = useAsync(requestsApi.allChangeRequests, []);
  const flash = useFlashMessage();

  const decide = async (request: ChangeRequest, decision: Decision, response: string) => {
    if (!confirm('Are you sure you want to submit this decision?')) return;
    try {
      await requestsApi.decide(request.id, decision, response);
      flash.success(`Request ${decision.toLowerCase()} successfully.`);
      requests.reload();
    } catch (e) {
      flash.error((e as Error).message);
    }
  };

  return (
    <>
      <PageHeader title="Lecturer Change Requests" subtitle={`Welcome, ${user.fullName}.`} />
      <FlashAlert message={flash.message} onDismiss={flash.clear} />

      <AsyncContent state={requests}>
        {(rows) => (
          <>
            <StatGrid>
              <StatCard label="Pending requests" value={rows.filter((r) => r.status === 'Pending').length} />
            </StatGrid>
            {rows.length === 0
              ? <EmptyState title="No change requests found">Lecturers' submitted requests will appear here.</EmptyState>
              : rows.map((request) => <ChangeRequestCard key={request.id} request={request} onDecide={decide} />)}
          </>
        )}
      </AsyncContent>
    </>
  );
}
