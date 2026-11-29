import { useState, type FormEvent } from 'react';
import { Alert, Button, Field } from '@/shared/components';
import type { Credentials } from '../types';

interface LoginFormProps {
  onSubmit: (credentials: Credentials) => void;
  busy: boolean;
  error: string | null;
}

export function LoginForm({ onSubmit, busy, error }: LoginFormProps) {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    onSubmit({ username: username.trim(), password });
  };

  return (
    <form onSubmit={handleSubmit}>
      {error && <Alert type="error">{error}</Alert>}
      <Field label="Username" htmlFor="username">
        <input id="username" value={username} onChange={(e) => setUsername(e.target.value)}
               placeholder="Enter your username" autoComplete="username" required />
      </Field>
      <Field label="Password" htmlFor="password">
        <input id="password" type="password" value={password} onChange={(e) => setPassword(e.target.value)}
               placeholder="Enter your password" autoComplete="current-password" required />
      </Field>
      <Button type="submit" disabled={busy}>{busy ? 'Signing in…' : 'Login'}</Button>
    </form>
  );
}
