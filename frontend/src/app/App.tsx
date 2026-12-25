import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { lazy, Suspense, useLayoutEffect, useRef } from 'react';
import { BrowserRouter, Navigate, Route, Routes, useLocation } from 'react-router-dom';
import { Layout } from '../components/Layout';
import { Loading } from '../components/Loading';
import { RequireAuth, RequireRole } from '../components/RouteGuards';
import { AuthProvider, useAuth } from '../features/auth/AuthContext';
import { refreshScrollTriggers, scrollToTop } from '../lib/motion';
import { ruteKader } from '../lib/rute';
import LandingPage from '../pages/LandingPage';
import LoginPage from '../pages/LoginPage';
import RegisterPage from '../pages/RegisterPage';

const ChangePasswordPage = lazy(() => import('../pages/ChangePasswordPage'));
const LengkapiBiodataPage = lazy(() => import('../pages/LengkapiBiodataPage'));
const DashboardPage = lazy(() => import('../pages/DashboardPage'));
const TesMinatPage = lazy(() => import('../pages/TesMinatPage'));
const HasilTesMinatPage = lazy(() => import('../pages/HasilTesMinatPage'));
const OnboardingPage = lazy(() => import('../pages/OnboardingPage'));
const PendampinganListPage = lazy(() => import('../pages/PendampinganListPage'));
const PendampinganDetailPage = lazy(() => import('../pages/PendampinganDetailPage'));
const AsesmenPage = lazy(() => import('../pages/AsesmenPage'));
const RujukanListPage = lazy(() => import('../pages/RujukanListPage'));
const RujukanDetailPage = lazy(() => import('../pages/RujukanDetailPage'));
const NotifikasiPage = lazy(() => import('../pages/NotifikasiPage'));
const ProfilPage = lazy(() => import('../pages/ProfilPage'));
const AdminDashboardPage = lazy(() => import('../pages/AdminDashboardPage'));
const AdminAntreanPage = lazy(() => import('../pages/AdminAntreanPage'));
const AdminPenggunaPage = lazy(() => import('../pages/AdminPenggunaPage'));
const AdminMinatPage = lazy(() => import('../pages/AdminMinatPage'));
const AdminFasilitatorMentorSemesterPage = lazy(() => import('../pages/AdminFasilitatorMentorSemesterPage'));
const AdminEksporPage = lazy(() => import('../pages/AdminEksporPage'));

function HomeRoute() {
    const { user, loading } = useAuth();
    if (loading) return <Loading teks="Memeriksa sesi…" />;
    if (user?.must_change_password) return <Navigate to="/ganti-kata-sandi" replace />;
    const tujuanKader = ruteKader(user);
    if (tujuanKader) return <Navigate to={tujuanKader} replace />;
    if (user) return <Navigate to="/dasbor" replace />;
    return <LandingPage />;
}

function RouteScrollReset() {
    const { pathname } = useLocation();
    const prevPath = useRef(pathname);

    useLayoutEffect(() => {
        if (prevPath.current === pathname) return;
        prevPath.current = pathname;
        scrollToTop();
        refreshScrollTriggers();
    }, [pathname]);

    return null;
}

function AppRoutes() {
    return (
        <Suspense fallback={<Loading />}>
            <Routes>
                <Route path="/" element={<HomeRoute />} />
                <Route path="/masuk" element={<LoginPage />} />
                <Route path="/daftar" element={<RegisterPage />} />
                <Route path="/ganti-kata-sandi" element={<RequireAuth><ChangePasswordPage /></RequireAuth>} />
                <Route element={<RequireAuth><Layout /></RequireAuth>}>
                    <Route path="/dasbor" element={<DashboardPage />} />
                    <Route path="/lengkapi-biodata" element={<RequireRole roles={['kader']}><LengkapiBiodataPage /></RequireRole>} />
                    <Route path="/onboarding/tes-minat" element={<RequireRole roles={['kader']}><TesMinatPage /></RequireRole>} />
                    <Route path="/onboarding/tes-minat/hasil" element={<RequireRole roles={['kader']}><HasilTesMinatPage /></RequireRole>} />
                    <Route path="/onboarding" element={<RequireRole roles={['kader']}><OnboardingPage /></RequireRole>} />
                    <Route path="/onboarding/minat" element={<Navigate to="/onboarding" replace />} />
                    <Route path="/pendampingan" element={<RequireRole roles={['kader', 'fasilitator', 'admin']}><PendampinganListPage /></RequireRole>} />
                    <Route path="/pendampingan/:id" element={<RequireRole roles={['kader', 'fasilitator', 'admin']}><PendampinganDetailPage /></RequireRole>} />
                    <Route path="/pendampingan/:id/asesmen/:siklusId/:jenis" element={<RequireRole roles={['kader', 'fasilitator', 'admin']}><AsesmenPage /></RequireRole>} />
                    <Route path="/rujukan" element={<RequireRole roles={['mentor']}><RujukanListPage /></RequireRole>} />
                    <Route path="/rujukan/:id" element={<RequireRole roles={['kader', 'fasilitator', 'mentor', 'admin']}><RujukanDetailPage /></RequireRole>} />
                    <Route path="/notifikasi" element={<NotifikasiPage />} />
                    <Route path="/profil" element={<ProfilPage />} />
                    <Route path="/admin/dasbor" element={<RequireRole roles={['admin']}><AdminDashboardPage /></RequireRole>} />
                    <Route path="/admin/ringkasan-bulanan" element={<RequireRole roles={['admin']}><AdminDashboardPage ringkasanMode /></RequireRole>} />
                    <Route path="/admin/antrean" element={<RequireRole roles={['admin']}><AdminAntreanPage /></RequireRole>} />
                    <Route path="/admin/pengguna" element={<RequireRole roles={['admin']}><AdminPenggunaPage /></RequireRole>} />
                    <Route path="/admin/minat" element={<RequireRole roles={['admin']}><AdminMinatPage /></RequireRole>} />
                    <Route path="/admin/fasilitator-mentor-semester" element={<RequireRole roles={['admin']}><AdminFasilitatorMentorSemesterPage /></RequireRole>} />
                    <Route path="/admin/ekspor" element={<RequireRole roles={['admin']}><AdminEksporPage /></RequireRole>} />
                </Route>
                <Route path="*" element={<Navigate to="/" replace />} />
            </Routes>
        </Suspense>
    );
}

const queryClient = new QueryClient({
    defaultOptions: {
        queries: {
            staleTime: 30000,
            retry: 1,
            refetchOnWindowFocus: false,
        },
    },
});

export default function App() {
    return (
        <QueryClientProvider client={queryClient}>
            <AuthProvider>
                <BrowserRouter>
                    <RouteScrollReset />
                    <AppRoutes />
                </BrowserRouter>
            </AuthProvider>
        </QueryClientProvider>
    );
}
