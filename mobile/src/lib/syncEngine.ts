import { storage } from './storage';
import { api } from './api';

/*
 * Offline-first outbox.
 *
 * When the device is offline the POS writes intent rows into the outbox.
 * On reconnect, syncOutbox() drains them in order with idempotency keys, so
 * retries never double-charge or double-decrement.
 */

type OutboxRow = {
  id: string;
  endpoint: string;
  method: 'POST' | 'PATCH' | 'DELETE';
  payload: unknown;
  idempotencyKey: string;
  attempts: number;
  createdAt: number;
};

const KEY = 'outbox.v1';

export const Outbox = {
  enqueue(row: Omit<OutboxRow, 'id' | 'attempts' | 'createdAt'>) {
    const all = Outbox.all();
    all.push({ ...row, id: cryptoId(), attempts: 0, createdAt: Date.now() });
    storage.set(KEY, JSON.stringify(all));
  },
  all(): OutboxRow[] {
    try {
      return JSON.parse(storage.getString(KEY) || '[]');
    } catch {
      return [];
    }
  },
  remove(id: string) {
    storage.set(KEY, JSON.stringify(Outbox.all().filter((r) => r.id !== id)));
  },
  bump(id: string) {
    const next = Outbox.all().map((r) => (r.id === id ? { ...r, attempts: r.attempts + 1 } : r));
    storage.set(KEY, JSON.stringify(next));
  },
};

export async function syncOutbox(): Promise<{ ok: number; fail: number }> {
  let ok = 0, fail = 0;
  for (const row of Outbox.all()) {
    try {
      await api.request({
        method: row.method,
        url: row.endpoint,
        data: row.payload,
        headers: { 'Idempotency-Key': row.idempotencyKey },
      });
      Outbox.remove(row.id);
      ok++;
    } catch (e) {
      Outbox.bump(row.id);
      fail++;
      // Exponential backoff is enforced by the caller (BackgroundTimer/AppState).
      if (Outbox.all().find((r) => r.id === row.id)!.attempts > 6) {
        // After 6 attempts, mark for manual resolution (UI banner).
      }
      break;
    }
  }
  return { ok, fail };
}

function cryptoId() {
  return typeof globalThis.crypto?.randomUUID === 'function'
    ? globalThis.crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}
