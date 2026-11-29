import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Button, FlashAlert, PageHeader, Panel } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useFlashMessage } from '@/shared/hooks/useFlashMessage';
import type { SemesterCode } from '@/shared/types';
import { useCurrentUser } from '@/features/user';
import { courseApi } from '../api';
import { AddCourseForm } from '../components/AddCourseForm';
import { BulkSemesterModal } from '../components/BulkSemesterModal';
import type { CatalogCourse, NewCourse } from '../types';

const NO_COURSES: CatalogCourse[] = [];

/** Admin: add one course to the catalog, or set up a whole upcoming semester. */
export function AddCoursePage() {
  const user = useCurrentUser();
  const navigate = useNavigate();
  const flash = useFlashMessage();
  const catalog = useAsync(courseApi.catalog, []);
  const [bulkOpen, setBulkOpen] = useState(false);
  const [busy, setBusy] = useState(false);

  /** Saves, then returns to All Courses for that semester with a success message. */
  const saveAndReturn = async (save: () => Promise<void>, semester: SemesterCode, successText: string) => {
    setBusy(true);
    try {
      await save();
      navigate(`/admin/courses?semester=${encodeURIComponent(semester)}`, {
        state: { flash: { type: 'success', text: successText } },
      });
    } catch (e) {
      setBulkOpen(false);
      flash.error((e as Error).message);
    } finally {
      setBusy(false);
    }
  };

  const addCourse = (course: NewCourse) =>
    saveAndReturn(() => courseApi.addCourse(course), course.semester,
      `Course ${course.code} added for ${course.semester} successfully.`);

  const setupSemester = (semester: SemesterCode, courseIds: number[]) =>
    saveAndReturn(() => courseApi.setupSemester(semester, courseIds), semester,
      `Semester ${semester} was set up. Selected courses are offered; unselected courses are muted.`);

  return (
    <>
      <PageHeader
        title="Add Courses"
        subtitle={`Welcome, ${user.fullName}. Add a course to the course catalog and select the semester it will be offered.`}
        actions={<Button onClick={() => setBulkOpen(true)}>＋ Add All Courses</Button>}
      />
      <FlashAlert message={flash.message} onDismiss={flash.clear} />

      <Panel
        title="Course Information"
        description="Enter the course details and choose the term and year. The semester is saved using the official code format."
      >
        <AddCourseForm busy={busy} onSubmit={addCourse} />
      </Panel>

      <BulkSemesterModal
        open={bulkOpen}
        courses={catalog.data ?? NO_COURSES}
        busy={busy}
        onClose={() => setBulkOpen(false)}
        onSubmit={setupSemester}
      />
    </>
  );
}
