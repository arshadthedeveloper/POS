import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import type { ReactNode } from 'react';
import { Navigate, useLocation } from 'react-router-dom';

export type User = {
  id: number;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
  tenant: { id: number; name: string; subdomain: string; currency: string };
};

type AuthState = {
  token: string | null;
  user: User | null;
  set: (token: string, user: User) => void;
  clear: () => void;
  hasPermission: (perm: string) => boolean;
};

export const useAuthStore = create<AuthState>()(
  persist(
    (set, get) => ({
      token: null,
      user: null,
      set: (token, user) => set({ token, user }),
      clear: () => set({ token: null, user: null }),
      hasPermission: (p) => !!get().user?.permissions.includes(p) || !!get().user?.roles.includes('owner') || !!get().user?.roles.includes('super_admin'),
    }),
    { name: 'mypos-auth' },
  ),
);

export function RequireAuth({ children }: { children: ReactNode }) {
  const token = useAuthStore((s) => s.token);
  const location = useLocation();
  if (!token) {
    return <Navigate to="/login" replace state={{ from: location }} />;
  }
  return <>{children}</>;
}

export function Can({ permission, children }: { permission: string; children: ReactNode }) {
  const has = useAuthStore((s) => s.hasPermission(permission));
  return has ? <>{children}</> : null;
}
