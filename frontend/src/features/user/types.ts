export type { CurrentUser, Role } from '@/shared/types';

export interface Credentials {
  username: string;
  password: string;
}

/** A user as shown in lists, e.g. the lecturer directory. */
export interface UserSummary {
  id: number;
  username: string;
  fullName: string;
  email: string | null;
}
