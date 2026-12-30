/**
 * Centralized API client for the TaskFlow React SPA.
 *
 * Manages Sanctum Bearer token persistence in localStorage, attaches Authorization
 * headers, handles global 401 session expiry, normalizes Laravel validation errors,
 * and exposes typed helper functions for health, auth, and task endpoints.
 */
const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api').replace(
  /\/$/,
  '',
);

const TOKEN_STORAGE_KEY = 'taskflow_token';

let unauthorizedHandler = null;

/**
 * Registers a callback invoked when an authenticated request returns HTTP 401.
 */
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler;
}

/**
 * Reads the persisted Sanctum token from localStorage, or null if unavailable.
 */
export function getStoredToken() {
  try {
    return localStorage.getItem(TOKEN_STORAGE_KEY);
  } catch {
    return null;
  }
}

/**
 * Saves the Sanctum Bearer token to localStorage after login.
 */
export function setStoredToken(token) {
  try {
    localStorage.setItem(TOKEN_STORAGE_KEY, token);
  } catch {
    // Ignore storage errors (e.g., private browsing restrictions)
  }
}

/**
 * Removes the persisted Sanctum Bearer token from localStorage.
 */
export function clearStoredToken() {
  try {
    localStorage.removeItem(TOKEN_STORAGE_KEY);
  } catch {
    // Ignore storage errors
  }
}

/**
 * Extracts a user-friendly error message from a Laravel JSON error response.
 */
export function extractApiError(error, fallback = 'Something went wrong.') {
  if (error?.body?.errors) {
    const firstKey = Object.keys(error.body.errors)[0];
    if (firstKey && error.body.errors[firstKey]?.length) {
      return error.body.errors[firstKey][0];
    }
  }

  if (error?.body?.message) {
    return error.body.message;
  }

  if (error?.isNetworkError) {
    return 'Unable to reach the server. Check that Laravel is running.';
  }

  if (error?.status) {
    return `${fallback} (HTTP ${error.status})`;
  }

  return error?.message || fallback;
}

/**
 * Shared fetch wrapper that sets JSON/Auth headers, parses responses, and raises structured errors.
 */
async function apiRequest(path, { method = 'GET', body, auth = true } = {}) {
  const headers = {
    Accept: 'application/json',
  };

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  const token = auth ? getStoredToken() : null;
  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  let response;
  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    const networkError = new Error('Unable to reach the server. Check that Laravel is running.');
    networkError.isNetworkError = true;
    throw networkError;
  }

  if (response.status === 401 && auth && unauthorizedHandler) {
    unauthorizedHandler();
  }

  if (response.status === 204) {
    return null;
  }

  let data = null;
  const contentType = response.headers.get('content-type') || '';
  if (contentType.includes('application/json')) {
    data = await response.json().catch(() => null);
  }

  if (!response.ok) {
    const error = new Error(data?.message || `API error: ${response.status}`);
    error.status = response.status;
    error.body = data;
    throw error;
  }

  return data;
}

/**
 * Fetches the backend health status from Laravel.
 */
export function getHealth() {
  return apiRequest('/health', { auth: false });
}

/**
 * Exchanges user credentials for a Sanctum token and persists it locally.
 */
export async function login(credentials) {
  const response = await apiRequest('/login', {
    method: 'POST',
    body: credentials,
    auth: false,
  });

  setStoredToken(response.token);
  return response;
}

/**
 * Fetches the currently authenticated user profile from GET /api/user.
 */
export function fetchCurrentUser() {
  return apiRequest('/user');
}

/**
 * Revokes the active Sanctum token on the backend and always clears local storage.
 */
export async function logout() {
  try {
    if (getStoredToken()) {
      await apiRequest('/logout', { method: 'POST', body: {} });
    }
  } catch {
    // Clear local session even if the server-side revoke fails
  } finally {
    clearStoredToken();
  }
}

/**
 * Fetches a paginated list of the user's tasks, optionally filtered by status.
 */
export function listTasks({ status = '', page = 1 } = {}) {
  const params = new URLSearchParams({ page: String(page) });
  if (status) {
    params.set('status', status);
  }

  return apiRequest(`/tasks?${params.toString()}`);
}

/**
 * Fetches a single task by ID from GET /api/tasks/{id}.
 */
export function getTask(id) {
  return apiRequest(`/tasks/${id}`);
}

/**
 * Creates a new task via POST /api/tasks.
 */
export function createTask(payload) {
  return apiRequest('/tasks', {
    method: 'POST',
    body: payload,
  });
}

/**
 * Partially updates an existing task via PATCH /api/tasks/{id}.
 */
export function updateTask(id, payload) {
  return apiRequest(`/tasks/${id}`, {
    method: 'PATCH',
    body: payload,
  });
}

/**
 * Marks a task as completed via PATCH /api/tasks/{id}/complete.
 */
export function completeTask(id) {
  return apiRequest(`/tasks/${id}/complete`, {
    method: 'PATCH',
    body: {},
  });
}

/**
 * Deletes a task permanently via DELETE /api/tasks/{id}.
 */
export function deleteTask(id) {
  return apiRequest(`/tasks/${id}`, {
    method: 'DELETE',
  });
}
