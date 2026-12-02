import type { FeatureDefinition } from '@/shared/feature';
import { SchedulePage } from './pages/SchedulePage';

export const schedulingFeature: FeatureDefinition = {
  id: 'scheduling',
  routes: {
    planner: [{ path: 'schedule', element: <SchedulePage />, nav: { label: 'Schedule', icon: '▤', order: 10 } }],
  },
};
