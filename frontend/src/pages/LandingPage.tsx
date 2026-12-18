import { useQuery } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import {
    ArrowUp,
    Compass,
    GraduationCap,
    Mail,
    MapPin,
    MessageCircle,
    Users,
} from 'lucide-react';
import { Link } from 'react-router-dom';
import { api } from '../lib/api';
import { formatTanggal } from '../lib/format';
import { RUMPUN_PUBLIK, TOTAL_MINAT_PUBLIK } from '../lib/katalog';
import type { BeritaPublik } from '../lib/types';

const SITUS_IMM = 'https://www.immuinsasby.com/';
const INSTAGRAM_IMM = 'https://www.instagram.com/imm.uinsunanampel.sby/';
const EMAIL_IMM = 'imm.uinsa@gmail.com';
const WHATSAPP_IMM = 'https://whatsapp.com/channel/0029VanUO2dFcow2Gdxqon1h';
const BATAS_BERITA = 4;

const ALUR = [
    { judul: 'Daftar dan lengkapi biodata', teks: 'Isi nama, email, NIM, nomor WhatsApp, dan angkatan. Akun Kader langsung aktif setelah biodata valid.' },
    { judul: 'Pilih 1 sampai 3 minat', teks: 'Pilih minat dari 4 rumpun, tuliskan motivasi dan tujuan awal, lalu pilih Fasilitator atau biarkan sistem merekomendasikan.' },
    { judul: 'Terhubung dengan Fasilitator', teks: 'Fasilitator menerima permintaan dan mendampingi sesuai minat serta kapasitasnya. Bila belum terhubung, Admin akan menugaskan.' },
    { judul: 'Susun rencana dan catat sesi', teks: 'Sepakati 1 sampai 3 tujuan pengembangan, catat sesi pendampingan, dan tuliskan refleksi setelah setiap sesi.' },
    { judul: 'Rujukan Mentor, asesmen, dan tinjauan', teks: 'Fasilitator menjembatani ke Mentor yang relevan, kader mengisi asesmen awal dan akhir, lalu siklus ditutup dengan tinjauan akhir.' },
];

const MANFAAT = [
    { ikon: <Compass size={22} aria-hidden="true" />, judul: 'Berbasis minat', teks: 'Kader memilih 1 sampai 3 minat dari 4 rumpun dan 20 pilihan yang relevan dengan pengembangan dirinya.' },
    { ikon: <Users size={22} aria-hidden="true" />, judul: 'Pendampingan berkelanjutan', teks: 'Rencana pengembangan, catatan sesi, refleksi, dan asesmen diri tersusun dalam satu siklus yang dapat lintas semester.' },
    { ikon: <GraduationCap size={22} aria-hidden="true" />, judul: 'Jembatan ke Mentor', teks: 'Fasilitator menjembatani kader kepada Mentor yang sesuai melalui rujukan yang tercatat dan menjaga privasi kontak Mentor.' },
];

const NAVIGASI = [
    ['tentang', 'Tentang'],
    ['minat', 'Minat'],
    ['alur', 'Alur'],
    ['berita', 'Berita'],
];

function InstagramIcon({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" className={className} aria-hidden="true">
            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
        </svg>
    );
}

