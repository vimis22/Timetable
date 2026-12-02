import type { FeatureDefinition } from '@/shared/feature';
import { ChangeRequestsPage } from './pages/ChangeRequestsPage';
import { CourseRequirementsPage } from './pages/CourseRequirementsPage';
import { MyRequestsPage } from './pages/MyRequestsPage';

export const requestsFeature: FeatureDefinition = {
  id: 'requests',
  routes: {
    planner: [
      { path: 'change-requests', element: <ChangeRequestsPage />, nav: { label: 'Change Requests', icon: '☷', order: 20 } },
    ],
    lecturer: [
      { path: 'courses/:courseId/requirements', element: <CourseRequirementsPage /> },
      { path: 'requests', element: <MyRequestsPage />, nav: { label: 'My Requests', icon: '▤', order: 30 } },
    ],
  },
};
