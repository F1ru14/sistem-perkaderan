import { describe, expect, it } from 'vitest';
import { formatBulan, formatTanggal, formatWaktu } from './format';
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
    });
});

describe('label status', () => {
    it('mengikuti peta label UI', () => {
        expect(statusLabel('menunggu')).toBe('Menunggu respons');
        expect(statusLabel('belum_terhubung')).toBe('Belum terhubung');
        expect(statusLabel('ditolak')).toBe('Ditolak');
        expect(statusLabel('tidak_tercapai')).toBe('Belum tercapai');
        expect(statusVariant('aktif')).toBe('success');
        expect(statusVariant('diterima')).toBe('info');
    });
});
