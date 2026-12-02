import type { Theme } from '@/shared/components';
import type { Area } from '@/shared/feature';
import type { Role } from '@/shared/types';

interface AreaConfig {
  role: Role;
  theme: Theme;
  brand: string;
  brandSubtitle?: string;
}

/** Each area of the app: who may enter it and how it looks. */
export const AREAS: Record<Area, AreaConfig> = {
  admin: { role: 'ADMIN', theme: 'admin', brand: 'SDU Admin' },
  planner: { role: 'PLANNER', theme: 'planner', brand: 'SDU Planner' },
  lecturer: { role: 'TEACHER', theme: 'lecturer', brand: '◆ SDU', brandSubtitle: 'Syddansk Universitet' },
};
