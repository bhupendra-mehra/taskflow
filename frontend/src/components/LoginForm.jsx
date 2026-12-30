import { useState } from 'react';
import { extractApiError, login } from '../api/client';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * Sign-in form component for Sanctum token authentication.
 *
 * Performs client-side email/password validation, submits credentials to
 * POST /api/login, displays API errors, and notifies the parent App on success.
 */
function LoginForm({ onSuccess }) {
  const [email, setEmail] = useState('test@example.com');
  const [password, setPassword] = useState('password');
  const [touched, setTouched] = useState({ email: false, password: false });
  const [loading, setLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');

  const emailError = !email.trim()
    ? 'Email is required.'
    : !EMAIL_PATTERN.test(email.trim())
      ? 'Enter a valid email address.'
      : '';
  const passwordError = !password ? 'Password is required.' : '';

  /**
   * Validates inputs, calls the login API, and triggers the parent session loader.
   */
  async function handleSubmit(event) {
    event.preventDefault();
    setTouched({ email: true, password: true });

    if (emailError || passwordError) {
      return;
    }

    setLoading(true);
    setErrorMessage('');

    try {
      await login({ email: email.trim(), password });
      await onSuccess();
    } catch (error) {
      setErrorMessage(extractApiError(error, 'Login failed. Please try again.'));
    } finally {
      setLoading(false);
    }
  }

  return (
    <section className="card login-card">
      <h2>Sign in</h2>
      <p className="hint">Use your TaskFlow account to manage your tasks.</p>

      {errorMessage && (
        <div className="alert alert-error" role="alert">
          {errorMessage}
        </div>
      )}

      <form onSubmit={handleSubmit} noValidate>
        <label htmlFor="email">Email</label>
        <input
          id="email"
          type="email"
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          onBlur={() => setTouched((prev) => ({ ...prev, email: true }))}
          autoComplete="username"
          placeholder="you@example.com"
        />
        {touched.email && emailError && <div className="field-error">{emailError}</div>}

        <label htmlFor="password">Password</label>
        <input
          id="password"
          type="password"
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          onBlur={() => setTouched((prev) => ({ ...prev, password: true }))}
          autoComplete="current-password"
          placeholder="Enter your password"
        />
        {touched.password && passwordError && (
          <div className="field-error">{passwordError}</div>
        )}

        <div className="form-actions">
          <button type="submit" disabled={loading}>
            {loading ? 'Signing in...' : 'Sign in'}
          </button>
        </div>
      </form>

      <p className="demo-note">
        Seeded demo account: <strong>test@example.com</strong> / <strong>password</strong>
      </p>
    </section>
  );
}

export default LoginForm;
