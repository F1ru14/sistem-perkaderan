import type { PaginationMeta } from '../lib/types';

export function Pagination({ meta, onPage }: { meta: PaginationMeta; onPage: (page: number) => void }) {
    if (meta.last_page <= 1) return null;
    return (
        <div className="flex items-center justify-between gap-3 mt-4">
            <button type="button" className="btn btn-secondary btn-sm" disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>
                Sebelumnya
            </button>
            <span className="muted">
                Halaman {meta.current_page} dari {meta.last_page} ({meta.total} data)
            </span>
            <button type="button" className="btn btn-secondary btn-sm" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>
                Berikutnya
            </button>
        </div>
    );
}
