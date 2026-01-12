import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost/Cargo/backend/public',
  headers: {
    'Content-Type': 'application/json',
  },
});

// Request interceptor to add auth token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('access_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor to handle errors
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    // Previously, any 401 response would force a logout.
    // This caused immediate logout in some environments where
    // auth headers were not forwarded correctly.
    // Now we just pass the error through so the UI can handle it.
    if (error.response?.status === 401) {
      console.warn('API 401 Unauthorized response:', error.response?.data || error.message);
    }
    return Promise.reject(error);
  }
);

export default api;
