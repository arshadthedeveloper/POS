import { create } from 'zustand';
import { Token } from '@/lib/storage';

type AuthState = {
  token: string | null;
  user: { id: number; name: string; email: string; roles: string[] } | null;
  set: (token: string, user: AuthState['user']) => void;
  signOut: () => void;
};

export const useAuth = create<AuthState>((set) => ({
  token: Token.get(),
  user: null,
  set: (token, user) => {
    Token.set(token);
    set({ token, user });
  },
  signOut: () => {
    Token.clear();
    set({ token: null, user: null });
  },
}));
