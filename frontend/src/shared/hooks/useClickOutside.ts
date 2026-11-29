import { useEffect, useRef, type RefObject } from 'react';

/** Calls `onOutside` when the user clicks anywhere outside the referenced element. */
export function useClickOutside(ref: RefObject<HTMLElement>, onOutside: () => void) {
  const callback = useRef(onOutside);
  callback.current = onOutside;

  useEffect(() => {
    const handle = (event: MouseEvent) => {
      if (ref.current && !ref.current.contains(event.target as Node)) callback.current();
    };
    document.addEventListener('mousedown', handle);
    return () => document.removeEventListener('mousedown', handle);
  }, [ref]);
}
