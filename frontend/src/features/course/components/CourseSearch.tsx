import { useRef, useState, type KeyboardEvent } from 'react';
import { useClickOutside } from '@/shared/hooks/useClickOutside';
import type { CourseOffering } from '../types';
import styles from './CourseSearch.module.css';

interface CourseSearchProps {
  label: string;
  offerings: CourseOffering[];
  onPick: (offering: CourseOffering) => void;
}

const MAX_SUGGESTIONS = 12;

/** Type-ahead search over the courses in the table; picking one scrolls to its row. */
export function CourseSearch({ label, offerings, onPick }: CourseSearchProps) {
  const [query, setQuery] = useState('');
  const [open, setOpen] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);
  useClickOutside(containerRef, () => setOpen(false));

  const search = query.trim().toLowerCase();
  const matches = search
    ? offerings.filter((o) => `${o.code} ${o.name}`.toLowerCase().includes(search)).slice(0, MAX_SUGGESTIONS)
    : [];

  const pick = (offering: CourseOffering) => {
    setQuery(`${offering.code} — ${offering.name}`);
    setOpen(false);
    onPick(offering);
  };

  const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') setOpen(false);
    if (event.key === 'Enter' && matches[0]) {
      event.preventDefault();
      pick(matches[0]);
    }
  };

  return (
    <div className={styles.search} ref={containerRef}>
      <label className={styles.label} htmlFor="course-search">{label}</label>
      <input
        id="course-search"
        type="search"
        value={query}
        placeholder="Start typing a course code or name..."
        autoComplete="off"
        onChange={(e) => { setQuery(e.target.value); setOpen(true); }}
        onFocus={() => setOpen(true)}
        onKeyDown={handleKeyDown}
      />
      {open && search && (
        <div className={styles.suggestions} role="listbox">
          {matches.length === 0 && <div className={styles.empty}>No courses match your search in this semester.</div>}
          {matches.map((offering) => (
            <button key={offering.courseId} type="button" role="option" aria-selected="false"
                    className={styles.suggestion} onClick={() => pick(offering)}>
              <strong>{offering.code}</strong>
              <span>{offering.name}</span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
