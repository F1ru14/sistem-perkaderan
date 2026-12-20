import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../features/auth/AuthContext';
import type { Role } from '../lib/types';
import { Loading } from './Loading';
import type { ReactNode } from 'react';

export function RequireAuth({ children }: { children: ReactNode }) {
    const { user, loading } = useAuth();
    const location = useLocation();
    if (loading) return <Loading teks="Memeriksa sesi…" />;
    if (!user) return <Navigate to="/masuk" replace state={{ from: location.pathname }} />;
    if (user.must_change_password && location.pathname !== '/ganti-kata-sandi') {
        return <Navigate to="/ganti-kata-sandi" replace />;
    }
    if (location.pathname === '/ganti-kata-sandi') {
        return <>{children}</>;
    }
    if (user.role === 'kader') {
        const path = location.pathname;
        if (!user.profil && path !== '/lengkapi-biodata') {
            return <Navigate to="/lengkapi-biodata" replace />;
        }
        if (user.profil && !user.onboarding_selesai && path !== '/onboarding' && path !== '/lengkapi-biodata') {
            return <Navigate to="/onboarding" replace />;
        }
    }
    return <>{children}</>;
}

export function RequireRole({ roles, children }: { roles: Role[]; children: ReactNode }) {
    const { user } = useAuth();
    if (!user) return <Navigate to="/masuk" replace />;
    if (!roles.includes(user.role)) return <Navigate to="/dasbor" replace />;
    return <>{children}</>;
}
