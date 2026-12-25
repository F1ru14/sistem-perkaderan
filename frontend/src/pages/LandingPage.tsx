import { useQuery } from '@tanstack/react-query';
import { useEffect, useLayoutEffect, useRef, useState, type KeyboardEvent as ReactKeyboardEvent } from 'react';
import {
    ArrowUp,
    ChevronDown,
    Compass,
    GraduationCap,
    Mail,
    MapPin,
    MessageCircle,
    Users,
    X,
} from 'lucide-react';
import { Link } from 'react-router-dom';
import { api } from '../lib/api';
import { formatTanggal } from '../lib/format';
import { RUMPUN_PUBLIK, TOTAL_MINAT_PUBLIK, type MinatPublik, type RumpunPublik } from '../lib/katalog';
import { attachSectionSnap, gsap, prefersReducedMotion, refreshScrollTriggers } from '../lib/motion';
import type { BeritaPublik } from '../lib/types';

const SITUS_IMM = 'https://www.immuinsasby.com/';
const INSTAGRAM_IMM = 'https://www.instagram.com/imm.uinsunanampel.sby/';
const EMAIL_IMM = 'imm.uinsa@gmail.com';
const WHATSAPP_IMM = 'https://whatsapp.com/channel/0029VanUO2dFcow2Gdxqon1h';
const BATAS_BERITA = 4;

const ALUR = [
    { judul: 'Daftar akun Kader', kategori: 'Pendaftaran', teks: 'Buat username dan password. Akun Kader langsung aktif tanpa persetujuan Admin.' },
    { judul: 'Lengkapi biodata', kategori: 'Profil', teks: 'Isi nama lengkap, email, NIM, nomor WhatsApp, dan angkatan sebelum mengerjakan Tes Minat.' },
    { judul: 'Kerjakan Tes Minat', kategori: 'Tes Minat', teks: 'Jawab soal minat/kecenderungan; hasilnya menampilkan 3 rekomendasi minat sebagai saran dan dapat diulang sebelum onboarding dikirim.' },
    { judul: 'Pilih minat dan Fasilitator', kategori: 'Pemilihan', teks: 'Pilih tepat 1 minat aktif dari 4 rumpun dan 20 pilihan, tulis motivasi dan 1–3 tujuan awal, lalu pilih satu Fasilitator yang cakupan rumpunnya mencakup rumpun minatmu atau tanpa preferensi.' },
    { judul: 'Kerjakan 3 penugasan', kategori: 'Penugasan', teks: 'Satu Fasilitator mendampingi minatmu dan memberi 3 penugasan. Kirim catatan dan tautan bukti; Fasilitator menerima atau meminta revisi.' },
    { judul: 'Rujukan Mentor', kategori: 'Mentoring', teks: 'Setelah siap rujukan, Fasilitator membuat rujukan per siklus minat. Mentor menambah catatan pertemuan yang dapat kamu baca, lalu menutup rujukan dengan catatan hasil.' },
    { judul: 'Refleksi dan rencana aksi', kategori: 'Refleksi', teks: 'Setelah rujukan selesai, tulis refleksi dan 1 sampai 3 langkah rencana aksi beserta tenggatnya. Refleksi dan rencana aksi wajib terisi sebelum siklus ditutup.' },
    { judul: 'Asesmen dan tinjauan', kategori: 'Evaluasi', teks: 'Isi asesmen awal saat siklus dimulai, lalu asesmen akhir setelah Fasilitator membuka tinjauan. Fasilitator menutup tinjauan; siklus baru dapat dimulai dengan asesmen awal baru tanpa mengulang 3 penugasan.' },
];

const MANFAAT = [
    { ikon: <Compass size={22} aria-hidden="true" />, judul: 'Berbasis minat', teks: 'Kader mengerjakan Tes Minat untuk melihat 3 rekomendasi sebagai saran, lalu memilih tepat 1 minat dari 4 rumpun dan 20 pilihan.' },
    { ikon: <Users size={22} aria-hidden="true" />, judul: 'Pendampingan berkelanjutan', teks: '3 penugasan, catatan sesi, refleksi, dan asesmen diri tersusun dalam siklus pendampingan yang dapat lintas semester.' },
    { ikon: <GraduationCap size={22} aria-hidden="true" />, judul: 'Jembatan ke Mentor', teks: 'Fasilitator menjembatani kader kepada Mentor yang sesuai melalui rujukan per siklus minat dan menjaga privasi kontak Mentor.' },
];

