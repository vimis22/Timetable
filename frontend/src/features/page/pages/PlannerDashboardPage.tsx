import { AsyncContent, PageHeader, StatCard, StatGrid } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useCurrentUser } from '@/features/user';
import { pageApi } from '../api';
import { DashboardCard, DashboardGrid } from '../components/DashboardCard';

export function PlannerDashboardPage() {
  const user = useCurrentUser();
  const stats = useAsync(pageApi.planner, []);

  return (
    <>
      <PageHeader title="Planner Dashboard" subtitle={`Welcome, ${user.fullName}.`} />
      <AsyncContent state={stats}>
        {(s) => (
          <StatGrid>
            <StatCard label={`Offered courses · ${s.semester}`} value={s.offeredCourses} />
            <StatCard label="Scheduled sessions" value={s.sessions} />
            <StatCard label="Conflicts" value={s.conflicts} hint={s.conflicts > 0 ? 'Solve them before publishing.' : 'Ready to publish.'} />
            <StatCard label="Pending change requests" value={s.pendingChangeRequests} />
          </StatGrid>
        )}
      </AsyncContent>
      <DashboardGrid>
        <DashboardCard
          title="Schedule"
          description="See every session of the semester, solve conflicts by moving sessions, and publish the schedule."
          action={{ label: 'Open Schedule', to: '/planner/schedule' }}
        />
        <DashboardCard
          title="Change Requests"
          description="Review teachers' requests to change their submitted classroom or preferred times."
          action={{ label: 'Review Requests', to: '/planner/change-requests' }}
        />
      </DashboardGrid>
    </>
  );
}
