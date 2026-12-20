import { describe, expect, it } from 'vitest';
import { formatBulan, formatTanggal, formatWaktu, tambahHari } from './format';
import { statusLabel, statusVariant } from './labels';

describe('format tanggal WIB', () => {
    it('memformat tanggal dan waktu dalam WIB', () => {
        expect(formatTanggal('2026-12-18')).toBe('18 Des 2026');
        expect(formatWaktu('2026-12-18T07:30:00Z')).toBe('18 Des 2026 14:30 WIB');
        expect(formatTanggal(null)).toBe('-');
    });

    it('memformat bulan untuk indikator BO-003', () => {
        expect(formatBulan('2026-12')).toBe('Des 2026');
        expect(formatBulan('tidak-valid')).toBe('tidak-valid');
        expect(tambahHari('2026-12-31', 1)).toBe('2027-01-01');
    });
});

describe('label status', () => {
    it('mengikuti peta label UI', () => {
        expect(statusLabel('menunggu')).toBe('Menunggu respons');
        expect(statusLabel('belum_terhubung')).toBe('Belum terhubung');
        expect(statusLabel('ditolak')).toBe('Ditolak');
        expect(statusLabel('diberikan')).toBe('Diberikan');
        expect(statusLabel('dikumpulkan')).toBe('Dikumpulkan');
        expect(statusLabel('revisi')).toBe('Perlu revisi');
        expect(statusVariant('aktif')).toBe('success');
        expect(statusVariant('diterima')).toBe('success');
        expect(statusVariant('dikumpulkan')).toBe('info');
    });
});
