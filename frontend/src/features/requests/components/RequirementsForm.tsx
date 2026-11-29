import { useState, type FormEvent } from 'react';
import { Alert, Button, Field, Panel } from '@/shared/components';
import { CLASSROOM_TYPES, SEAT_COLUMN_OPTIONS } from '../constants';
import { validateRequirement } from '../lib/validate';
import type { Requirement } from '../types';
import { EquipmentSelector } from './EquipmentSelector';
import { TimePreferencePicker } from './TimePreferencePicker';
import styles from './RequirementsForm.module.css';

interface RequirementsFormProps {
  buildings: string[];
  busy: boolean;
  cancelTo: string;
  onSubmit: (requirement: Requirement) => void;
}

const EMPTY: Requirement = {
  preferredTimes: [],
  classroomType: null,
  minimumCapacity: null,
  equipment: {},
  preferredBuilding: '',
  seatColumns: 2,
  specialRequirements: '',
};

/** First-time requirements form. After submission it is replaced by RequirementsLocked. */
export function RequirementsForm({ buildings, busy, cancelTo, onSubmit }: RequirementsFormProps) {
  const [form, setForm] = useState<Requirement>(EMPTY);
  const [error, setError] = useState<string | null>(null);

  const update = <K extends keyof Requirement>(field: K, value: Requirement[K]) =>
    setForm((current) => ({ ...current, [field]: value }));

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    const problem = validateRequirement(form);
    setError(problem);
    if (!problem) onSubmit({ ...form, specialRequirements: form.specialRequirements.trim() });
  };

  return (
    <form onSubmit={handleSubmit}>
      {error && <Alert type="error">{error}</Alert>}

      <Panel title="Preferred Teaching Times"
             description="Choose exactly three preferred weekday and session combinations. Classes run in fixed four-hour sessions.">
        <TimePreferencePicker value={form.preferredTimes} onChange={(times) => update('preferredTimes', times)} />
      </Panel>

      <Panel title="Classroom Requirements">
        <Field label="Classroom Type" htmlFor="classroom-type">
          <select id="classroom-type" value={form.classroomType ?? ''} onChange={(e) => update('classroomType', e.target.value || null)}>
            <option value="">Select classroom type</option>
            {CLASSROOM_TYPES.map((type) => <option key={type} value={type}>{type}</option>)}
          </select>
        </Field>

        <Field label="Minimum Classroom Capacity" htmlFor="minimum-capacity">
          <input id="minimum-capacity" type="number" min={1} max={1000} placeholder="Enter minimum number of seats"
                 value={form.minimumCapacity ?? ''}
                 onChange={(e) => update('minimumCapacity', e.target.value ? Number(e.target.value) : null)} />
        </Field>

        <Field label="Required Equipment">
          <EquipmentSelector value={form.equipment} onChange={(equipment) => update('equipment', equipment)} />
        </Field>

        <Field label="Preferred Building" htmlFor="preferred-building" required hint="You must select a building before submitting.">
          <select id="preferred-building" required value={form.preferredBuilding} onChange={(e) => update('preferredBuilding', e.target.value)}>
            <option value="">Choose your preferred building</option>
            {buildings.map((building) => <option key={building} value={building}>{building}</option>)}
          </select>
        </Field>

        <Field label="Seat Distribution" htmlFor="seat-columns">
          <select id="seat-columns" value={form.seatColumns} onChange={(e) => update('seatColumns', Number(e.target.value))}>
            {SEAT_COLUMN_OPTIONS.map((n) => <option key={n} value={n}>{n} column{n > 1 ? 's' : ''}</option>)}
          </select>
        </Field>

        <Field label="Special Requirements" htmlFor="special-requirements">
          <textarea id="special-requirements" maxLength={2000} value={form.specialRequirements}
                    placeholder="Enter any additional classroom or teaching requirements"
                    onChange={(e) => update('specialRequirements', e.target.value)} />
        </Field>
      </Panel>

      <div className={styles.actions}>
        <Button type="submit" disabled={busy}>Submit Requirements</Button>
        <Button variant="secondary" to={cancelTo}>Cancel</Button>
      </div>
    </form>
  );
}
