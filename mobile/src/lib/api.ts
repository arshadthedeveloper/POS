import axios from 'axios';
import { Token, Tenant } from './storage';

export const api = axios.create({
  baseURL: 'https://api.mypos.com/v1',
  timeout: 30_000,
});

api.interceptors.request.use((config) => {
  const t = Token.get();
  if (t) config.headers.Authorization = `Bearer ${t}`;

  const tenantId = Tenant.get();
  if (tenantId) config.headers['X-Tenant-Id'] = tenantId;

  if (['post', 'put', 'patch'].includes(String(config.method).toLowerCase()) && !config.headers['Idempotency-Key']) {
    config.headers['Idempotency-Key'] =
      typeof globalThis.crypto?.randomUUID === 'function'
        ? globalThis.crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
  }

  return config;
});
