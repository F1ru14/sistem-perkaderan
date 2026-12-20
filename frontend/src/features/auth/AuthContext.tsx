import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { api, ensureCsrf } from '../../lib/api';
import type { User } from '../../lib/types';

interface AuthContextValue {
    user: User | null;
    loading: boolean;
    login: (username: string, password: string) => Promise<User>;
    register: (payload: Record<string, unknown>) => Promise<User>;
    logout: () => Promise<void>;
    refresh: () => Promise<User | null>;
    setUser: (user: User | null) => void;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
    const [user, setUser] = useState<User | null>(null);
    const [loading, setLoading] = useState(true);
    const queryClient = useQueryClient();

    const refresh = useCallback(async (): Promise<User | null> => {
        try {
            const res = await api.get('/me');
            const u = res.data.data as User;
            setUser(u);
            return u;
        } catch {
            setUser(null);
            return null;
        }
    }, []);

    useEffect(() => {
        let aktif = true;
        (async () => {
            try {
                const res = await api.get('/me');
                if (aktif) setUser(res.data.data as User);
            } catch {
                if (aktif) setUser(null);
            } finally {
                if (aktif) setLoading(false);
            }
        })();
        const onUnauthorized = () => {
            setUser(null);
            queryClient.clear();
        };
        window.addEventListener('auth:unauthorized', onUnauthorized);
        return () => {
            aktif = false;
            window.removeEventListener('auth:unauthorized', onUnauthorized);
        };
    }, [queryClient]);

    const login = useCallback(async (username: string, password: string) => {
        await ensureCsrf();
        const res = await api.post('/login', { username, password });
        const u = res.data.data.user as User;
        setUser(u);
        return u;
    }, []);

    const register = useCallback(async (payload: Record<string, unknown>) => {
        await ensureCsrf();
        const res = await api.post('/register', payload);
        const u = res.data.data.user as User;
        setUser(u);
        return u;
    }, []);

    const logout = useCallback(async () => {
        try {
            await api.post('/logout');
        } catch {
            // Sesi mungkin sudah berakhir; tetap bersihkan state lokal.
        }
        setUser(null);
        queryClient.clear();
        try {
            await ensureCsrf();
        } catch {
            // Diabaikan; login berikutnya akan mencoba menyegarkan CSRF lagi.
        }
    }, [queryClient]);

    const value = useMemo(
        () => ({ user, loading, login, register, logout, refresh, setUser }),
        [user, loading, login, register, logout, refresh],
    );

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

// eslint-disable-next-line react-refresh/only-export-components
export function useAuth(): AuthContextValue {
    const ctx = useContext(AuthContext);
    if (!ctx) throw new Error('useAuth harus dipakai di dalam AuthProvider');
    return ctx;
}
