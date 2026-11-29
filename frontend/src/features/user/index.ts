/** Public API of the user feature. Other code imports only from here. */
export { AuthProvider, useAuth, useCurrentUser } from './auth/AuthContext';
export { RequireRole, homePathFor } from './components/RequireRole';
export { LoginPage } from './pages/LoginPage';
export { userApi } from './api';
export type { UserSummary } from './types';
