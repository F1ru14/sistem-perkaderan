export function Loading({ teks = 'Memuat…' }: { teks?: string }) {
    return (
        <div className="card text-center py-8" role="status" aria-live="polite">
            <p className="muted">{teks}</p>
        </div>
    );
}

export function EmptyState({ judul, teks, aksi }: { judul: string; teks?: string; aksi?: React.ReactNode }) {
    return (
        <div className="card text-center py-8">
            <h3 className="section-title mb-1">{judul}</h3>
            {teks && <p className="muted mb-3">{teks}</p>}
            {aksi}
        </div>
    );
}

export function PageHeader({ judul, teks, aksi }: { judul: string; teks?: string; aksi?: React.ReactNode }) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 className="text-2xl font-bold">{judul}</h2>
                {teks && <p className="muted mt-1">{teks}</p>}
            </div>
            {aksi && <div className="flex flex-wrap gap-2">{aksi}</div>}
        </div>
    );
}
