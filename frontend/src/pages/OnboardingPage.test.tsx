import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api } from '../lib/api';
import OnboardingPage from './OnboardingPage';

vi.mock('../lib/api', () => ({
    api: { get: vi.fn(), post: vi.fn() },
    errorMessage: () => 'Gagal',
    errorCode: () => undefined,
    fieldErrors: () => ({}),
}));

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
            tes_minat_selesai: true,
            profil: { nim: '12345', whatsapp: '6281234567890', angkatan: 2024, siap_rujukan: false },
        },
        refresh: vi.fn(),
    }),
}));

const MINAT = [
    { id: 'm-ent', nama: 'Bisnis Digital & Pemasaran', rumpun: 'entrepreneur', rumpun_label: 'Entrepreneur', deskripsi: 'Minat entrepreneur.' },
    { id: 'm-pol', nama: 'Advokasi & Hak Mahasiswa', rumpun: 'politisi', rumpun_label: 'Politisi', deskripsi: 'Minat politisi.' },
    { id: 'm-aka', nama: 'Penulisan Ilmiah & Publikasi', rumpun: 'akademisi', rumpun_label: 'Akademisi', deskripsi: 'Minat akademisi.' },
];

const FASILITATOR = [
    { id: 'f-all', nama: 'Fas Semua', beban_aktif: 0, kapasitas: 5, rumpun: ['entrepreneur', 'politisi', 'akademisi', 'pengabdi_persyarikatan'] },
    { id: 'f-ent', nama: 'Fas Entrepreneur', beban_aktif: 0, kapasitas: 5, rumpun: ['entrepreneur'] },
    { id: 'f-pol', nama: 'Fas Politisi', beban_aktif: 0, kapasitas: 5, rumpun: ['politisi'] },
    { id: 'f-aka', nama: 'Fas Akademisi', beban_aktif: 0, kapasitas: 5, rumpun: ['akademisi'] },
];

function renderPage() {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false, retryDelay: 0 } } });
    return render(
        <QueryClientProvider client={queryClient}>
            <MemoryRouter>
                <OnboardingPage />
            </MemoryRouter>
        </QueryClientProvider>,
    );
}

describe('OnboardingPage pemilih Fasilitator', () => {
    beforeEach(() => {
        vi.mocked(api.get).mockReset();
        vi.mocked(api.get).mockImplementation(async (url) => {
            if (url === '/minat') return { data: { data: MINAT } } as never;
            if (url === '/kader/fasilitator-tersedia') return { data: { data: FASILITATOR } } as never;
            if (url === '/tes-minat/hasil') {
                return {
                    data: {
                        data: {
                            rekomendasi: [{ minat_id: 'm-ent', nama: 'Bisnis Digital & Pemasaran', rumpun: 'entrepreneur' }],
                            percobaan_ke: 1,
                            dibuat_pada: '2026-12-25T01:00:00Z',
                        },
                    },
                } as never;
            }
            throw new Error(`URL tidak terduga: ${url}`);
        });
    });

    it('menampilkan lencana rekomendasi dan memilih tepat satu minat serta menyaring Fasilitator', async () => {
        renderPage();
        const select = await screen.findByLabelText('Fasilitator') as HTMLSelectElement;
        await screen.findByRole('option', { name: /Fas Semua/ });
        expect(screen.getAllByRole('option')).toHaveLength(5);
        expect(screen.getByText('Direkomendasikan')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('radio', { name: /Bisnis Digital & Pemasaran/ }));
        await screen.findByText('Konteks minat');
        await waitFor(() => expect(screen.queryByRole('option', { name: /Fas Politisi/ })).not.toBeInTheDocument());
        expect(screen.getByRole('option', { name: /Fas Semua/ })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: /Fas Entrepreneur/ })).toBeInTheDocument();
        expect(screen.queryByRole('option', { name: /Fas Akademisi/ })).not.toBeInTheDocument();

        fireEvent.change(select, { target: { value: 'f-ent' } });
        expect(select.value).toBe('f-ent');

        fireEvent.click(screen.getByRole('radio', { name: /Advokasi & Hak Mahasiswa/ }));
        await waitFor(() => expect(select.value).toBe(''));
        expect(screen.getByRole('radio', { name: /Bisnis Digital & Pemasaran/ })).not.toBeChecked();
        expect(screen.getByRole('radio', { name: /Advokasi & Hak Mahasiswa/ })).toBeChecked();
        expect(screen.queryByRole('option', { name: /Fas Entrepreneur/ })).not.toBeInTheDocument();
        expect(screen.getByRole('option', { name: /Fas Semua/ })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: /Fas Politisi/ })).toBeInTheDocument();
    });
});
