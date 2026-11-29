import { useState } from 'react';
import { Navigate, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { LoginForm } from '../components/LoginForm';
import { homePathFor } from '../components/RequireRole';
import type { Credentials } from '../types';
import styles from './LoginPage.module.css';

export function LoginPage() {
  const { user, login } = useAuth();
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  if (user) return <Navigate to={homePathFor(user.role)} replace />;

  const handleLogin = async (credentials: Credentials) => {
    setBusy(true);
    setError(null);
    try {
      const loggedIn = await login(credentials);
      navigate(homePathFor(loggedIn.role), { replace: true });
    } catch {
      setError('Invalid username or password.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className={styles.page}>
      <div className={styles.card}>
        <h1 className={styles.logo}>SDU</h1>
        <h2 className={styles.title}>Timetable Management System</h2>
        <p className={styles.subtitle}>Sign in to your account</p>
        <LoginForm onSubmit={handleLogin} busy={busy} error={error} />
      </div>
    </div>
  );
}
