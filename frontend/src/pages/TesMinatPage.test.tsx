import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api } from '../lib/api';
import TesMinatPage from './TesMinatPage';

vi.mock('../lib/api', () => ({
    api: { get: vi.fn(), post: vi.fn() },
    errorMessage: (_e: unknown, fallback?: string) => fallback ?? 'Gagal',
    errorCode: () => undefined,
    fieldErrors: () => ({}),
}));

const refresh = vi.fn(async () => null);

vi.mock('../features/auth/AuthContext', () => ({
    useAuth: () => ({
        user: {
            id: 'kader-1',
            name: 'Kader Uji',
            username: 'kader',
            email: 'kader@test.id',
            role: 'kader',
            status: 'aktif',
            must_change_password: false,
            onboarding_selesai: false,
            tes_minat_selesai: false,
            profil: { nim: '12345', whatsapp: '6281234567890', angkatan: 2024, siap_rujukan: false },
        },
        refresh,
    }),
}));

const SOAL = {
    soal: [
        { id: 's1', urutan: 1, teks: 'Soal pertama?', opsi: [{ id: 'o1', urutan: 1, teks: 'Opsi A' }, { id: 'o2', urutan: 2, teks: 'Opsi B' }] },
        { id: 's2', urutan: 2, teks: 'Soal kedua?', opsi: [{ id: 'o3', urutan: 1, teks: 'Opsi C' }, { id: 'o4', urutan: 2, teks: 'Opsi D' }] },
    ],
};
const MINAT = [{ id: 'm1', nama: 'Minat Uji', rumpun: 'entrepreneur', rumpun_label: 'Entrepreneur', deskripsi: 'Deskripsi.' }];

function renderPage() {
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false, retryDelay: 0 }, mutations: { retry: false } } });
    return render(
        <QueryClientProvider client={qc}>
            <MemoryRouter initialEntries={['/onboarding/tes-minat']}>
                <Routes>
                    <Route path="/onboarding/tes-minat" element={<TesMinatPage />} />
                    <Route path="/onboarding/tes-minat/hasil" element={<p>Halaman hasil Tes Minat</p>} />
                </Routes>
            </MemoryRouter>
        </QueryClientProvider>,
    );
}

describe('TesMinatPage', () => {
    beforeEach(() => {
        vi.mocked(api.get).mockReset();
        vi.mocked(api.post).mockReset();
        refresh.mockClear();
        vi.mocked(api.get).mockImplementation(async (url) => {
            if (url === '/tes-minat') return { data: { data: SOAL } } as never;
            if (url === '/minat') return { data: { data: MINAT } } as never;
            throw new Error(`URL tidak terduga: ${url}`);
        });
        vi.mocked(api.post).mockResolvedValue({ data: { data: { rekomendasi: [] } } } as never);
    });

    it('menampilkan progres, mewajibkan semua soal, dan mengirim jawaban setelah lengkap', async () => {
        renderPage();
        expect(await screen.findByText('Soal 1 dari 2')).toBeInTheDocument();
        expect(screen.getByText('0/2 soal terjawab')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Kirim jawaban' })).toBeDisabled();

        fireEvent.click(screen.getByRole('radio', { name: 'Opsi A' }));
        expect(screen.getByText('1/2 soal terjawab')).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: 'Berikutnya' }));
        expect(screen.getByText('Soal 2 dari 2')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Kirim jawaban' })).toBeDisabled();

        fireEvent.click(screen.getByRole('radio', { name: 'Opsi D' }));
        expect(screen.getByText('2/2 soal terjawab')).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Ringkasan jawaban' })).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: 'Kirim jawaban' }));

        await waitFor(() => expect(api.post).toHaveBeenCalledWith('/tes-minat', {
            jawaban: [
                { soal_id: 's1', opsi_id: 'o1' },
                { soal_id: 's2', opsi_id: 'o4' },
            ],
        }));
        await waitFor(() => expect(refresh).toHaveBeenCalled());
        expect(await screen.findByText('Halaman hasil Tes Minat')).toBeInTheDocument();
    });

    it('menampilkan pesan bila bank soal kosong', async () => {
        vi.mocked(api.get).mockImplementation(async (url) => {
            if (url === '/tes-minat') return { data: { data: { soal: [] } } } as never;
            if (url === '/minat') return { data: { data: MINAT } } as never;
            throw new Error(`URL tidak terduga: ${url}`);
        });
        renderPage();
        expect(await screen.findByText('Tes Minat belum tersedia. Hubungi Admin Perkaderan.')).toBeInTheDocument();
    });

    it('menampilkan pesan bila tidak ada minat aktif', async () => {
        vi.mocked(api.get).mockImplementation(async (url) => {
            if (url === '/tes-minat') return { data: { data: SOAL } } as never;
            if (url === '/minat') return { data: { data: [] } } as never;
            throw new Error(`URL tidak terduga: ${url}`);
        });
        renderPage();
        expect(await screen.findByText('Belum ada minat aktif. Silakan hubungi Admin Perkaderan.')).toBeInTheDocument();
    });
});
