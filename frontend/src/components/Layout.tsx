import { useQuery } from '@tanstack/react-query';
import {
    Bell,
    BookOpen,
    CalendarDays,
    ClipboardList,
    Download,
    Home,
    Inbox,
    LogOut,
    MoreHorizontal,
    User as UserIcon,
    Users,
} from 'lucide-react';
import { useState, useLayoutEffect, useRef, type ReactNode } from 'react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../features/auth/AuthContext';
import { api } from '../lib/api';
import { PERAN_LABEL } from '../lib/labels';
import { gsap, prefersReducedMotion } from '../lib/motion';

interface NavItem {
    label: string;
    to: string;
    icon: ReactNode;
}

function navForRole(role: string): NavItem[] {
    const home = <Home size={22} aria-hidden="true" />;
    const clipboard = <ClipboardList size={22} aria-hidden="true" />;
    const bell = <Bell size={22} aria-hidden="true" />;
    const user = <UserIcon size={22} aria-hidden="true" />;
    const inbox = <Inbox size={22} aria-hidden="true" />;
    const users = <Users size={22} aria-hidden="true" />;
    const book = <BookOpen size={22} aria-hidden="true" />;
    const calendar = <CalendarDays size={22} aria-hidden="true" />;
    const download = <Download size={22} aria-hidden="true" />;

    if (role === 'kader') {
        return [
            { label: 'Beranda', to: '/dasbor', icon: home },
            { label: 'Pendampingan', to: '/pendampingan', icon: clipboard },
            { label: 'Orientasi', to: '/onboarding', icon: book },
            { label: 'Notifikasi', to: '/notifikasi', icon: bell },
            { label: 'Profil', to: '/profil', icon: user },
        ];
    }
    if (role === 'fasilitator') {
        return [
            { label: 'Beranda', to: '/dasbor', icon: home },
            { label: 'Binaan', to: '/pendampingan', icon: clipboard },
            { label: 'Notifikasi', to: '/notifikasi', icon: bell },
            { label: 'Profil', to: '/profil', icon: user },
        ];
    }
    if (role === 'mentor') {
        return [
            { label: 'Beranda', to: '/dasbor', icon: home },
            { label: 'Rujukan', to: '/rujukan', icon: clipboard },
            { label: 'Notifikasi', to: '/notifikasi', icon: bell },
            { label: 'Profil', to: '/profil', icon: user },
        ];
    }
    return [
        { label: 'Dasbor', to: '/admin/dasbor', icon: home },
        { label: 'Ringkasan Bulanan', to: '/admin/ringkasan-bulanan', icon: calendar },
        { label: 'Antrean', to: '/admin/antrean', icon: inbox },
        { label: 'Pengguna & Dorman', to: '/admin/pengguna', icon: users },
        { label: 'Katalog Minat', to: '/admin/minat', icon: book },
        { label: 'Fasilitator, Mentor & Semester', to: '/admin/fasilitator-mentor-semester', icon: user },
        { label: 'Ekspor Laporan', to: '/admin/ekspor', icon: download },
        { label: 'Notifikasi', to: '/notifikasi', icon: bell },
        { label: 'Profil', to: '/profil', icon: user },
    ];
}

function bottomForRole(role: string): NavItem[] {
    if (role === 'admin') {
        const items = navForRole(role);
        return [items[0], items[2], items[7]];
    }
    const items = navForRole(role);
    return [items[0], items[1], items[items.length - 2], items[items.length - 1]];
}

