import type { FeatureDefinition } from '@/shared/feature';
import { AdminDashboardPage } from './pages/AdminDashboardPage';
import { PlannerDashboardPage } from './pages/PlannerDashboardPage';
import { TeacherDashboardPage } from './pages/TeacherDashboardPage';

export const pageFeature: FeatureDefinition = {
  id: 'page',
  routes: {
    admin: [{ path: '', element: <AdminDashboardPage />, nav: { label: 'Dashboard', icon: '▦', order: 0 } }],
    planner: [{ path: '', element: <PlannerDashboardPage />, nav: { label: 'Dashboard', icon: '▦', order: 0 } }],
    lecturer: [{ path: '', element: <TeacherDashboardPage />, nav: { label: 'Dashboard', icon: '▦', order: 0 } }],
  },
};