const NAVIGASI = [
    ['tentang', 'Tentang'],
    ['minat', 'Minat'],
    ['alur', 'Alur'],
    ['berita', 'Berita'],
    ['faq', 'FAQ'],
];

const TAB_RUMPUN = [
    { kode: 'semua', label: `Semua (${TOTAL_MINAT_PUBLIK})` },
    ...RUMPUN_PUBLIK.map((rumpun) => ({ kode: rumpun.kode, label: `${rumpun.label} (${rumpun.minat.length})` })),
];

const FAQ = [
    {
        tanya: 'Apakah Kader wajib mengerjakan Tes Minat dan memilih berapa minat?',
        jawaban: 'Ya. Setelah melengkapi biodata, Kader wajib mengerjakan Tes Minat. Hasilnya berupa 3 rekomendasi minat sebagai saran, lalu Kader memilih tepat 1 minat aktif dari 4 rumpun dan 20 pilihan. Rekomendasi tidak mengikat dan tes dapat diulang sebelum onboarding dikirim.',
    },
    {
        tanya: 'Bagaimana jika saya belum tahu ingin memilih Fasilitator siapa?',
        jawaban: 'Biarkan sistem merekomendasikan Fasilitator aktif yang mencakup rumpun minatmu dengan beban Kader aktif terendah. Jika belum ada yang memenuhi syarat, permintaan masuk antrean Admin Perkaderan untuk ditugaskan.',
    },
    {
        tanya: 'Berapa lama satu siklus pendampingan berlangsung?',
        jawaban: 'Siklus minat tidak memiliki tanggal kedaluwarsa tetap dan dapat berlangsung lintas semester. Setiap Kader mengerjakan 3 penugasan, lalu siklus ditutup melalui tinjauan akhir setelah rujukan Mentor selesai, refleksi dan rencana aksi terisi, serta asesmen awal terkirim. Asesmen akhir diisi setelah tinjauan dibuka, atau Fasilitator dapat menutup tinjauan tanpa asesmen akhir setelah konfirmasi.',
    },
    {
        tanya: 'Apakah kontak Mentor ditampilkan kepada Kader?',
        jawaban: 'Tidak. Kontak Mentor tidak pernah ditampilkan di aplikasi untuk Kader. Setelah rujukan diterima Mentor, Fasilitator memberikan kontak tersebut kepada Kader di luar platform.',
    },
];

function InstagramIcon({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" className={className} aria-hidden="true">
            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
        </svg>
    );
}

function AngkaHitung({ nilai }: { nilai: number }) {
    const ref = useRef<HTMLSpanElement>(null);
    useLayoutEffect(() => {
        const el = ref.current;
        if (!el) return;
        if (prefersReducedMotion()) {
            el.textContent = String(nilai);
            return;
        }
        const hitung = { value: 0 };
        el.textContent = '0';
        const tween = gsap.to(hitung, {
            value: nilai,
            duration: 1.1,
            ease: 'power2.out',
            snap: { value: 1 },
            onUpdate: () => {
                el.textContent = String(Math.round(hitung.value));
            },
        });
        return () => {
            tween.kill();
            el.textContent = String(nilai);
        };
    }, [nilai]);
    return (
        <span ref={ref} className="inline-block tabular-nums">
            {nilai}
        </span>
    );
}

