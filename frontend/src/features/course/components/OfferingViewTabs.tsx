import { Button } from '@/shared/components';
import type { OfferingView } from '../types';

interface OfferingViewTabsProps {
  view: OfferingView;
  onChange: (view: OfferingView) => void;
}

export function OfferingViewTabs({ view, onChange }: OfferingViewTabsProps) {
  return (
    <>
      <Button variant={view === 'offered' ? 'primary' : 'secondary'} onClick={() => onChange('offered')}>Offered Courses</Button>
      <Button variant={view === 'muted' ? 'primary' : 'secondary'} onClick={() => onChange('muted')}>Muted Courses</Button>
    </>
  );
}
