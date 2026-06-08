import axios, { AxiosInstance, AxiosError } from 'axios';
import { useAuthStore } from './auth';

export const api: AxiosInstance = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '/api/v1',
  withCredentials: true,
  headers: { Accept: 'application/json' },
  timeout: 30_000,
});

api.interceptors.request.use((config) => {
  const token = useAuthStore.getState().token;
  if (token) config.headers.Authorization = `Bearer ${token}`;

  if (['post', 'put', 'patch'].includes((config.method ?? '').toLowerCase()) && !config.headers['Idempotency-Key']) {
    config.headers['Idempotency-Key'] = crypto.randomUUID();
  }

  return config;
});

api.interceptors.response.use(
  (r) => r,
  (error: AxiosError<{ title?: string; errors?: Record<string, string[]> }>) => {
    if (error.response?.status === 401) {
      useAuthStore.getState().clear();
      if (location.pathname !== '/login') location.href = '/login';
    }
    return Promise.reject(error);
  },
);

export type Paginated<T> = {
  data: T[];
  meta: { current_page: number; per_page: number; total: number; last_page: number };
};

export type Problem = {
  type?: string;
  title: string;
  status: number;
  code?: string;
  errors?: Record<string, string[]>;
};
