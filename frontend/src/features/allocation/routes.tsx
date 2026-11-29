import type { FeatureDefinition } from '@/shared/feature';
import { ClassroomsPage } from './pages/ClassroomsPage';

export const allocationFeature: FeatureDefinition = {
  id: 'allocation',
  routes: {
    lecturer: [
      { path: 'classrooms', element: <ClassroomsPage />, nav: { label: 'Classrooms', icon: '⌂', order: 20 } },
    ],
  },
};
