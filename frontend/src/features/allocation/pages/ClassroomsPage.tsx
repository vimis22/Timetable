import { useSearchParams } from 'react-router-dom';
import { AsyncContent, Field, PageHeader, Panel } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { allocationApi } from '../api';
import { ClassroomTable } from '../components/ClassroomTable';
import type { ClassroomScope } from '../types';
import styles from './ClassroomsPage.module.css';

/** Lecturer: classroom facilities, either all rooms or only the rooms linked to me. */
export function ClassroomsPage() {
  const [params, setParams] = useSearchParams();
  const scope: ClassroomScope = params.get('scope') === 'mine' ? 'mine' : 'all';
  const classrooms = useAsync(() => allocationApi.classrooms(scope), [scope]);

  return (
    <>
      <PageHeader title="Classrooms" subtitle="View classroom information and facilities." />
      <Panel>
        <div className={styles.filter}>
          <Field label="Select Classroom" htmlFor="classroom-scope">
            <select id="classroom-scope" value={scope} onChange={(e) => setParams({ scope: e.target.value })}>
              <option value="all">All Classrooms</option>
              <option value="mine">My Classroom</option>
            </select>
          </Field>
        </div>
      </Panel>
      <Panel title={scope === 'mine' ? 'My Classrooms' : 'All Classrooms'}>
        <AsyncContent state={classrooms}>
          {(rows) => (
            <ClassroomTable classrooms={rows}
                            emptyText={scope === 'mine' ? 'No classrooms are linked to you yet.' : 'No classrooms have been added yet.'} />
          )}
        </AsyncContent>
      </Panel>
    </>
  );
}