export function Layout() {
    const { user, logout } = useAuth();
    const navigate = useNavigate();
    const location = useLocation();
    const mainRef = useRef<HTMLElement>(null);
    const [drawer, setDrawer] = useState(false);
    const { data: unread } = useQuery({
        queryKey: ['notifikasi', 'ringkasan'],
        queryFn: async () => (await api.get('/notifikasi/ringkasan')).data.data.belum_dibaca as number,
        refetchInterval: 60000,
        enabled: !!user && !(user.role === 'kader' && !user.onboarding_selesai),
    });

    // Brief content entrance on route change; guides the eye without a heavy page transition.
    useLayoutEffect(() => {
        const main = mainRef.current;
        if (!main || prefersReducedMotion()) return;
        const tween = gsap.fromTo(
            main,
            { autoAlpha: 0, y: 10 },
            { autoAlpha: 1, y: 0, duration: 0.35, ease: 'power2.out', clearProps: 'opacity,visibility,transform' },
        );
        return () => {
            tween.kill();
        };
    }, [location.pathname]);

    if (!user) return null;

    const nav = navForRole(user.role);
    const bottom = bottomForRole(user.role);

    const keluar = async () => {
        await logout();
        navigate('/masuk', { replace: true });
    };

    return (
        <div className="min-h-screen md:flex">
            <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:rounded-lg">
                Lewati ke konten utama
            </a>
            <aside className="hidden md:flex md:flex-col md:fixed md:inset-y-0 md:left-0 md:w-20 lg:w-[248px] bg-[var(--color-primary)] text-white z-20">
                <div className="p-4 flex flex-col items-center lg:items-start gap-1">
                    <NavLink to="/dasbor" className="text-white no-underline font-bold leading-tight text-center lg:text-left" aria-label="Platform Digital Perkaderan IMM UINSA Surabaya">
                        <span className="lg:hidden text-lg" aria-hidden="true">
                            IMM
                        </span>
                        <img src="/images/logo-imm-uinsa.png" alt="" width={250} height={125} className="hidden lg:block w-28 h-auto" />
                    </NavLink>
                    <span className="hidden lg:block text-xs text-white/75">{PERAN_LABEL[user.role]}</span>
                </div>
                <nav className="flex-1 px-2 lg:px-3 space-y-1 overflow-y-auto" aria-label="Navigasi utama">
                    {nav.map((item) => (
                        <NavLink
                            key={item.to}
                            to={item.to}
                            end={item.to === '/dasbor' || item.to === '/admin/dasbor'}
                            title={item.label}
                            className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}
                        >
                            <span className="w-6 h-6 shrink-0 flex items-center justify-center">{item.icon}</span>
                            <span className="hidden lg:inline">{item.label}</span>
                            {item.to === '/notifikasi' && (unread ?? 0) > 0 && (
                                <span className="hidden lg:inline ml-auto text-xs bg-white text-[var(--color-primary)] rounded-full px-1.5 py-0.5 font-bold">
                                    {unread}
                                </span>
                            )}
                        </NavLink>
                    ))}
                </nav>
                <div className="p-3 border-t border-white/20">
                    <button type="button" className="nav-link justify-center lg:justify-start" onClick={keluar}>
                        <LogOut size={22} aria-hidden="true" />
                        <span className="hidden lg:inline">Logout</span>
                    </button>
                </div>
            </aside>

            <div className="flex-1 md:ml-20 lg:ml-[248px] min-w-0">
                <header className="md:hidden sticky top-0 z-20 bg-[var(--color-primary)] text-white flex items-center justify-between px-4 h-14">
                    <NavLink to="/dasbor" className="text-white no-underline inline-flex items-center" aria-label="Platform Digital Perkaderan IMM UINSA Surabaya">
                        <img src="/images/logo-imm-uinsa.png" alt="" width={250} height={125} className="h-8 w-auto" />
                    </NavLink>
                    <div className="flex items-center gap-1">
                        <NavLink to="/notifikasi" className="relative inline-flex items-center justify-center w-11 h-11 rounded-full text-white" aria-label={`Notifikasi, ${unread ?? 0} belum dibaca`}>
                            <Bell size={22} aria-hidden="true" />
                            {(unread ?? 0) > 0 && (
                                <span className="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-[#FEE4E2] text-[#7a1a12] text-xs font-bold flex items-center justify-center">
                                    {unread}
                                </span>
                            )}
                        </NavLink>
                        <NavLink to="/profil" className="w-11 h-11 rounded-full flex items-center justify-center text-white font-bold" aria-label={`Profil ${user.name}`}>
                            {user.name.slice(0, 1).toUpperCase()}
                        </NavLink>
                    </div>
                </header>
                <div className="hidden md:flex h-16 items-center justify-between px-6 lg:px-8 bg-white border-b border-[var(--color-border)] sticky top-0 z-10">
                    <h1 className="text-lg font-semibold text-[var(--color-text)]">Platform Digital Perkaderan IMM UINSA Surabaya</h1>
                    <div className="flex items-center gap-2">
                        <NavLink to="/notifikasi" className="relative inline-flex items-center justify-center w-11 h-11 rounded-full text-[var(--color-primary)]" aria-label={`Notifikasi, ${unread ?? 0} belum dibaca`}>
                            <Bell size={22} aria-hidden="true" />
                            {(unread ?? 0) > 0 && (
                                <span className="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-[var(--color-danger-soft)] text-[var(--color-danger)] text-xs font-bold flex items-center justify-center">
                                    {unread}
                                </span>
                            )}
                        </NavLink>
                        <NavLink to="/profil" className="flex items-center gap-2 no-underline text-[var(--color-text)] px-2 py-1 rounded-lg hover:bg-[var(--color-surface-muted)]">
                            <span className="w-8 h-8 rounded-full bg-[var(--color-primary-soft)] text-[var(--color-primary)] flex items-center justify-center font-bold text-sm" aria-hidden="true">
                                {user.name.slice(0, 1).toUpperCase()}
                            </span>
                            <span className="text-sm font-medium">{user.name}</span>
                        </NavLink>
                    </div>
                </div>
                <main ref={mainRef} id="konten" className="mx-auto max-w-[1180px] px-4 md:px-6 lg:px-8 py-6 pb-28 md:pb-8">
                    <Outlet />
                </main>
            </div>

            <div className="fixed bottom-0 left-0 right-0 z-30 bg-white border-t border-[var(--color-border)] md:hidden pb-[env(safe-area-inset-bottom)]">
                <div className="grid grid-cols-4">
                    {bottom.map((item) => (
                        <NavLink
                            key={item.to}
                            to={item.to}
                            end={item.to === '/dasbor' || item.to === '/admin/dasbor'}
                            className={({ isActive }) =>
                                `flex flex-col items-center justify-center gap-0.5 min-h-14 text-[11px] font-semibold no-underline ${isActive ? 'text-[var(--color-primary)]' : 'text-[var(--color-text-muted)]'}`
                            }
                        >
                            {item.icon}
                            <span>{item.label}</span>
                        </NavLink>
                    ))}
                    {user.role === 'admin' && (
                        <button
                            type="button"
                            className="flex flex-col items-center justify-center gap-0.5 min-h-14 text-[11px] font-semibold text-[var(--color-text-muted)]"
                            onClick={() => setDrawer(true)}
                        >
                            <MoreHorizontal size={22} aria-hidden="true" />
                            <span>Lainnya</span>
                        </button>
                    )}
                </div>
                {drawer && (
                    <div className="fixed inset-0 z-40 bg-black/40" onClick={() => setDrawer(false)}>
                        <div className="absolute bottom-0 left-0 right-0 bg-white rounded-t-2xl p-4 pb-8 max-h-[80vh] overflow-y-auto" role="dialog" aria-modal="true" aria-label="Menu lainnya" onClick={(e) => e.stopPropagation()}>
                            <div className="flex items-center justify-between mb-3">
                                <h2 className="section-title">Menu lainnya</h2>
                                <button type="button" className="btn btn-ghost btn-sm" onClick={() => setDrawer(false)}>
                                    Tutup
                                </button>
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                {nav.slice(1).map((item) => (
                                    <NavLink key={item.to} to={item.to} className="btn btn-secondary justify-start" onClick={() => setDrawer(false)}>
                                        {item.label}
                                    </NavLink>
                                ))}
                            </div>
                            <button type="button" className="btn btn-danger w-full mt-3" onClick={keluar}>
                                Logout
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
