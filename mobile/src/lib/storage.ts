import { MMKV } from 'react-native-mmkv';

export const storage = new MMKV({ id: 'mypos', encryptionKey: 'mypos-mobile-key' });

export const Token = {
  get: (): string | null => storage.getString('token') ?? null,
  set: (t: string) => storage.set('token', t),
  clear: () => storage.delete('token'),
};

export const Tenant = {
  get: () => storage.getString('tenant_id') ?? null,
  set: (id: string) => storage.set('tenant_id', id),
  clear: () => storage.delete('tenant_id'),
};
