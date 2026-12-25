import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api } from '../lib/api';
import HasilTesMinatPage from './HasilTesMinatPage';

vi.mock('../lib/api', () => ({
    api: { get: vi.fn() },
    errorMessage: (_e: unknown, fallback?: string) => fallback ?? 'Gagal',
    errorCode: () => undefined,
}));

let selesaiOnboarding = false;
vi.mock('../features/auth/AuthContext', () => ({
    useAuth: () => ({
        user: {
            id: 'kader-1',
            role: 'kader',
            onboarding_selesai: selesaiOnboarding,
            tes_minat_selesai: true,
        },
    }),
}));

const HASIL = {
    rekomendasi: [
        { minat_id: 'm1', nama: 'Kewirausahaan Sosial', rumpun: 'entrepreneur' },
        { minat_id: 'm2', nama: 'Kebijakan Publik & Analisis Isu', rumpun: 'politisi' },
        { minat_id: 'm3', nama: 'Metodologi Penelitian', rumpun: 'akademisi' },
    ],
    percobaan_ke: 2,
    dibuat_pada: '2026-12-25T01:00:00Z',
};

function renderPage() {
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false, retryDelay: 0 } } });
    return render(
        <QueryClientProvider client={qc}>
            <MemoryRouter initialEntries={['/onboarding/tes-minat/hasil']}>
                <Routes>
                    <Route path="/onboarding/tes-minat/hasil" element={<HasilTesMinatPage />} />
                    <Route path="/onboarding/tes-minat" element={<p>Halaman Tes Minat</p>} />
                    <Route path="/onboarding" element={<p>Halaman Orientasi</p>} />
                </Routes>
            </MemoryRouter>
        </QueryClientProvider>,
    );
}

describe('HasilTesMinatPage', () => {
    beforeEach(() => {
        selesaiOnboarding = false;
        vi.mocked(api.get).mockReset();
        vi.mocked(api.get).mockResolvedValue({ data: { data: HASIL } } as never);
    });

    it('menampilkan 3 rekomendasi tanpa persentase dan tombol lanjut/ulangi', async () => {
        renderPage();
        expect(await screen.findByRole('heading', { name: 'Rekomendasi Minat untukmu' })).toBeInTheDocument();
        expect(screen.getByText('Kewirausahaan Sosial')).toBeInTheDocument();
        expect(screen.getByText('Kebijakan Publik & Analisis Isu')).toBeInTheDocument();
        expect(screen.getByText('Metodologi Penelitian')).toBeInTheDocument();
        expect(screen.getByText('Ini hanya saran. Kamu tetap dapat memilih minat lain.')).toBeInTheDocument();
        expect(document.body.textContent).not.toContain('%');
        expect(document.body.textContent).not.toContain('skor');
        expect(screen.getByRole('link', { name: 'Lanjut pilih minat' })).toHaveAttribute('href', '/onboarding');
        expect(screen.getByRole('button', { name: 'Ulangi tes' })).toBeInTheDocument();

        vi.spyOn(window, 'confirm').mockReturnValue(true);
        fireEvent.click(screen.getByRole('button', { name: 'Ulangi tes' }));
        await waitFor(() => expect(screen.getByText('Halaman Tes Minat')).toBeInTheDocument());
    });

    it('mengunci ulangi tes setelah onboarding dikirim', async () => {
        selesaiOnboarding = true;
        renderPage();
        expect(await screen.findByRole('heading', { name: 'Rekomendasi Minat untukmu' })).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Ulangi tes' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Lanjut pilih minat' })).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Kembali ke beranda' })).toHaveAttribute('href', '/dasbor');
    });
});
