const API_BASE_URL = import.meta.env.VITE_API_BASE_URL;

/**
 * Fetches the backend health status from Laravel.
 */
export async function getHealth() {

    const response = await fetch(`${API_BASE_URL}/health`, {
        headers: {
            Accept: 'application/json',
        },
    });

    if (!response.ok) {
        throw new Error(`API error: ${response.status}`);
    }

    return response.json();
}