export default function LandingPage() {
    const rootRef = useRef<HTMLDivElement>(null);
    const prevRumpun = useRef('semua');
    const tablistRef = useRef<HTMLDivElement>(null);
    const pemicuMinatRef = useRef<HTMLButtonElement | null>(null);
    const dialogRef = useRef<HTMLDivElement>(null);
    const tutupDialogRef = useRef<HTMLButtonElement>(null);
    const [bagianAktif, setBagianAktif] = useState('');
    const [headerTergulir, setHeaderTergulir] = useState(false);
    const [rumpunAktif, setRumpunAktif] = useState('semua');
    const [tampilKeAtas, setTampilKeAtas] = useState(false);
    const [minatDipilih, setMinatDipilih] = useState<{ rumpun: RumpunPublik; minat: MinatPublik } | null>(null);
    const [faqTerbuka, setFaqTerbuka] = useState<number | null>(0);
    const [indikatorTab, setIndikatorTab] = useState({ left: 0, top: 0, width: 0, height: 0 });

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
            setHeaderTergulir(window.scrollY > 8);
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

    useEffect(() => {
        const root = rootRef.current;
        if (!root) return;
        return attachSectionSnap(root);
    }, []);

    useLayoutEffect(() => {
        const ukur = () => {
            const wadah = tablistRef.current;
            const aktif = wadah?.querySelector<HTMLButtonElement>('[role="tab"][aria-selected="true"]');
            if (!wadah || !aktif) return;
            const wadahRect = wadah.getBoundingClientRect();
            const aktifRect = aktif.getBoundingClientRect();
            setIndikatorTab({
                left: aktifRect.left - wadahRect.left,
                top: aktifRect.top - wadahRect.top,
                width: aktifRect.width,
                height: aktifRect.height,
            });
        };
        ukur();
        const wadah = tablistRef.current;
        const observer = typeof ResizeObserver !== 'undefined' && wadah ? new ResizeObserver(ukur) : null;
        if (wadah) observer?.observe(wadah);
        window.addEventListener('resize', ukur);
        return () => {
            observer?.disconnect();
            window.removeEventListener('resize', ukur);
        };
    }, [rumpunAktif]);

    useLayoutEffect(() => {
        if (prefersReducedMotion() || !rootRef.current) return;
        const section = rootRef.current.querySelector<HTMLElement>('#alur');
        const garis = rootRef.current.querySelector<HTMLElement>('[data-alur-progress]');
        if (!section || !garis) return;
        const ctx = gsap.context(() => {
            gsap.fromTo(
                garis,
                { scaleY: 0 },
                {
                    scaleY: 1,
                    ease: 'none',
                    transformOrigin: 'top center',
                    scrollTrigger: { trigger: section, start: 'top 75%', end: 'bottom 55%', scrub: true },
                },
            );
        }, section);
        refreshScrollTriggers();
        return () => ctx.revert();
    }, []);

    useEffect(() => {
        if (!minatDipilih) return;
        const sebelumnya = pemicuMinatRef.current;
        const dialog = dialogRef.current;
        tutupDialogRef.current?.focus();
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                setMinatDipilih(null);
                window.requestAnimationFrame(() => sebelumnya?.focus());
                return;
            }
            if (event.key !== 'Tab' || !dialog) return;
            const fokus = Array.from(
                dialog.querySelectorAll<HTMLElement>('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])'),
            );
            if (fokus.length === 0) return;
            const pertama = fokus[0];
            const terakhir = fokus[fokus.length - 1];
            if (event.shiftKey && document.activeElement === pertama) {
                event.preventDefault();
                terakhir.focus();
            } else if (!event.shiftKey && document.activeElement === terakhir) {
                event.preventDefault();
                pertama.focus();
            }
        };
        document.addEventListener('keydown', onKeyDown);
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', onKeyDown);
            document.body.style.overflow = overflow;
        };
    }, [minatDipilih]);

    useLayoutEffect(() => {
        if (prefersReducedMotion() || !rootRef.current) return;
        const ctx = gsap.context(() => {
            gsap.fromTo(
                '[data-hero]',
                { autoAlpha: 0, y: 18 },
                { autoAlpha: 1, y: 0, duration: 0.65, stagger: 0.08, ease: 'power2.out', clearProps: 'transform' },
            );
            gsap.utils.toArray<HTMLElement>('[data-reveal]').forEach((el) => {
                gsap.fromTo(
                    el,
                    { autoAlpha: 0, y: 22 },
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.6,
                        ease: 'power2.out',
                        clearProps: 'transform',
                        scrollTrigger: { trigger: el, start: 'top 85%', once: true },
                    },
                );
            });
            gsap.utils.toArray<HTMLElement>('[data-reveal-list]').forEach((list) => {
                gsap.fromTo(
                    list.children,
                    { autoAlpha: 0, y: 14 },
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.5,
                        stagger: 0.06,
                        ease: 'power2.out',
                        clearProps: 'transform',
                        scrollTrigger: { trigger: list, start: 'top 85%', once: true },
                    },
                );
            });
        }, rootRef);
        refreshScrollTriggers();
        return () => ctx.revert();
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

    const bukaDetail = (rumpun: RumpunPublik, minat: MinatPublik, pemicu: HTMLButtonElement) => {
        pemicuMinatRef.current = pemicu;
        setMinatDipilih({ rumpun, minat });
    };
    const tutupDetail = () => {
        const pemicu = pemicuMinatRef.current;
        setMinatDipilih(null);
        window.requestAnimationFrame(() => pemicu?.focus());
    };
    const pindahTab = (index: number) => {
        const tab = TAB_RUMPUN[(index + TAB_RUMPUN.length) % TAB_RUMPUN.length];
        setRumpunAktif(tab.kode);
        requestAnimationFrame(() => document.getElementById(`tab-minat-${tab.kode}`)?.focus());
    };
    const onTabKeyDown = (event: ReactKeyboardEvent<HTMLButtonElement>, index: number) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
            event.preventDefault();
            pindahTab(index + 1);
        } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
            event.preventDefault();
            pindahTab(index - 1);
        } else if (event.key === 'Home') {
            event.preventDefault();
            pindahTab(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            pindahTab(TAB_RUMPUN.length - 1);
        }
    };

    useLayoutEffect(() => {
        if (prefersReducedMotion() || berita.length === 0) return;
        const list = rootRef.current?.querySelector<HTMLElement>('[data-berita-list]');
        if (!list) return;
        const ctx = gsap.context(() => {
            gsap.fromTo(
                list.children,
                { autoAlpha: 0, y: 14 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.5,
                    stagger: 0.06,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: { trigger: list, start: 'top 85%', once: true },
                },
            );
        }, rootRef);
        refreshScrollTriggers();
        return () => ctx.revert();
    }, [berita.length]);

    useLayoutEffect(() => {
        if (prevRumpun.current === rumpunAktif) return;
        prevRumpun.current = rumpunAktif;
        if (prefersReducedMotion()) return;
        const cards = rootRef.current?.querySelectorAll<HTMLElement>('[data-rumpun-card]');
        if (!cards?.length) return;
        const tween = gsap.fromTo(
            cards,
            { autoAlpha: 0, y: 10 },
            { autoAlpha: 1, y: 0, duration: 0.35, stagger: 0.04, ease: 'power2.out', overwrite: true, clearProps: 'transform' },
        );
        return () => {
            tween.kill();
        };
    }, [rumpunAktif]);

    return (
        <div ref={rootRef} id="atas" className="bg-motif-light min-h-screen">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:rounded-lg"
            >
                Lewati ke konten utama
            </a>

            <header
                className={`sticky top-0 z-40 border-b border-black/10 bg-[var(--color-primary)] text-white transition-shadow duration-300 ${
                    headerTergulir ? 'shadow-[0_2px_8px_rgba(23,35,29,0.08)]' : 'shadow-none'
                }`}
            >
                <div className="mx-auto max-w-[1180px] px-4 md:px-6 lg:px-8">
                    <div className="flex min-h-16 flex-wrap items-center justify-between gap-2 py-1">
                        <Link to="/" className="text-white no-underline min-h-11 inline-flex items-center" aria-label="Platform Digital Perkaderan IMM UINSA Surabaya">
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
                        <p data-hero className="text-sm text-white/85 mb-2">IMM UINSA Surabaya</p>
                        <h1 data-hero className="text-3xl md:text-5xl font-bold leading-tight">Platform Digital Perkaderan IMM UINSA Surabaya</h1>
                        <p data-hero className="mt-4 text-base md:text-lg text-white/90 max-w-2xl leading-relaxed">
                            Perjalanan berjenjang yang tercatat dan terukur: dari melengkapi biodata, mengerjakan Tes Minat, memilih tepat 1 minat dari 4 rumpun, pendampingan bersama Fasilitator, rujukan kepada Mentor, hingga asesmen awal dan akhir serta tinjauan akhir siklus.
                        </p>
                        <div data-hero className="mt-6 flex flex-col sm:flex-row gap-3">
                            <Link to="/daftar" className="btn bg-white text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] no-underline">
                                Daftar sebagai Kader
                            </Link>
                            <a href="#alur" className="btn border border-white/70 text-white hover:bg-white/10 no-underline">
                                Pelajari Alur
                            </a>
                        </div>
                    </div>
                    <div data-hero className="lg:col-span-2 rounded-2xl border border-white/20 bg-[var(--color-primary-hover)] p-5">
                        <p className="text-sm font-semibold text-white/90">Cakupan program</p>
                        <dl className="mt-3 grid grid-cols-2 gap-x-5 gap-y-4">
                            {[
                                ['4', 'Rumpun minat'],
                                [String(TOTAL_MINAT_PUBLIK), 'Minat pengembangan'],
                                ['8', 'Tahap alur pendampingan'],
                                [String(BATAS_BERITA), 'Berita terbaru'],
                            ].map(([angka, label]) => (
                                <div key={label} className="border-t border-white/20 pt-2 flex flex-col">
                                    <dt className="text-sm text-white/80 order-2 mt-1">{label}</dt>
                                    <dd className="text-3xl font-bold order-1">
                                        <AngkaHitung nilai={Number(angka)} />
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </div>
            </section>

            <main id="konten">
                <section id="tentang" className="snap-section flex items-center pt-[var(--header-h,64px)] pb-8 md:pb-12">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div data-reveal className="lg:col-span-5">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">Tentang program</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">Pengembangan kader yang tercatat dan terarah</h2>
                            <p className="muted mt-3 text-base leading-relaxed">
                                Sistem ini memformalkan proses perkaderan tanpa mengubah jejaring manusia yang sudah ada: Kader, Fasilitator, dan Mentor. Setiap kader memiliki arah pengembangan yang jelas, tercatat, dan dapat dievaluasi bersama.
                            </p>
                        </div>
                        <div className="lg:col-span-7">
                            <ul data-reveal-list className="space-y-0">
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
                        <div data-reveal className="max-w-3xl">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">Katalog minat</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">4 Rumpun, {TOTAL_MINAT_PUBLIK} Minat Pengembangan</h2>
                            <p className="muted mt-3 text-base">
                                Setiap minat memiliki kompetensi target yang menjadi dasar pendampingan dan asesmen diri. Pilih minat yang paling sesuai dengan tujuan pengembangan Anda.
                            </p>
                        </div>
                        <div data-reveal>
                            <div ref={tablistRef} className="relative inline-flex max-w-full flex-wrap gap-2 rounded-xl bg-[var(--color-surface-muted)] p-1" role="tablist" aria-label="Saring minat berdasarkan rumpun">
                                <span
                                    aria-hidden="true"
                                    className="pointer-events-none absolute left-0 top-0 rounded-lg bg-[var(--color-primary)] shadow-sm transition-all duration-300 ease-out"
                                    style={{
                                        transform: `translate(${indikatorTab.left}px, ${indikatorTab.top}px)`,
                                        width: indikatorTab.width,
                                        height: indikatorTab.height,
                                    }}
                                />
                                {TAB_RUMPUN.map((tab, index) => {
                                    const aktif = rumpunAktif === tab.kode;
                                    return (
                                        <button
                                            key={tab.kode}
                                            id={`tab-minat-${tab.kode}`}
                                            type="button"
                                            role="tab"
                                            aria-selected={aktif}
                                            aria-controls="panel-minat"
                                            tabIndex={aktif ? 0 : -1}
                                            onClick={() => setRumpunAktif(tab.kode)}
                                            onKeyDown={(event) => onTabKeyDown(event, index)}
                                            className={`relative z-10 min-h-11 rounded-lg px-3 text-sm font-semibold transition-colors ${aktif ? 'text-white' : 'text-[var(--color-text)] hover:text-[var(--color-primary)]'}`}
                                        >
                                            {tab.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                        <p className="muted" role="status" aria-live="polite">
                            {rumpunAktif === 'semua'
                                ? `Menampilkan semua ${TOTAL_MINAT_PUBLIK} minat.`
                                : `Menampilkan ${totalMinatTampil} minat ${RUMPUN_PUBLIK.find((rumpun) => rumpun.kode === rumpunAktif)?.label ?? ''} dari ${TOTAL_MINAT_PUBLIK} minat.`}
                        </p>
                        <div
                            id="panel-minat"
                            role="tabpanel"
                            aria-labelledby={`tab-minat-${rumpunAktif}`}
                            data-reveal
                            className={`grid grid-cols-1 gap-4 ${rumpunTampil.length === 1 ? 'md:max-w-3xl' : 'sm:grid-cols-2 lg:grid-cols-4'}`}
                        >
                            {rumpunTampil.map((rumpun) => (
                                <div key={rumpun.kode} data-rumpun-card className="card space-y-3 p-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-lg font-bold">{rumpun.label}</h3>
                                        <span className={`badge rumpun-${rumpun.kode}`}>{rumpun.minat.length} minat</span>
                                    </div>
                                    <ul className="space-y-1.5">
                                        {rumpun.minat.map((m) => (
                                            <li key={m.nama} data-testid="minat-item" className="border-t border-[var(--color-border)] pt-2 first:border-t-0 first:pt-0">
                                                <button
                                                    type="button"
                                                    aria-haspopup="dialog"
                                                    onClick={(event) => bukaDetail(rumpun, m, event.currentTarget)}
                                                    className="block min-h-11 w-full text-left hover:text-[var(--color-primary)]"
                                                >
                                                    <span className="block font-semibold text-sm">{m.nama}</span>
                                                    <span className={`muted mt-0.5 ${rumpunTampil.length > 1 ? 'line-clamp-1' : 'block'}`}>{m.deskripsi}</span>
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                <section id="alur" className="snap-section flex items-center pt-[calc(var(--header-h,64px)+1.5rem)] pb-16 md:pb-20">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div data-reveal className="self-start lg:sticky lg:top-28 lg:col-span-4">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">Alur pendampingan</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">Delapan langkah dari pendaftaran hingga tinjauan akhir</h2>
                            <p className="muted mt-3">Setiap tahap tercatat di platform agar kader dan Fasilitator mengetahui langkah berikutnya.</p>
                        </div>
                        <div className="relative lg:col-span-8">
                            <span aria-hidden="true" className="absolute bottom-5 left-[15px] top-5 w-0.5 -translate-x-1/2 rounded-full bg-[var(--color-border)]" />
                            <span data-alur-progress aria-hidden="true" className="absolute bottom-5 left-[15px] top-5 w-0.5 origin-top -translate-x-1/2 rounded-full bg-[var(--color-primary)]" />
                            <ol data-reveal-list className="space-y-3">
                                {ALUR.map((langkah, idx) => (
                                    <li key={langkah.judul} className="relative pl-9">
                                        <span
                                            aria-hidden="true"
                                            className="absolute left-[15px] top-5 z-10 grid h-4 w-4 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full border-2 border-[var(--color-primary)] bg-white shadow-[0_0_0_3px_var(--color-bg)]"
                                        >
                                            <span className="h-1.5 w-1.5 rounded-full bg-[var(--color-primary)]" />
                                        </span>
                                        <div className="rounded-xl border border-[#7a1c24]/10 bg-white p-3 shadow-[0_1px_2px_rgba(23,35,29,0.04)] sm:p-4">
                                            <div className="grid grid-cols-[auto_1fr] gap-3">
                                                <span className="text-2xl font-bold leading-none text-[var(--color-primary)] pt-0.5" aria-hidden="true">
                                                    {String(idx + 1).padStart(2, '0')}
                                                </span>
                                                <div>
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <h3 className="font-bold text-lg">{langkah.judul}</h3>
                                                        <span className="rounded-full bg-[var(--color-primary-soft)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-primary)]">
                                                            {langkah.kategori}
                                                        </span>
                                                    </div>
                                                    <p className="muted mt-1">{langkah.teks}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </div>
                </section>

                <section id="berita" className="snap-section flex flex-col justify-center pt-[var(--header-h,64px)] pb-6 md:pb-8 bg-[var(--color-bg-milk)] border-y border-[var(--color-border)]">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8">
                        <div data-reveal className="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                            <div className="max-w-3xl">
                                <p className="text-sm font-semibold text-[var(--color-primary)]">Berita</p>
                                <h2 className="text-2xl md:text-3xl font-bold mt-1">Berita terbaru dari IMM UINSA Surabaya</h2>
                                <p className="muted mt-3">Kabar kegiatan dan tulisan terbaru dari situs resmi IMM UIN Sunan Ampel Surabaya.</p>
                            </div>
                            <a href={SITUS_IMM} target="_blank" rel="noopener noreferrer" className="btn btn-secondary shrink-0 w-fit">
                                Kunjungi situs IMM UINSA Surabaya
                            </a>
                        </div>
                        <div className="mt-6">
                            {memuatBerita ? (
                                <div role="status" aria-live="polite" className="space-y-4">
                                    <p className="muted">Memuat berita terbaru dari situs IMM UINSA Surabaya...</p>
                                    <div aria-hidden="true" className="grid animate-pulse grid-cols-1 gap-x-5 gap-y-6 motion-reduce:animate-none sm:grid-cols-2 lg:grid-cols-4">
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
                                    <p>Berita terbaru belum dapat dimuat dari situs IMM UINSA Surabaya.</p>
                                    <a href={SITUS_IMM} target="_blank" rel="noopener noreferrer">
                                        Buka situs resmi IMM UINSA Surabaya
                                    </a>
                                </div>
                            ) : berita.length === 0 ? (
                                <div className="alert alert-info space-y-2" role="status">
                                    <p>Belum ada berita terbaru yang dapat ditampilkan.</p>
                                    <a href={SITUS_IMM} target="_blank" rel="noopener noreferrer">
                                        Buka situs resmi IMM UINSA Surabaya
                                    </a>
                                </div>
                            ) : (
                                <ul data-berita-list className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-5 gap-y-6">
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

                <section id="faq" className="snap-section flex items-center pt-[var(--header-h,64px)] pb-8 md:pb-12">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div data-reveal className="lg:col-span-4">
                            <p className="text-sm font-semibold text-[var(--color-primary)]">FAQ</p>
                            <h2 className="text-2xl md:text-3xl font-bold mt-1">Pertanyaan yang sering diajukan</h2>
                            <p className="muted mt-3">Ringkasan hal praktis sebelum mendaftar sebagai Kader.</p>
                        </div>
                        <div data-reveal-list className="lg:col-span-8 border-t border-[var(--color-border)]">
                            {FAQ.map((item, idx) => {
                                const terbuka = faqTerbuka === idx;
                                return (
                                    <div key={item.tanya} className="border-b border-[var(--color-border)]">
                                        <h3>
                                            <button
                                                type="button"
                                                id={`faq-tombol-${idx}`}
                                                aria-expanded={terbuka}
                                                aria-controls={`faq-panel-${idx}`}
                                                onClick={() => setFaqTerbuka(terbuka ? null : idx)}
                                                className="flex min-h-11 w-full items-center justify-between gap-4 py-3 text-left font-semibold hover:text-[var(--color-primary)]"
                                            >
                                                <span>{item.tanya}</span>
                                                <ChevronDown
                                                    size={18}
                                                    aria-hidden="true"
                                                    className={`shrink-0 text-[var(--color-primary)] transition-transform duration-200 ${terbuka ? 'rotate-180' : ''}`}
                                                />
                                            </button>
                                        </h3>
                                        {terbuka && (
                                            <div id={`faq-panel-${idx}`} role="region" aria-labelledby={`faq-tombol-${idx}`} className="pb-4 pr-8">
                                                <p className="muted leading-relaxed">{item.jawaban}</p>
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </section>

            </main>

            <div className="snap-section flex flex-col pt-[var(--header-h,64px)]">
                <section className="flex flex-1 items-center py-4 md:py-6">
                    <div className="mx-auto w-full max-w-[1180px] px-4 md:px-6 lg:px-8">
                        <div data-reveal className="rounded-2xl bg-[var(--color-primary)] text-white p-5 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                            <div>
                                <h2 className="text-2xl md:text-3xl font-bold">Mulai pengembangan diri sebagai Kader</h2>
                                <p className="text-white/85 mt-2 max-w-2xl">Daftar sebagai Kader, kerjakan Tes Minat, pilih minat yang ingin kamu kembangkan, dan mulai pendampingan bersama Fasilitator.</p>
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

                <footer className="relative overflow-hidden bg-[var(--color-primary)] text-white border-t border-white/15">
                    <img
                        src="/images/logo-imm-uinsa.png"
                        alt=""
                        aria-hidden="true"
                        width={250}
                        height={125}
                        loading="lazy"
                        className="pointer-events-none absolute -bottom-4 -right-3 w-44 select-none opacity-[0.04] md:w-64"
                    />
                    <div className="relative z-10 mx-auto max-w-[1180px] px-4 md:px-6 lg:px-8 py-5 md:py-6">
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8">
                            <div className="lg:col-span-4">
                                <p className="text-base font-bold text-white">Platform Digital Perkaderan</p>
                                <p className="text-base font-semibold text-white">IMM UINSA Surabaya</p>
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
                                        ['#faq', 'FAQ'],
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
                                            Instagram IMM UINSA Surabaya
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
                                            Saluran WhatsApp IMM UINSA
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div className="mt-4 pt-4 border-t border-white/20 text-sm">
                            <p className="text-white/75">© {new Date().getFullYear()} Platform Digital Perkaderan IMM UINSA Surabaya.</p>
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

            {minatDipilih && (
                <div
                    className="fixed inset-0 z-[60] flex items-end justify-center bg-black/50 p-0 md:items-center md:p-6"
                    data-lenis-prevent
                    onMouseDown={(event) => {
                        if (event.target === event.currentTarget) tutupDetail();
                    }}
                >
                    <div
                        ref={dialogRef}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="judul-detail-minat"
                        className="max-h-[85svh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white p-5 shadow-lg md:rounded-2xl md:p-6"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <span className={`badge rumpun-${minatDipilih.rumpun.kode}`}>{minatDipilih.rumpun.label}</span>
                                <h2 id="judul-detail-minat" className="mt-2 text-xl font-bold">{minatDipilih.minat.nama}</h2>
                            </div>
                            <button
                                ref={tutupDialogRef}
                                type="button"
                                onClick={tutupDetail}
                                aria-label="Tutup detail minat"
                                className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[var(--color-text-muted)] hover:bg-[var(--color-surface-muted)] hover:text-[var(--color-primary)]"
                            >
                                <X size={20} aria-hidden="true" />
                            </button>
                        </div>
                        <p className="muted mt-2">{minatDipilih.minat.deskripsi}</p>
                        <h3 className="mt-4 font-bold">Kompetensi target</h3>
                        <ul className="mt-2 list-disc space-y-1.5 pl-5 text-sm">
                            {minatDipilih.minat.kompetensi.map((kompetensi) => (
                                <li key={kompetensi}>{kompetensi}</li>
                            ))}
                        </ul>
                        <p className="muted mt-4 text-sm">
                            Kompetensi ini menjadi dasar asesmen awal dan akhir siklus pendampingan bersama Fasilitator dan rujukan kepada Mentor.
                        </p>
                        <div className="mt-5 flex flex-col gap-2 sm:flex-row">
                            <Link to="/daftar" className="btn btn-primary justify-center" onClick={tutupDetail}>
                                Daftar dan pilih minat ini
                            </Link>
                            <button type="button" className="btn btn-secondary justify-center" onClick={tutupDetail}>
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
