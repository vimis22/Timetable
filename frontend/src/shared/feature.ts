import type { ReactNode } from 'react';

/**
 * Frontend counterpart of the backend's Feature interface.
 * Each feature folder exports one FeatureDefinition; app/ collects them and builds
 * the routes and sidebar from it. Adding a feature = adding one line in features/index.ts.
 */

/** Part of the application a route belongs to. Each area has its own layout and role. */
export type Area = 'admin' | 'planner' | 'lecturer';

export interface FeatureRoute {
  /** Relative to the area, e.g. "courses" → /admin/courses. Empty string = area start page. */
  path: string;
  element: ReactNode;
  /** Present if the route should appear in the sidebar. Lower order = higher up. */
  nav?: { label: string; icon?: string; order: number };
}

export interface FeatureDefinition {
  id: string;
  routes: Partial<Record<Area, FeatureRoute[]>>;
}
