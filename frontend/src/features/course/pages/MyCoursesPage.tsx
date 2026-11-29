import { useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { AsyncContent, PageHeader, Panel, StatCard, StatGrid } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { SubmittedRequirementsModal } from '@/features/requests';
import { courseApi } from '../api';
import { MyCoursesTable } from '../components/MyCoursesTable';
import { SemesterSelect } from '../components/SemesterSelect';
import type { MyCourse } from '../types';
import styles from './MyCoursesPage.module.css';

/** Lecturer: courses allocated to me in a semester, with requirement status. */
export function MyCoursesPage() {
  const [params, setParams] = useSearchParams();
  const semesters = useAsync(courseApi.mySemesters, []);
  const requested = params.get('semester');
  const semester = requested && semesters.data?.includes(requested) ? requested : semesters.data?.[0];

  const courses = useAsync(loadCourses(semesters.data, semester), [semester, semesters.data]);
  const [showRequirementsFor, setShowRequirementsFor] = useState<MyCourse | null>(null);

  return (
    <>
      <PageHeader title="Teacher Dashboard" subtitle="My Allocated Courses" />

      <Panel title="My Allocated Courses"
             description="Classes run in fixed four-hour sessions: 08:00–12:00 or 12:00–16:00. Schedules will appear here once they are added to the system.">
        <div className={styles.semester}>
          <SemesterSelect label="Current Term / Semester" value={semester} options={semesters.data ?? []}
                          emptyText="No assigned semesters" onChange={(s) => setParams({ semester: s })} />
        </div>
        <AsyncContent state={courses}>
          {(rows) => <MyCoursesTable courses={rows} onSeeRequirements={setShowRequirementsFor} />}
        </AsyncContent>
      </Panel>

      <StatGrid>
        <StatCard label="My Courses" value={courses.data?.length ?? 0} />
        <StatCard label="Total Students" value="—" hint="Student enrollment data is not connected yet." />
        <StatCard label="Class Sessions / Week" value="—" hint="Course schedules are not recorded yet." />
      </StatGrid>

      <SubmittedRequirementsModal course={showRequirementsFor} onClose={() => setShowRequirementsFor(null)} />
    </>
  );
}

/** Nothing to load until the semesters are known; no semesters means no courses. */
function loadCourses(semesters: string[] | undefined, semester: string | undefined) {
  if (semesters === undefined) return null;
  if (!semester) return () => Promise.resolve<MyCourse[]>([]);
  return () => courseApi.myCourses(semester);
}
