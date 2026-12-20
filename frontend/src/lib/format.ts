const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function wibParts(value: string | Date): { d: number; m: number; y: number; hh: string; mm: string } {
    const date = typeof value === 'string' ? new Date(value) : value;
    const fmt = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
    const parts = fmt.formatToParts(date);
    const get = (type: string) => parts.find((p) => p.type === type)?.value ?? '01';
    return {
        d: Number(get('day')),
        m: Number(get('month')),
        y: Number(get('year')),
        hh: get('hour'),
        mm: get('minute'),
    };
}

export function formatTanggal(value: string | null | undefined): string {
    if (!value) return '-';
    const date = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00+07:00`) : new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    const p = wibParts(date);
    return `${String(p.d).padStart(2, '0')} ${BULAN[p.m - 1]} ${p.y}`;
}

export function formatWaktu(value: string | null | undefined): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    const p = wibParts(date);
    return `${String(p.d).padStart(2, '0')} ${BULAN[p.m - 1]} ${p.y} ${p.hh}:${p.mm} WIB`;
}

export function hariIniWib(): string {
    const p = wibParts(new Date());
    return `${p.y}-${String(p.m).padStart(2, '0')}-${String(p.d).padStart(2, '0')}`;
}

export function formatBulan(value: string): string {
    const [y, m] = value.split('-');
    const idx = Number(m) - 1;
    if (Number.isNaN(idx) || !BULAN[idx]) return value;
    return `${BULAN[idx]} ${y}`;
}

export function tambahHari(tanggal: string, jumlah: number): string {
    const date = new Date(`${tanggal}T00:00:00Z`);
    if (Number.isNaN(date.getTime())) return tanggal;
    date.setUTCDate(date.getUTCDate() + jumlah);
    return date.toISOString().slice(0, 10);
}
