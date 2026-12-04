import type { FeatureDefinition } from '@/shared/feature';
import { SchedulePage } from './pages/SchedulePage';
import { TimetablePage } from './pages/TimetablePage';

export const schedulingFeature: FeatureDefinition = {
  id: 'scheduling',
  routes: {
    planner: [
      { path: 'timetable', element: <TimetablePage />, nav: { label: 'Timetable', icon: '▦', order: 5 } },
      { path: 'schedule', element: <SchedulePage />, nav: { label: 'Schedule', icon: '▤', order: 10 } },
    ],
  },
};
