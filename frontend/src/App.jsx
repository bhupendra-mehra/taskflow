import { useEffect, useState } from 'react';
import { getHealth } from './api/client';

function App() {
  // useState creates reactive memory for this component.
  // When you call setHealth(...), React automatically re-renders the UI with the new data.
  const [health, setHealth] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // useEffect runs side effects (like API calls) AFTER the component appears on screen.
  // The empty array [] at the end means: "Run this only ONCE when the component first loads."
  useEffect(() => {
    let isMounted = true; // Safety flag so we don't update state if the user leaves the page mid-request

    getHealth()
      .then((data) => {
        if (isMounted) {
          setHealth(data);
          setError(null);
        }
      })
      .catch((err) => {
        if (isMounted) {
          setError(err.message);
        }
      })
      .finally(() => {
        if (isMounted) {
          setLoading(false);
        }
      });

    // Cleanup function: runs if the component is removed from the screen
    return () => {
      isMounted = false;
    };
  }, []);

  // JSX: HTML-like syntax inside JavaScript. Curly braces { } let you run JS expressions inside it.
  return (
    <main style={{ maxWidth: 640, margin: '3rem auto', fontFamily: 'system-ui, sans-serif' }}>
      <h1>TaskFlow</h1>
      <p>Stage 0: Walking Skeleton (Laravel API + React SPA)</p>

      <section style={{ padding: '1rem', border: '1px solid #ddd', borderRadius: 8 }}>
        <h2>Backend Status</h2>
        {/* Conditional Rendering: only show each block if its condition is true */}
        {loading && <p>Checking API...</p>}
        {error && <p style={{ color: 'crimson' }}>Error: {error}</p>}
        {console.log(health)}
        {health && (
          <pre style={{ background: '#f7f7f7', padding: '1rem', borderRadius: 6 }}>
            {JSON.stringify(health, null, 2)}
          </pre>
        )}
      </section>
    </main>
  );
}

export default App;