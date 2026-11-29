import { PageHeader } from '@/shared/components';
import { useCurrentUser } from '@/features/user';
import { DashboardCard, DashboardGrid } from '../components/DashboardCard';

export function TeacherDashboardPage() {
  const user = useCurrentUser();

  return (
    <>
      <PageHeader title="SDU Teacher Dashboard" subtitle={`Welcome, ${user.fullName}!`} />
      <h2>My Teaching</h2>
      <DashboardGrid>
        <DashboardCard
          title="My Courses"
          description="See the courses allocated to you and submit your course requirements."
          action={{ label: 'View Courses', to: '/lecturer/courses' }}
        />
        <DashboardCard
          title="Classrooms"
          description="View classroom information and available facilities."
          action={{ label: 'View Classrooms', to: '/lecturer/classrooms' }}
        />
        <DashboardCard
          title="My Requests"
          description="Follow the status of the change requests you have sent to the administrator."
          action={{ label: 'View Requests', to: '/lecturer/requests' }}
        />
      </DashboardGrid>
    </>
  );
}
