import { useCallback, useState } from 'react';
import type { AlertType } from '@/shared/components/Alert/Alert';

export interface FlashMessage {
  type: AlertType;
  text: string;
}

/**
 * Success/error message shown at the top of a page after an action.
 * `initial` lets a page show a message handed over from the previous page
 * (navigate(path, { state: { flash } })), like the PHP session messages.
 */
export function useFlashMessage(initial: FlashMessage | null = null) {
  const [message, setMessage] = useState<FlashMessage | null>(initial);
  const success = useCallback((text: string) => setMessage({ type: 'success', text }), []);
  const error = useCallback((text: string) => setMessage({ type: 'error', text }), []);
  const clear = useCallback(() => setMessage(null), []);
  return { message, success, error, clear };
}
