import { StatCard, StatGrid } from '@/shared/components';
import type { CourseOffering } from '../types';

export function OfferingSummary({ offerings }: { offerings: CourseOffering[] }) {
  const assigned = offerings.filter((o) => o.lecturer !== null).length;
  return (
    <StatGrid>
      <StatCard label="Total Courses" value={offerings.length} />
      <StatCard label="Assigned Lecturers" value={assigned} />
      <StatCard label="Unassigned Courses" value={offerings.length - assigned} />
    </StatGrid>
  );
}
