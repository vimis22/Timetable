import { useState } from 'react';
import { useLocation, useSearchParams } from 'react-router-dom';
import { AsyncContent, Button, FlashAlert, PageHeader, Panel } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useFlashMessage, type FlashMessage } from '@/shared/hooks/useFlashMessage';
import { useCurrentUser, userApi, type UserSummary } from '@/features/user';
import { courseApi } from '../api';
import { resolveSemester } from '../lib/resolveSemester';
import { AssignLecturerModal } from '../components/AssignLecturerModal';
import { CourseDetailsModal } from '../components/CourseDetailsModal';
import { CourseSearch } from '../components/CourseSearch';
import { OfferingSummary } from '../components/OfferingSummary';
import { OfferingTable, offeringRowId } from '../components/OfferingTable';
import { OfferingViewTabs } from '../components/OfferingViewTabs';
import { SemesterSelect } from '../components/SemesterSelect';
import type { CourseOffering, OfferingView } from '../types';
import styles from './AllCoursesPage.module.css';

/** Admin: courses offered in a semester, lecturer assignment, mute and delete. */
export function AllCoursesPage() {
  const user = useCurrentUser();
  const location = useLocation();
  const [params, setParams] = useSearchParams();
  const flash = useFlashMessage((location.state as { flash?: FlashMessage } | null)?.flash ?? null);

  // Semester and view live in the URL, so the page can be bookmarked and reloaded.
  const semesters = useAsync(courseApi.semesters, []);
  const semester = resolveSemester(params.get('semester'), semesters.data);
  const view: OfferingView = params.get('view') === 'muted' ? 'muted' : 'offered';
  const showPage = (next: { semester?: string; view?: OfferingView }) =>
    setParams({ semester: next.semester ?? semester ?? '', view: next.view ?? view });

  const offerings = useAsync(semester ? () => courseApi.offerings(semester, view) : null, [semester, view]);
  const lecturers = useAsync(() => userApi.listByRole('LECTURER'), []);

  const [detailsFor, setDetailsFor] = useState<CourseOffering | null>(null);
  const [assignFor, setAssignFor] = useState<CourseOffering | null>(null);
  const [highlightedId, setHighlightedId] = useState<number | null>(null);

  /** Runs a change, shows the result and reloads the table. */
  const perform = async (change: () => Promise<unknown>, successText: string) => {
    setDetailsFor(null);
    setAssignFor(null);
    try {
      await change();
      flash.success(successText);
      offerings.reload();
    } catch (e) {
      flash.error((e as Error).message);
    }
  };

  const assign = (offering: CourseOffering, lecturer: UserSummary) => {
    if (!confirm(`Assign ${lecturer.fullName} to ${offering.code} for ${offering.semester}?`)) return;
    perform(() => courseApi.assignLecturer(offering.courseId, lecturer.id, offering.semester),
      'Lecturer successfully assigned to the course.');
  };

  const toggleMute = (offering: CourseOffering) => {
    const question = offering.muted
      ? `Restore ${offering.code} to the offered courses list?`
      : `Mute ${offering.code} for ${offering.semester}? It will remain stored and can be restored later.`;
    if (!confirm(question)) return;
    perform(() => courseApi.setMuted(offering.courseId, offering.semester, !offering.muted),
      offering.muted
        ? 'Course offering restored to the active course list.'
        : 'Course offering muted. It is stored and can be restored from Muted Courses.');
  };

  const remove = (offering: CourseOffering) => {
    if (!confirm(`Permanently delete ${offering.code} from the course catalog? This is irreversible and will be blocked if related assignments, requirements, or change requests exist.`)) return;
    perform(() => courseApi.deleteCourse(offering.courseId), `Course ${offering.code} was deleted from the catalog.`);
  };

  const highlight = (offering: CourseOffering) => {
    document.getElementById(offeringRowId(offering.courseId))?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setHighlightedId(null);
    requestAnimationFrame(() => setHighlightedId(offering.courseId));
  };

  return (
    <>
      <PageHeader title="All Courses" subtitle={`Welcome, ${user.fullName}. View courses and manage lecturer assignments.`} />
      <FlashAlert message={flash.message} onDismiss={flash.clear} />

      <div className={styles.toolbar}>
        <div className={styles.semester}>
          <SemesterSelect value={semester} options={semesters.data ?? []} onChange={(s) => showPage({ semester: s })} />
        </div>
        <Button to="/admin/courses/new">＋ Add Courses</Button>
      </div>

      <AsyncContent state={offerings}>
        {(rows) => (
          <>
            <OfferingSummary offerings={rows} />
            <Panel
              title={`${view === 'muted' ? 'Muted Courses' : 'Course List'} — ${semester ?? ''}`}
              actions={<OfferingViewTabs view={view} onChange={(v) => showPage({ view: v })} />}
            >
              {rows.length > 0 && (
                <CourseSearch label={`Search ${view} courses`} offerings={rows} onPick={highlight} />
              )}
              <OfferingTable offerings={rows} highlightedId={highlightedId} onOpenDetails={setDetailsFor} onAssign={setAssignFor} />
            </Panel>
          </>
        )}
      </AsyncContent>

      <CourseDetailsModal offering={detailsFor} onClose={() => setDetailsFor(null)} onToggleMute={toggleMute} onDelete={remove} />
      <AssignLecturerModal offering={assignFor} lecturers={lecturers.data ?? []} onClose={() => setAssignFor(null)} onAssign={assign} />
    </>
  );
}
