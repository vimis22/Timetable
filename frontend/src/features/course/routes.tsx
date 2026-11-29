import type { FeatureDefinition } from '@/shared/feature';
import { AddCoursePage } from './pages/AddCoursePage';
import { AllCoursesPage } from './pages/AllCoursesPage';
import { MyCoursesPage } from './pages/MyCoursesPage';

export const courseFeature: FeatureDefinition = {
  id: 'course',
  routes: {
    admin: [
      { path: 'courses', element: <AllCoursesPage />, nav: { label: 'All Courses', icon: '▣', order: 10 } },
      { path: 'courses/new', element: <AddCoursePage /> },
    ],
    lecturer: [
      { path: 'courses', element: <MyCoursesPage />, nav: { label: 'My Courses', icon: '▣', order: 10 } },
    ],
  },
};