export default function LandingPage() {
    const [bagianAktif, setBagianAktif] = useState('');
    const [rumpunAktif, setRumpunAktif] = useState('semua');
    const [tampilKeAtas, setTampilKeAtas] = useState(false);

    useEffect(() => {
        let frame = 0;
        const perbarui = () => {
            frame = 0;
            const header = document.querySelector('header');
            const offset = (header?.getBoundingClientRect().height ?? 64) + 32;
            let aktif = '';
            for (const [id] of NAVIGASI) {
                const el = document.getElementById(id);
                if (el && el.getBoundingClientRect().top <= offset) aktif = id;
            }
            setBagianAktif(aktif);
            setTampilKeAtas(window.scrollY > 320);
        };
        const jadwalkan = () => {
            if (frame) return;
            frame = window.requestAnimationFrame(perbarui);
        };
        perbarui();
        window.addEventListener('scroll', jadwalkan, { passive: true });
        window.addEventListener('resize', jadwalkan);
        return () => {
            if (frame) window.cancelAnimationFrame(frame);
            window.removeEventListener('scroll', jadwalkan);
            window.removeEventListener('resize', jadwalkan);
        };
    }, []);

    useEffect(() => {
        const header = document.querySelector('header');
        if (!header) return;
        const atur = () => {
            document.documentElement.style.setProperty('--header-h', `${Math.round(header.getBoundingClientRect().height)}px`);
        };
        atur();
        const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(atur) : null;
        observer?.observe(header);
        window.addEventListener('resize', atur);
        return () => {
            observer?.disconnect();
            window.removeEventListener('resize', atur);
        };
    }, []);

    const { data: beritaRes, isLoading: memuatBerita, isError: gagalBerita } = useQuery({
        queryKey: ['berita-publik'],
        queryFn: async () => (await api.get('/berita', { params: { limit: BATAS_BERITA } })).data as { data: BeritaPublik[]; meta: { sumber: string; tersedia: boolean } },
        staleTime: 5 * 60 * 1000,
        retry: 1,
    });
    const berita = beritaRes?.data ?? [];
    const beritaTersedia = (beritaRes?.meta.tersedia ?? false) && !gagalBerita;
    const rumpunTampil = rumpunAktif === 'semua' ? RUMPUN_PUBLIK : RUMPUN_PUBLIK.filter((rumpun) => rumpun.kode === rumpunAktif);
    const totalMinatTampil = rumpunTampil.reduce((total, rumpun) => total + rumpun.minat.length, 0);

    return (
        <div id="atas" className="bg-motif-light min-h-screen">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:rounded-lg"
            >
                Lewati ke konten utama
            </a>

            <header className="sticky top-0 z-40 bg-[var(--color-primary)] text-white">
                <div className="mx-auto max-w-[1180px] px-4 md:px-6 lg:px-8">
                    <div className="flex min-h-16 flex-wrap items-center justify-between gap-2 py-1">
                        <Link to="/" className="text-white no-underline min-h-11 inline-flex items-center" aria-label="Platform Digital Perkaderan IMM Uinsa Surabaya">
                            <img src="/images/logo-imm-uinsa.png" alt="" width={250} height={125} className="h-9 sm:h-10 w-auto" />
                        </Link>
                        <nav className="hidden md:flex items-center gap-1" aria-label="Navigasi informasi publik">
                            {NAVIGASI.map(([href, label]) => {
                                const aktif = bagianAktif === href;
                                return (
                                    <a
                                        key={href}
                                        href={`#${href}`}
                                        aria-current={aktif ? 'location' : undefined}
                                        className={`no-underline min-h-11 inline-flex items-center px-3 rounded-lg text-sm transition-colors ${aktif ? 'bg-white/15 text-white font-semibold' : 'text-white/85 hover:text-white font-medium hover:bg-white/10'}`}
                                    >
                                        {label}
                                    </a>
                                );
                            })}
                        </nav>
                        <div className="flex flex-wrap items-center gap-2">
                            <Link to="/masuk" className="btn border border-white/70 text-white hover:bg-white/10 no-underline">
                                Login
                            </Link>
                            <Link to="/daftar" className="btn bg-white text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] no-underline">
                                Daftar sebagai Kader
                            </Link>
                        </div>
                    </div>
                    <nav className="flex md:hidden flex-wrap gap-2 pb-2 text-sm" aria-label="Navigasi bagian halaman">
                        {NAVIGASI.map(([href, label]) => {
                            const aktif = bagianAktif === href;
                            return (
                                <a
                                    key={href}
                                    href={`#${href}`}
                                    aria-current={aktif ? 'location' : undefined}
                                    className={`no-underline whitespace-nowrap min-h-11 inline-flex items-center px-3 rounded-lg transition-colors ${aktif ? 'bg-white text-[var(--color-primary)] font-semibold' : 'bg-white/10 text-white hover:bg-white/15'}`}
                                >
                                    {label}
                                </a>
                            );
                        })}
                    </nav>
                </div>
            </header>

            <section className="snap-section-hero bg-motif-dark text-white flex items-center pt-[var(--header-h,64px)]">
                <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 py-8 md:py-12 grid grid-cols-1 lg:grid-cols-5 gap-8 items-center">
                    <div className="lg:col-span-3">
                        <p className="text-sm text-white/85 mb-2">IMM Uinsa Surabaya</p>
                        <h1 className="text-3xl md:text-5xl font-bold leading-tight">Platform Digital Perkaderan IMM Uinsa Surabaya</h1>
                        <p className="mt-4 text-base md:text-lg text-white/90 max-w-2xl leading-relaxed">
                            Platform digital perkaderan IMM Uinsa Surabaya: perjalanan berjenjang yang tercatat dan terukur, dari memilih 1 sampai 3 minat dari 4 rumpun, pendampingan bersama Fasilitator, rujukan kepada Mentor, hingga asesmen awal dan akhir serta tinjauan akhir siklus.
                        </p>
                        <div className="mt-6 flex flex-col sm:flex-row gap-3">
                            <Link to="/daftar" className="btn bg-white text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] no-underline">
                                Daftar sebagai Kader
                            </Link>
                            <Link to="/masuk" className="btn border border-white/70 text-white hover:bg-white/10 no-underline">
                                Login
                            </Link>
                        </div>
                        <p className="mt-3 text-sm text-white/80">Sudah punya akun? Gunakan tombol Login.</p>
                    </div>
                    <div className="lg:col-span-2 rounded-2xl border border-white/20 bg-[var(--color-primary-hover)] p-5">
                        <p className="text-sm font-semibold text-white/90">Cakupan program</p>
                        <dl className="mt-3 grid grid-cols-2 gap-x-5 gap-y-4">
                            {[
                                ['4', 'Rumpun minat'],
                                [String(TOTAL_MINAT_PUBLIK), 'Minat pengembangan'],
                                ['5', 'Tahap alur pendampingan'],
                                [String(BATAS_BERITA), 'Berita terbaru'],
                            ].map(([angka, label]) => (
                                <div key={label} className="border-t border-white/20 pt-2 flex flex-col">
                                    <dt className="text-sm text-white/80 order-2 mt-1">{label}</dt>
                                    <dd className="text-3xl font-bold order-1">{angka}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </div>
            </section>

            <main id="konten">
                <section id="tentang" className="snap-section flex items-center pt-[var(--header-h,64px)] pb-8 md:pb-12">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div className="lg:col-span-5">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">Tentang program</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">Pengembangan kader yang tercatat dan terarah</h2>
                            <p className="muted mt-3 text-base leading-relaxed">
                                Sistem ini memformalkan proses perkaderan tanpa mengubah jejaring manusia yang sudah ada: Kader, Fasilitator, dan Mentor. Setiap kader memiliki arah pengembangan yang jelas, tercatat, dan dapat dievaluasi bersama.
                            </p>
                        </div>
                        <div className="lg:col-span-7">
                            <ul className="space-y-0">
                                {MANFAAT.map((item, idx) => (
                                    <li key={item.judul} className={`grid grid-cols-[auto_1fr] gap-4 py-4 ${idx === 0 ? '' : 'border-t border-[var(--color-border)]'}`}>
                                        <span className="text-[var(--color-primary)] mt-0.5">{item.ikon}</span>
                                        <div>
                                            <h3 className="font-bold text-lg">{item.judul}</h3>
                                            <p className="muted mt-1">{item.teks}</p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </section>

                <section id="minat" className="snap-section flex flex-col justify-center pt-[var(--header-h,64px)] pb-3 md:pb-4 bg-white border-y border-[var(--color-border)]">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 space-y-2">
                        <div className="max-w-3xl">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">Katalog minat</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">4 Rumpun, {TOTAL_MINAT_PUBLIK} Minat Pengembangan</h2>
                            <p className="muted mt-3 text-base">
                                Setiap minat memiliki kompetensi target yang menjadi dasar pendampingan dan asesmen diri. Pilih minat yang paling sesuai dengan tujuan pengembangan Anda.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2" role="group" aria-label="Saring minat berdasarkan rumpun">
                            {[['semua', `Semua (${TOTAL_MINAT_PUBLIK})`], ...RUMPUN_PUBLIK.map((rumpun) => [rumpun.kode, `${rumpun.label} (${rumpun.minat.length})`])].map(([kode, label]) => {
                                const aktif = rumpunAktif === kode;
                                return (
                                    <button
                                        key={kode}
                                        type="button"
                                        aria-pressed={aktif}
                                        onClick={() => setRumpunAktif(kode)}
                                        className={`min-h-11 rounded-lg border px-3 text-sm font-semibold transition-colors ${aktif ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white' : 'border-[var(--color-border)] bg-white text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]'}`}
                                    >
                                        {label}
                                    </button>
                                );
                            })}
                        </div>
                        <p className="muted" role="status" aria-live="polite">
                            {rumpunAktif === 'semua'
                                ? `Menampilkan semua ${TOTAL_MINAT_PUBLIK} minat.`
                                : `Menampilkan ${totalMinatTampil} minat ${RUMPUN_PUBLIK.find((rumpun) => rumpun.kode === rumpunAktif)?.label ?? ''} dari ${TOTAL_MINAT_PUBLIK} minat.`}
                        </p>
                        <div className={`grid grid-cols-1 gap-4 ${rumpunTampil.length === 1 ? 'md:max-w-3xl' : 'sm:grid-cols-2 lg:grid-cols-4'}`}>
                            {rumpunTampil.map((rumpun) => (
                                <div key={rumpun.kode} className="card space-y-3 p-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-lg font-bold">{rumpun.label}</h3>
                                        <span className={`badge rumpun-${rumpun.kode}`}>{rumpun.minat.length} minat</span>
                                    </div>
                                    <ul className="space-y-1.5">
                                        {rumpun.minat.map((m) => (
                                            <li key={m.nama} data-testid="minat-item" className="border-t border-[var(--color-border)] pt-2 first:border-t-0 first:pt-0">
                                                <p className="font-semibold text-sm">{m.nama}</p>
                                                <p className={`muted mt-0.5 ${rumpunTampil.length > 1 ? 'line-clamp-1' : ''}`} title={m.deskripsi}>{m.deskripsi}</p>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                <section id="alur" className="snap-section flex items-center pt-[var(--header-h,64px)] pb-8 md:pb-12">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div className="lg:col-span-4">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">Alur pendampingan</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">Lima langkah dari pendaftaran hingga tinjauan akhir</h2>
                            <p className="muted mt-3">Setiap tahap tercatat di platform agar kader dan Fasilitator mengetahui langkah berikutnya.</p>
                        </div>
                        <ol className="lg:col-span-8">
                            {ALUR.map((langkah, idx) => (
                                <li key={langkah.judul} className={`grid grid-cols-[auto_1fr] gap-4 py-4 ${idx === 0 ? '' : 'border-t border-[var(--color-border)]'}`}>
                                    <span className="text-2xl font-bold text-[var(--color-primary)] leading-none pt-0.5" aria-hidden="true">
                                        {String(idx + 1).padStart(2, '0')}
                                    </span>
                                    <div>
                                        <h3 className="font-bold text-lg">{langkah.judul}</h3>
                                        <p className="muted mt-1">{langkah.teks}</p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </div>
                </section>

                <section id="berita" className="snap-section flex flex-col justify-center pt-[var(--header-h,64px)] pb-6 md:pb-8 bg-[var(--color-bg-milk)] border-y border-[var(--color-border)]">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8">
                        <div className="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                            <div className="max-w-3xl">
                                <p className="text-sm font-semibold text-[var(--color-primary)]">Berita</p>
                                <h2 className="text-2xl md:text-3xl font-bold mt-1">Berita terbaru dari IMM Uinsa Surabaya</h2>
                                <p className="muted mt-3">Kabar kegiatan dan tulisan terbaru dari situs resmi IMM UIN Sunan Ampel Surabaya.</p>
                            </div>
                            <a href={SITUS_IMM} target="_blank" rel="noopener noreferrer" className="btn btn-secondary shrink-0 w-fit">
                                Kunjungi situs IMM Uinsa Surabaya
                            </a>
                        </div>
                        <div className="mt-6">
                            {memuatBerita ? (
                                <div role="status" aria-live="polite" className="space-y-4">
                                    <p className="muted">Memuat berita terbaru dari situs IMM Uinsa Surabaya...</p>
                                    <div aria-hidden="true" className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-5 gap-y-6">
                                        {[0, 1, 2, 3].map((item) => (
                                            <div key={item} className="border-t border-[var(--color-border)] pt-4 space-y-3">
                                                <div className="h-3 w-1/3 rounded bg-[var(--color-surface-muted)]" />
                                                <div className="h-4 w-full rounded bg-[var(--color-surface-muted)]" />
                                                <div className="h-4 w-2/3 rounded bg-[var(--color-surface-muted)]" />
                                                <div className="aspect-video rounded-xl bg-[var(--color-surface-muted)]" />
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            ) : !beritaTersedia ? (
                                <div className="alert alert-warning space-y-2" role="status">
                                    <p>Berita terbaru belum dapat dimuat dari situs IMM Uinsa Surabaya.</p>
                                    <a href={SITUS_IMM} target="_blank" rel="noopener noreferrer">
                                        Buka situs resmi IMM Uinsa Surabaya
                                    </a>
                                </div>
                            ) : berita.length === 0 ? (
                                <div className="alert alert-info space-y-2" role="status">
                                    <p>Belum ada berita terbaru yang dapat ditampilkan.</p>
                                    <a href={SITUS_IMM} target="_blank" rel="noopener noreferrer">
                                        Buka situs resmi IMM Uinsa Surabaya
                                    </a>
                                </div>
                            ) : (
                                <ul className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-5 gap-y-6">
                                    {berita.map((item) => (
                                        <li key={item.tautan} className="flex">
                                            <a
                                                href={item.tautan}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="group flex h-full w-full flex-col no-underline text-[var(--color-text)] border-t border-[var(--color-border)] pt-4"
                                            >
                                                {item.gambar && (
                                                    <div className="mb-4">
                                                        <img
                                                            src={item.gambar}
                                                            alt=""
                                                            width={640}
                                                            height={360}
                                                            loading="lazy"
                                                            className="w-full aspect-video object-cover rounded-xl border border-[var(--color-border)]"
                                                        />
                                                    </div>
                                                )}
                                                <p className="muted">{formatTanggal(item.tanggal_publikasi)}</p>
                                                <h3 className="font-bold mt-1 text-[var(--color-primary)] group-hover:text-[var(--color-text)]">
                                                    {item.judul}
                                                </h3>
                                                <p className="muted mt-2">
                                                    {item.ringkasan && <>{item.ringkasan} </>}
                                                    <span className="font-semibold text-[var(--color-primary)] group-hover:text-[var(--color-text)]">Lihat selengkapnya</span>
                                                </p>
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>
                </section>

            </main>

            <div className="snap-section flex flex-col pt-[var(--header-h,64px)]">
                <section className="flex flex-1 items-center py-4 md:py-6">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8">
                        <div className="rounded-2xl bg-[var(--color-primary)] text-white p-5 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                            <div>
                                <h2 className="text-2xl md:text-3xl font-bold">Mulai pengembangan diri sebagai Kader</h2>
                                <p className="text-white/85 mt-2 max-w-2xl">Daftar sebagai Kader, pilih minat yang ingin kamu kembangkan, dan mulai pendampingan bersama Fasilitator.</p>
                            </div>
                            <div className="flex flex-col sm:flex-row gap-3 shrink-0">
                                <Link to="/daftar" className="btn bg-white text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] no-underline">
                                    Daftar sebagai Kader
                                </Link>
                                <Link to="/masuk" className="btn border border-white/70 text-white hover:bg-white/10 no-underline">
                                    Login
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <footer className="bg-[var(--color-primary)] text-white border-t border-white/15">
                    <div className="mx-auto max-w-[1180px] px-4 md:px-6 lg:px-8 py-5 md:py-6">
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8">
                            <div className="lg:col-span-4">
                                <p className="text-base font-bold text-white">Platform Digital Perkaderan</p>
                                <p className="text-base font-semibold text-white">IMM Uinsa Surabaya</p>
                                <p className="mt-3 max-w-sm text-sm leading-relaxed text-white/75">
                                    Platform pengembangan kader berbasis minat dan pendampingan berkelanjutan: 4 rumpun, 20 minat, alur tercatat, dan rujukan Mentor.
                                </p>
                            </div>
                            <nav className="lg:col-span-2" aria-label="Navigasi footer - jelajahi">
                                <h2 className="text-sm font-bold text-white">Jelajahi</h2>
                                <ul className="mt-2 space-y-0.5">
                                    {[
                                        ['#tentang', 'Tentang program'],
                                        ['#minat', 'Katalog minat'],
                                        ['#alur', 'Alur pendampingan'],
                                        ['#berita', 'Berita terbaru'],
                                    ].map(([href, label]) => (
                                        <li key={href}>
                                            <a href={href} className="min-h-11 inline-flex items-center no-underline text-sm text-white/85 hover:text-white">
                                                {label}
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            </nav>
                            <nav className="lg:col-span-3" aria-label="Navigasi footer - akses kader">
                                <h2 className="text-sm font-bold text-white">Akses Kader</h2>
                                <ul className="mt-2 space-y-0.5">
                                    <li>
                                        <Link to="/daftar" className="min-h-11 inline-flex items-center no-underline text-sm font-semibold text-white hover:text-white/80">
                                            Daftar sebagai Kader
                                        </Link>
                                    </li>
                                    <li>
                                        <Link to="/masuk" className="min-h-11 inline-flex items-center no-underline text-sm text-white/85 hover:text-white">
                                            Login
                                        </Link>
                                    </li>
                                </ul>
                                <p className="mt-2 max-w-xs text-sm leading-relaxed text-white/75">Kader mendaftar mandiri dan akun langsung aktif setelah biodata valid.</p>
                            </nav>
                            <div className="lg:col-span-3">
                                <h2 className="text-sm font-bold text-white">Informasi & Kanal Resmi</h2>
                                <ul className="mt-2 space-y-0.5">
                                    <li>
                                        <address className="flex items-start gap-2 py-2 text-sm not-italic text-white/85">
                                            <MapPin size={16} className="mt-0.5 shrink-0 text-white/80" aria-hidden="true" />
                                            <span>
                                                Jl. Pabrik Kulit III/25 Surabaya
                                                <br />
                                                Jawa Timur 60237
                                            </span>
                                        </address>
                                    </li>
                                    <li>
                                        <a href={INSTAGRAM_IMM} target="_blank" rel="noopener noreferrer" className="min-h-11 inline-flex items-center gap-2 no-underline text-sm text-white/85 hover:text-white">
                                            <InstagramIcon className="shrink-0 text-white/80" />
                                            Instagram IMM Uinsa Surabaya
                                        </a>
                                    </li>
                                    <li>
                                        <a href={`mailto:${EMAIL_IMM}`} className="min-h-11 inline-flex items-center gap-2 no-underline text-sm text-white/85 hover:text-white">
                                            <Mail size={16} className="shrink-0 text-white/80" aria-hidden="true" />
                                            {EMAIL_IMM}
                                        </a>
                                    </li>
                                    <li>
                                        <a href={WHATSAPP_IMM} target="_blank" rel="noopener noreferrer" className="min-h-11 inline-flex items-center gap-2 no-underline text-sm text-white/85 hover:text-white">
                                            <MessageCircle size={16} className="shrink-0 text-white/80" aria-hidden="true" />
                                            Saluran WhatsApp IMM Uinsa
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div className="mt-4 pt-4 border-t border-white/20 text-sm">
                            <p className="text-white/75">© {new Date().getFullYear()} Platform Digital Perkaderan IMM Uinsa Surabaya.</p>
                        </div>
                    </div>
                </footer>
            </div>

            {tampilKeAtas && (
                <a
                    href="#atas"
                    aria-label="Kembali ke atas"
                    className="fixed bottom-5 right-4 md:bottom-8 md:right-8 z-50 inline-flex h-11 w-11 items-center justify-center rounded-full bg-[var(--color-primary)] text-white shadow-md hover:bg-[var(--color-primary-hover)] no-underline"
                >
                    <ArrowUp size={20} aria-hidden="true" />
                </a>
            )}
        </div>
    );
}
