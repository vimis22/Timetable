import { Button, Panel } from '@/shared/components';

/** Shown instead of the form once requirements are submitted (they cannot be viewed or edited). */
export function RequirementsLocked({ onRequestChange }: { onRequestChange: () => void }) {
  return (
    <Panel title="Requirements Submitted">
      <p>Your requirements for this course and semester have been submitted.</p>
      <p><strong>You cannot view or make changes to the saved requirements directly.</strong></p>
      <p>If something needs to be changed, submit a request to the administrator.</p>
      <Button onClick={onRequestChange}>Request Changes</Button>
    </Panel>
  );
}
