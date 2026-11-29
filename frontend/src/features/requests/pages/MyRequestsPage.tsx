import { AsyncContent, Button, PageHeader, Panel } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { requestsApi } from '../api';
import { MyRequestsTable } from '../components/MyRequestsTable';

/** Lecturer: status of the change requests they have sent. */
export function MyRequestsPage() {
  const requests = useAsync(requestsApi.myChangeRequests, []);

  return (
    <>
      <PageHeader title="My Requests" subtitle="View the change requests you have submitted to the administrator." />
      <Panel>
        <AsyncContent state={requests}>{(rows) => <MyRequestsTable requests={rows} />}</AsyncContent>
      </Panel>
      <Button variant="secondary" to="/lecturer/courses">← Back to My Courses</Button>
    </>
  );
}
