import axios, { AxiosError, type InternalAxiosRequestConfig } from 'axios';

const API_BASE = import.meta.env.VITE_API_BASE_URL || '/api';
const CSRF_PATH = import.meta.env.VITE_CSRF_COOKIE_PATH || '/sanctum/csrf-cookie';

export const api = axios.create({
    baseURL: API_BASE,
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json' },
});

export async function ensureCsrf(): Promise<void> {
    await axios.get(CSRF_PATH, { withCredentials: true, headers: { Accept: 'application/json' } });
}

api.interceptors.response.use(
    (response) => response,
    async (error: AxiosError) => {
        const config = error.config as (InternalAxiosRequestConfig & { _retry?: boolean }) | undefined;
        const status = error.response?.status;
        const data = error.response?.data as { code?: string } | undefined;

        if (status === 419 && config && !config._retry) {
            config._retry = true;
            await ensureCsrf();
            return api(config);
        }
        if (status === 401 && !window.location.pathname.startsWith('/masuk') && !window.location.pathname.startsWith('/daftar')) {
            window.dispatchEvent(new CustomEvent('auth:unauthorized'));
        }
        if (status === 403 && data?.code === 'PASSWORD_CHANGE_REQUIRED' && window.location.pathname !== '/ganti-kata-sandi') {
            window.location.assign('/ganti-kata-sandi');
        }
        return Promise.reject(error);
    },
);

export function errorMessage(error: unknown, fallback = 'Terjadi kesalahan. Coba lagi.'): string {
    if (axios.isAxiosError(error)) {
        const data = error.response?.data as { message?: string } | undefined;
        if (data?.message) return data.message;
        if (error.code === 'ERR_NETWORK') return 'Tidak dapat terhubung ke server. Periksa koneksi Anda.';
    }
    if (error instanceof Error && error.message) return error.message;
    return fallback;
}

export function errorCode(error: unknown): string | undefined {
    if (axios.isAxiosError(error)) {
        return (error.response?.data as { code?: string } | undefined)?.code;
    }
    return undefined;
}

export function errorMeta(error: unknown): Record<string, unknown> | undefined {
    if (axios.isAxiosError(error)) {
        return (error.response?.data as { meta?: Record<string, unknown> } | undefined)?.meta;
    }
    return undefined;
}

export function fieldErrors(error: unknown): Record<string, string> {
    if (!axios.isAxiosError(error)) return {};
    const errors = (error.response?.data as { errors?: Record<string, string[]> } | undefined)?.errors;
    if (!errors) return {};
    const hasil: Record<string, string> = {};
    for (const [key, messages] of Object.entries(errors)) {
        hasil[key] = Array.isArray(messages) ? messages[0] : String(messages);
    }
    return hasil;
}
