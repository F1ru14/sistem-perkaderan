import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api } from '../lib/api';
import LandingPage from './LandingPage';

vi.mock('../lib/api', () => ({
    api: { get: vi.fn() },
}));

const berita = [
    {
        judul: 'Berita Pertama IMM',
        tautan: 'https://www.immuinsasby.com/2026/12/berita-pertama.html',
        tanggal_publikasi: '2026-12-06T20:55:07+07:00',
        ringkasan: 'Ringkasan berita pertama.',
        gambar: 'https://blogger.googleusercontent.com/img/contoh/w640-h360-c/gambar.jpg',
    },
    {
        judul: 'Berita Kedua IMM',
        tautan: 'https://www.immuinsasby.com/2026/11/berita-kedua.html',
        tanggal_publikasi: '2026-11-21T20:49:26+07:00',
        ringkasan: 'Ringkasan berita kedua.',
        gambar: null,
    },
    {
        judul: 'Berita Ketiga IMM',
        tautan: 'https://www.immuinsasby.com/2026/11/berita-ketiga.html',
        tanggal_publikasi: '2026-11-14T21:41:52+07:00',
        ringkasan: 'Ringkasan berita ketiga.',
        gambar: null,
    },
    {
        judul: 'Berita Keempat IMM',
        tautan: 'https://www.immuinsasby.com/2026/11/berita-keempat.html',
        tanggal_publikasi: '2026-11-10T10:00:00+07:00',
        ringkasan: 'Ringkasan berita keempat.',
        gambar: null,
    },
];

function renderLanding() {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false, retryDelay: 0 } } });
    return render(
        <QueryClientProvider client={queryClient}>
            <MemoryRouter>
                <LandingPage />
            </MemoryRouter>
        </QueryClientProvider>,
    );
}

