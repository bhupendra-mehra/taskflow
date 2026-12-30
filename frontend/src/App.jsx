import { useCallback, useEffect, useState } from 'react';
import {
  clearStoredToken,
  fetchCurrentUser,
  getHealth,
  getStoredToken,
  logout,
  setUnauthorizedHandler,
} from './api/client';
import LoginForm from './components/LoginForm';
import TaskDashboard from './components/TaskDashboard';
import './App.css';
import { Analytics } from '@vercel/analytics/next';

/**
 * Root application shell for TaskFlow.
 *
 * Manages authentication token state, loads the current user profile, monitors
 * backend/database health via GET /api/health, registers the global 401 session
 * handler, and switches between LoginForm and TaskDashboard.
 */
function App() {
  const [token, setToken] = useState(() => getStoredToken());
  const [user, setUser] = useState(null);
  const [health, setHealth] = useState(null);
  const [healthError, setHealthError] = useState(null);

  /**
   * Clears the stored token and resets auth state (invoked on HTTP 401 responses).
   */
  const clearSession = useCallback(() => {
    clearStoredToken();
    setToken(null);
    setUser(null);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(clearSession);
    return () => setUnauthorizedHandler(null);
  }, [clearSession]);

  useEffect(() => {
    let isMounted = true;

    getHealth()
      .then((data) => {
        if (isMounted) {
          setHealth(data);
          setHealthError(null);
        }
      })
      .catch((error) => {
        if (isMounted) {
          setHealthError(error.message);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  useEffect(() => {
    if (!token) {
      return undefined;
    }

    let isMounted = true;

    fetchCurrentUser()
      .then((currentUser) => {
        if (isMounted) {
          setUser(currentUser);
        }
      })
      .catch(() => {
        // 401 is handled globally via setUnauthorizedHandler
      });

    return () => {
      isMounted = false;
    };
  }, [token]);

  /**
   * Syncs the newly stored token into state and fetches the signed-in user profile.
   */
  async function handleLoginSuccess() {
    setToken(getStoredToken());
    try {
      const currentUser = await fetchCurrentUser();
      setUser(currentUser);
    } catch {
      // User details will load on next authenticated request
    }
  }

  /**
   * Calls the logout API, clears the stored token, and resets user state.
   */
  async function handleLogout() {
    await logout();
    setToken(null);
    setUser(null);
  }

  const dbStatus = healthError
    ? 'API offline'
    : health
      ? `API ${health.status} · DB ${health.database}`
      : 'Checking API...';

  return (
    <main className="container">
      <header className="app-header">
        <div>
          <h1>TaskFlow</h1>
          <span className="subtitle">Staging Test React + Laravel Sanctum</span>
        </div>
        <span
          className={`health-pill ${healthError ? 'offline' : health?.database === 'connected' ? 'online' : ''}`}
          title={health?.timestamp || ''}
        >
          {dbStatus}
        </span>
      </header>

      {token ? (
        <TaskDashboard user={user} onLogout={handleLogout} />
      ) : (
        <LoginForm onSuccess={handleLoginSuccess} />
      )}
      <Analytics />
    </main>
  );
}

export default App;
