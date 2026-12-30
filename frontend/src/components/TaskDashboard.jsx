import { useCallback, useEffect, useState } from 'react';
import {
  completeTask,
  createTask,
  deleteTask,
  extractApiError,
  getTask,
  listTasks,
  updateTask,
} from '../api/client';

const STATUSES = [
  { value: 'pending', label: 'Pending' },
  { value: 'in_progress', label: 'In progress' },
  { value: 'completed', label: 'Completed' },
];

const EMPTY_FORM = {
  title: '',
  description: '',
  status: 'pending',
  due_date: '',
};

/**
 * Converts a snake_case task status into a display label (e.g., "in progress").
 */
function formatStatus(status) {
  return status.replace('_', ' ');
}

/**
 * Authenticated task management dashboard.
 *
 * Provides the signed-in user bar, create/edit task form, status filter,
 * task list with complete/edit/delete actions, and paginated navigation.
 */
function TaskDashboard({ user, onLogout }) {
  const [tasks, setTasks] = useState([]);
  const [meta, setMeta] = useState(null);
  const [filterStatus, setFilterStatus] = useState('');
  const [currentPage, setCurrentPage] = useState(1);

  const [form, setForm] = useState(EMPTY_FORM);
  const [titleTouched, setTitleTouched] = useState(false);
  const [editingId, setEditingId] = useState(null);

  const [loadingTasks, setLoadingTasks] = useState(true);
  const [saving, setSaving] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [successMessage, setSuccessMessage] = useState('');
  const [listError, setListError] = useState('');
  const [formError, setFormError] = useState('');

  /**
   * Fetches tasks for the specified status filter and page number from the API.
   */
  const loadTasks = useCallback(async (status, page) => {
    setLoadingTasks(true);
    setListError('');

    try {
      const response = await listTasks({ status, page });
      setTasks(response.data);
      setMeta(response.meta);
      setCurrentPage(response.meta.current_page);
    } catch (error) {
      setListError(extractApiError(error, 'Failed to load tasks.'));
    } finally {
      setLoadingTasks(false);
    }
  }, []);

  useEffect(() => {
    let isMounted = true;

    listTasks({ status: '', page: 1 })
      .then((response) => {
        if (isMounted) {
          setTasks(response.data);
          setMeta(response.meta);
          setCurrentPage(response.meta.current_page);
          setListError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setListError(extractApiError(error, 'Failed to load tasks.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setLoadingTasks(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  const titleError = !form.title.trim()
    ? 'Title is required.'
    : form.title.trim().length > 255
      ? 'Title must be 255 characters or fewer.'
      : '';

  /**
   * Clears edit mode, resets form inputs, and dismisses form errors.
   */
  function resetForm() {
    setEditingId(null);
    setForm(EMPTY_FORM);
    setTitleTouched(false);
    setFormError('');
  }

  /**
   * Applies the selected status filter and reloads page 1 of the task list.
   */
  function handleFilterChange(event) {
    const nextStatus = event.target.value;
    setFilterStatus(nextStatus);
    loadTasks(nextStatus, 1);
  }

  /**
   * Validates and submits either a new task creation or an existing task update.
   */
  async function handleSaveTask(event) {
    event.preventDefault();
    setTitleTouched(true);

    if (titleError) {
      return;
    }

    const payload = {
      title: form.title.trim(),
      description: form.description.trim() || null,
      status: form.status,
      due_date: form.due_date || null,
    };

    setSaving(true);
    setFormError('');
    setSuccessMessage('');

    try {
      if (editingId) {
        await updateTask(editingId, payload);
        resetForm();
        setSuccessMessage('Task updated.');
        await loadTasks(filterStatus, currentPage);
      } else {
        await createTask(payload);
        resetForm();
        setSuccessMessage('Task created.');
        await loadTasks(filterStatus, 1);
      }
    } catch (error) {
      setFormError(extractApiError(error, 'Could not save task.'));
    } finally {
      setSaving(false);
    }
  }

  /**
   * Fetches the latest task data from the API and populates the form for editing.
   */
  async function handleStartEdit(task) {
    setFormError('');
    setSuccessMessage('');
    setListError('');

    try {
      const { data } = await getTask(task.id);
      setEditingId(data.id);
      setForm({
        title: data.title,
        description: data.description ?? '',
        status: data.status,
        due_date: data.due_date ?? '',
      });
      setTitleTouched(false);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
      setListError(extractApiError(error, 'Could not load task for editing.'));
    }
  }

  /**
   * Marks the selected task as completed and refreshes the current page.
   */
  async function handleCompleteTask(task) {
    setListError('');
    setSuccessMessage('');

    try {
      await completeTask(task.id);
      setSuccessMessage('Task marked as completed.');
      await loadTasks(filterStatus, currentPage);
    } catch (error) {
      setListError(extractApiError(error, 'Could not complete task.'));
    }
  }

  /**
   * Confirms deletion, removes the task via API, and steps back a page if emptied.
   */
  async function handleDeleteTask(task) {
    if (!window.confirm(`Delete "${task.title}"?`)) {
      return;
    }

    setListError('');
    setSuccessMessage('');

    try {
      await deleteTask(task.id);
      if (editingId === task.id) {
        resetForm();
      }
      setSuccessMessage('Task deleted.');
      const nextPage = tasks.length === 1 && currentPage > 1 ? currentPage - 1 : currentPage;
      await loadTasks(filterStatus, nextPage);
    } catch (error) {
      setListError(extractApiError(error, 'Could not delete task.'));
    }
  }

  /**
   * Triggers parent logout flow while disabling the button to prevent duplicate requests.
   */
  async function handleLogout() {
    setLoggingOut(true);
    try {
      await onLogout();
    } finally {
      setLoggingOut(false);
    }
  }

  return (
    <>
      <div className="toolbar user-bar">
        <span>
          Signed in as <strong>{user?.name ?? 'Loading...'}</strong>
          {user?.email && <span className="muted"> ({user.email})</span>}
        </span>
        <button
          type="button"
          className="secondary small"
          disabled={loggingOut}
          onClick={handleLogout}
        >
          {loggingOut ? 'Signing out...' : 'Log out'}
        </button>
      </div>

      {successMessage && (
        <div className="alert alert-success" role="status">
          {successMessage}
        </div>
      )}

      <section className="card">
        <h2>{editingId ? 'Edit task' : 'New task'}</h2>

        {formError && (
          <div className="alert alert-error" role="alert">
            {formError}
          </div>
        )}

        <form onSubmit={handleSaveTask} noValidate>
          <label htmlFor="title">Title *</label>
          <input
            id="title"
            type="text"
            value={form.title}
            maxLength={255}
            onChange={(event) => setForm((prev) => ({ ...prev, title: event.target.value }))}
            onBlur={() => setTitleTouched(true)}
            placeholder="What needs to be done?"
          />
          {titleTouched && titleError && <div className="field-error">{titleError}</div>}

          <label htmlFor="description">Description</label>
          <textarea
            id="description"
            value={form.description}
            onChange={(event) =>
              setForm((prev) => ({ ...prev, description: event.target.value }))
            }
            placeholder="Optional details..."
          />

          <div className="row">
            <div>
              <label htmlFor="status">Status</label>
              <select
                id="status"
                value={form.status}
                onChange={(event) =>
                  setForm((prev) => ({ ...prev, status: event.target.value }))
                }
              >
                {STATUSES.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label htmlFor="due_date">Due date</label>
              <input
                id="due_date"
                type="date"
                value={form.due_date}
                onChange={(event) =>
                  setForm((prev) => ({ ...prev, due_date: event.target.value }))
                }
              />
            </div>
          </div>

          <div className="form-actions">
            <button type="submit" disabled={saving}>
              {saving ? 'Saving...' : editingId ? 'Update task' : 'Create task'}
            </button>
            {editingId && (
              <button type="button" className="secondary" onClick={resetForm}>
                Cancel edit
              </button>
            )}
          </div>
        </form>
      </section>

      <section className="card">
        <div className="toolbar">
          <h2 style={{ margin: 0 }}>
            My tasks
            {meta && <span className="count"> ({meta.total})</span>}
          </h2>

          <div className="filter-group">
            <label htmlFor="filter">Status</label>
            <select id="filter" value={filterStatus} onChange={handleFilterChange}>
              <option value="">All statuses</option>
              {STATUSES.map((item) => (
                <option key={item.value} value={item.value}>
                  {item.label}
                </option>
              ))}
            </select>
          </div>
        </div>

        {listError && (
          <div className="alert alert-error" role="alert">
            {listError}
          </div>
        )}

        {loadingTasks ? (
          <div className="empty">Loading tasks...</div>
        ) : tasks.length === 0 ? (
          <div className="empty">No tasks match this filter.</div>
        ) : (
          <div className="task-list">
            {tasks.map((task) => (
              <article className="task" key={task.id}>
                <div className="task-content">
                  <div className="task-title">
                    {task.title}
                    <span className={`badge ${task.status}`}>{formatStatus(task.status)}</span>
                  </div>
                  {task.description && <p className="task-description">{task.description}</p>}
                  <div className="task-meta">Due: {task.due_date ?? 'not set'}</div>
                </div>

                <div className="actions">
                  {task.status !== 'completed' && (
                    <button
                      type="button"
                      className="small"
                      onClick={() => handleCompleteTask(task)}
                    >
                      Complete
                    </button>
                  )}
                  <button
                    type="button"
                    className="secondary small"
                    onClick={() => handleStartEdit(task)}
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    className="danger small"
                    onClick={() => handleDeleteTask(task)}
                  >
                    Delete
                  </button>
                </div>
              </article>
            ))}
          </div>
        )}

        {meta && meta.last_page > 1 && (
          <nav className="pagination" aria-label="Task pagination">
            <button
              type="button"
              className="secondary small"
              disabled={meta.current_page <= 1 || loadingTasks}
              onClick={() => loadTasks(filterStatus, meta.current_page - 1)}
            >
              Previous
            </button>
            <span className="page-info">
              Page {meta.current_page} of {meta.last_page}
            </span>
            <button
              type="button"
              className="secondary small"
              disabled={meta.current_page >= meta.last_page || loadingTasks}
              onClick={() => loadTasks(filterStatus, meta.current_page + 1)}
            >
              Next
            </button>
          </nav>
        )}
      </section>
    </>
  );
}

export default TaskDashboard;