describe('halaman informasi publik', () => {
    beforeEach(() => {
        vi.mocked(api.get).mockReset();
    });

    it('menampilkan identitas program, 4 rumpun, 20 minat, dan tombol Login/Daftar', async () => {
        vi.mocked(api.get).mockResolvedValue({ data: { data: berita, meta: { sumber: 'https://www.immuinsasby.com/', tersedia: true } } });
        renderLanding();
        expect(screen.getAllByRole('heading', { name: /Platform Digital Perkaderan IMM UINSA Surabaya/i }).length).toBeGreaterThan(0);
        expect(screen.getAllByText('IMM UINSA Surabaya').length).toBeGreaterThan(0);
        expect(screen.getByText(/Perjalanan berjenjang yang tercatat dan terukur: dari melengkapi biodata, mengerjakan Tes Minat, memilih tepat 1 minat/)).toBeInTheDocument();
        expect(screen.queryByText(/Platform digital perkaderan IMM UINSA Surabaya: perjalanan/)).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Pelajari Alur' })).toHaveAttribute('href', '#alur');
        expect(screen.queryByText('Sudah punya akun? Gunakan tombol Login.')).not.toBeInTheDocument();
        expect(screen.getByText('4 Rumpun, 20 Minat Pengembangan')).toBeInTheDocument();
        expect(screen.getByText('Cakupan program')).toBeInTheDocument();
        expect(screen.getByText('Rumpun minat')).toBeInTheDocument();
        expect(screen.getByText('Tahap alur pendampingan')).toBeInTheDocument();
        expect(screen.getAllByTestId('minat-item')).toHaveLength(20);
        expect(screen.getAllByText('Entrepreneur').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Pengabdi Persyarikatan').length).toBeGreaterThan(0);

        const login = screen.getAllByRole('link', { name: /Login/i });
        expect(login.length).toBeGreaterThan(0);
        expect(login.every((el) => el.getAttribute('href') === '/masuk')).toBe(true);

        const daftar = screen.getAllByRole('link', { name: /Daftar sebagai Kader/i });
        expect(daftar.length).toBeGreaterThan(0);
        expect(daftar.every((el) => el.getAttribute('href') === '/daftar')).toBe(true);
        await screen.findByText(/Berita Pertama IMM/);
    });

    it('menampilkan alur pendampingan, 4 berita dalam 4 kolom, dan FAQ', async () => {
        vi.mocked(api.get).mockResolvedValue({ data: { data: berita, meta: { sumber: 'https://www.immuinsasby.com/', tersedia: true } } });
        const { container } = renderLanding();
        expect(screen.getByText('Delapan langkah dari pendaftaran hingga tinjauan akhir')).toBeInTheDocument();
        expect(container.querySelectorAll('#alur ol > li')).toHaveLength(8);
        expect(await screen.findByText(/Berita Pertama IMM/)).toBeInTheDocument();
        expect(screen.getByText(/Berita Kedua IMM/)).toBeInTheDocument();
        expect(screen.getByText(/Berita Ketiga IMM/)).toBeInTheDocument();
        expect(screen.getByText(/Berita Keempat IMM/)).toBeInTheDocument();
        expect(screen.queryByText('Peran pengguna di platform')).not.toBeInTheDocument();
        expect(screen.queryByText('Peran pengguna')).not.toBeInTheDocument();
        expect(screen.getByText('Pertanyaan yang sering diajukan')).toBeInTheDocument();
        expect(container.querySelector('[data-alur-progress]')).not.toBeNull();
        expect(api.get).toHaveBeenCalledWith('/berita', { params: { limit: 4 } });

        expect(container.querySelector('header')).toHaveClass('sticky', 'top-0', 'z-40');
        expect(container.firstElementChild).toHaveClass('bg-motif-light');
        expect(container.querySelector('.snap-section-hero')).toHaveClass('bg-motif-dark');
        const logo = container.querySelector('header img');
        expect(logo).toHaveAttribute('src', '/images/logo-imm-uinsa.png');
        expect(logo).toHaveAttribute('width', '250');
        expect(logo).toHaveAttribute('height', '125');
        for (const id of ['tentang', 'minat', 'alur', 'berita', 'faq']) {
            expect(container.querySelector(`#${id}`)).toHaveClass('snap-section');
        }
        expect(container.querySelector('.snap-section-hero')).toBeInTheDocument();
        const footer = container.querySelector('footer');
        expect(footer?.textContent).toContain('Jl. Pabrik Kulit III/25 Surabaya');
        expect(footer?.querySelector('a[href="mailto:imm.uinsa@gmail.com"]')).not.toBeNull();
        expect(footer?.querySelector('a[href="https://whatsapp.com/channel/0029VanUO2dFcow2Gdxqon1h"]')).not.toBeNull();
        const navMobile = container.querySelector('nav[aria-label="Navigasi bagian halaman"]');
        expect(navMobile).toHaveClass('flex-wrap');
        expect(navMobile).not.toHaveClass('overflow-x-auto');

        const grid = container.querySelector('#berita ul');
        expect(container.querySelector('#berita')).toHaveClass('bg-[var(--color-bg-milk)]');
        expect(grid).toHaveClass('lg:grid-cols-4');
        expect(grid?.children).toHaveLength(4);

        const tautanBerita = screen.getByRole('link', { name: /Berita Pertama IMM/ });
        expect(tautanBerita).toHaveAttribute('href', 'https://www.immuinsasby.com/2026/12/berita-pertama.html');
        const isiTautan = tautanBerita.innerHTML;
        expect(isiTautan.indexOf('Ringkasan berita pertama.')).toBeGreaterThan(-1);
        expect(isiTautan.indexOf('<img')).toBeGreaterThan(-1);
        expect(isiTautan.indexOf('<img')).toBeLessThan(isiTautan.indexOf('Ringkasan berita pertama.'));

        const judulBerita = grid?.querySelectorAll('h3') ?? [];
        expect(judulBerita).toHaveLength(4);
        expect(judulBerita[0]).toHaveClass('text-[var(--color-primary)]', 'group-hover:text-[var(--color-text)]');
        const lihatSelengkapnya = screen.getAllByText('Lihat selengkapnya');
        expect(lihatSelengkapnya).toHaveLength(4);
        expect(lihatSelengkapnya[0].closest('a')).toHaveAttribute('href', 'https://www.immuinsasby.com/2026/12/berita-pertama.html');
    });

    it('menyaring katalog minat berdasarkan rumpun', async () => {
        vi.mocked(api.get).mockResolvedValue({ data: { data: berita, meta: { sumber: 'https://www.immuinsasby.com/', tersedia: true } } });
        renderLanding();
        await screen.findByText(/Berita Pertama IMM/);
        fireEvent.click(screen.getByRole('tab', { name: 'Akademisi (5)' }));
        expect(screen.getAllByTestId('minat-item')).toHaveLength(5);
        expect(screen.queryByText('Kewirausahaan Sosial')).not.toBeInTheDocument();
        expect(screen.getByText('Penulisan Ilmiah & Publikasi')).toBeInTheDocument();
        expect(screen.getByText('Menampilkan 5 minat Akademisi dari 20 minat.')).toBeInTheDocument();
        fireEvent.click(screen.getByRole('tab', { name: 'Semua (20)' }));
        expect(screen.getAllByTestId('minat-item')).toHaveLength(20);
        expect(screen.getByText('Menampilkan semua 20 minat.')).toBeInTheDocument();
    });

    it('membuka detail kompetensi minat dan menutupnya dengan Esc', async () => {
        vi.mocked(api.get).mockResolvedValue({ data: { data: berita, meta: { sumber: 'https://www.immuinsasby.com/', tersedia: true } } });
        renderLanding();
        await screen.findByText(/Berita Pertama IMM/);
        fireEvent.click(screen.getByRole('button', { name: /Kewirausahaan Sosial/ }));
        const dialog = screen.getByRole('dialog');
        expect(dialog).toHaveTextContent('Kewirausahaan Sosial');
        expect(dialog).toHaveTextContent('Memetakan masalah sosial dan peluang usaha');
        expect(dialog).toHaveTextContent('Daftar dan pilih minat ini');
        fireEvent.keyDown(document, { key: 'Escape' });
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });

    it('membuka dan menutup jawaban FAQ', async () => {
        vi.mocked(api.get).mockResolvedValue({ data: { data: berita, meta: { sumber: 'https://www.immuinsasby.com/', tersedia: true } } });
        renderLanding();
        await screen.findByText(/Berita Pertama IMM/);
        const tombol = screen.getByRole('button', { name: 'Apakah Kader wajib mengerjakan Tes Minat dan memilih berapa minat?' });
        expect(tombol).toHaveAttribute('aria-expanded', 'true');
        expect(screen.getByText(/Ya. Setelah melengkapi biodata, Kader wajib mengerjakan Tes Minat/)).toBeInTheDocument();
        fireEvent.click(tombol);
        expect(tombol).toHaveAttribute('aria-expanded', 'false');
        expect(screen.queryByText(/Ya. Setelah melengkapi biodata, Kader wajib mengerjakan Tes Minat/)).not.toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: 'Bagaimana jika saya belum tahu ingin memilih Fasilitator siapa?' }));
        expect(screen.getByText(/Biarkan sistem merekomendasikan Fasilitator/)).toBeInTheDocument();
    });

    it('menampilkan keadaan gagal muat berita dengan tautan ke situs resmi', async () => {
        vi.mocked(api.get).mockRejectedValue(new Error('jaringan gagal'));
        renderLanding();
        expect(await screen.findByText(/Berita terbaru belum dapat dimuat/)).toBeInTheDocument();
        const tautanSitus = screen.getAllByRole('link', { name: /situs resmi IMM UINSA Surabaya/i });
        expect(tautanSitus.length).toBeGreaterThan(0);
        expect(tautanSitus.every((el) => el.getAttribute('href') === 'https://www.immuinsasby.com/')).toBe(true);
    });

    it('semua tautan jangkar punya tujuan dan teks bebas em dash', async () => {
        vi.mocked(api.get).mockResolvedValue({ data: { data: berita, meta: { sumber: 'https://www.immuinsasby.com/', tersedia: true } } });
        const { container } = renderLanding();
        await screen.findByText(/Berita Pertama IMM/);
        const anchors = Array.from(container.querySelectorAll('a[href^="#"]'));
        expect(anchors.length).toBeGreaterThan(0);
        for (const anchor of anchors) {
            const id = anchor.getAttribute('href')?.slice(1) ?? '';
            expect(container.querySelector(`#${id}`), `target #${id} harus ada`).not.toBeNull();
        }
        expect(container.textContent ?? '').not.toContain('—');
    });
});
