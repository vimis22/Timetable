import type { ReactNode } from 'react';
import type { AsyncState } from '@/shared/hooks/useAsync';
import { Alert } from '../Alert/Alert';

interface AsyncContentProps<T> {
  state: AsyncState<T>;
  children: (data: T) => ReactNode;
}

/** Shows a loading text or an error, and renders children only when data is available. */
export function AsyncContent<T>({ state, children }: AsyncContentProps<T>) {
  if (state.error) return <Alert type="error">{state.error}</Alert>;
  if (state.data === undefined) return <p className="muted">Loading…</p>;
  return <>{children(state.data)}</>;
}
