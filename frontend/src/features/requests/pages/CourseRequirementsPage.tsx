import { useState } from 'react';
import { useParams, useSearchParams } from 'react-router-dom';
import { AsyncContent, FlashAlert, PageHeader } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { useFlashMessage } from '@/shared/hooks/useFlashMessage';
import { requestsApi } from '../api';
import { DeadlineNotice } from '../components/DeadlineNotice';
import { RequestChangeModal } from '../components/RequestChangeModal';
import { RequirementsForm } from '../components/RequirementsForm';
import { RequirementsLocked } from '../components/RequirementsLocked';
import type { NewChangeRequest, Requirement } from '../types';

/** Lecturer: submit requirements for a course once, then ask for changes through the admin. */
export function CourseRequirementsPage() {
  const courseId = Number(useParams().courseId);
  const [params] = useSearchParams();
  const semester = params.get('semester') ?? '';

  const context = useAsync(() => requestsApi.context(courseId, semester), [courseId, semester]);
  const flash = useFlashMessage();
  const [busy, setBusy] = useState(false);
  const [modalOpen, setModalOpen] = useState(params.get('openRequest') === '1');
  const [modalError, setModalError] = useState<string | null>(null);

  const submitRequirement = async (requirement: Requirement) => {
    setBusy(true);
    try {
      await requestsApi.submitRequirement(courseId, semester, requirement);
      flash.success('Your course requirements have been submitted. They are now locked and cannot be changed directly.');
      context.reload();
    } catch (e) {
      flash.error((e as Error).message);
    } finally {
      setBusy(false);
    }
  };

  const submitChangeRequest = async (request: NewChangeRequest) => {
    setBusy(true);
    setModalError(null);
    try {
      await requestsApi.submitChangeRequest(courseId, semester, request);
      setModalOpen(false);
      flash.success('Your change request has been sent to the administrator. You can follow its status under My Requests.');
    } catch (e) {
      setModalError((e as Error).message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <AsyncContent state={context}>
      {({ course, submitted, deadline, buildings }) => (
        <>
          <PageHeader title="Course Requirements" subtitle={`${course.code} — ${course.name}`} actions={<strong>{course.semester}</strong>} />
          <DeadlineNotice deadline={deadline} />
          <FlashAlert message={flash.message} onDismiss={flash.clear} />

          {submitted
            ? <RequirementsLocked onRequestChange={() => setModalOpen(true)} />
            : <RequirementsForm buildings={buildings} busy={busy} onSubmit={submitRequirement}
                                cancelTo={`/lecturer/courses?semester=${encodeURIComponent(semester)}`} />}

          <RequestChangeModal open={submitted && modalOpen} busy={busy} serverError={modalError}
                              onClose={() => setModalOpen(false)} onSubmit={submitChangeRequest} />
        </>
      )}
    </AsyncContent>
  );
}
