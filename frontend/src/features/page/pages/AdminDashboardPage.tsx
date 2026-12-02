import { PageHeader } from '@/shared/components';
import { useCurrentUser } from '@/features/user';
import { DashboardCard, DashboardGrid } from '../components/DashboardCard';

export function AdminDashboardPage() {
  const user = useCurrentUser();

  return (
    <>
      <PageHeader title="Admin Dashboard" subtitle={`Welcome, ${user.fullName}.`} />
      <DashboardGrid>
        <DashboardCard
          title="All Courses"
          description="View all courses, check their assigned lecturers, and assign a lecturer to courses that have not yet been assigned."
          action={{ label: 'Manage Courses', to: '/admin/courses' }}
        />
        <DashboardCard
          title="Users"
          description="Create users, give them a role (Admin, Planner or Teacher) and reset passwords."
        />
        <DashboardCard
          title="Timetable Management"
          description="Manage timetable allocation and classroom scheduling for the university."
        />
        <DashboardCard
          title="System Management"
          description="Manage system settings and other administrative functions."
        />
      </DashboardGrid>
    </>
  );
}
