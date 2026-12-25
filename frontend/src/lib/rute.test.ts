import { describe, expect, it } from 'vitest';
import { ruteDiizinkanKader, ruteKader } from './rute';
import type { User } from './types';

function kader(patch: Partial<User> = {}): User {
    return {
        id: 'kader-1',
        name: 'Kader Uji',
        username: 'kader',
        email: 'kader@test.id',
        role: 'kader',
        status: 'aktif',
        must_change_password: false,
        onboarding_selesai: false,
        tes_minat_selesai: false,
        profil: null,
        ...patch,
    };
}

describe('rute tahapan onboarding Kader', () => {
    it('mengarahkan ke lengkapi biodata bila profil belum ada', () => {
        const user = kader();
        expect(ruteKader(user)).toBe('/lengkapi-biodata');
        expect(ruteDiizinkanKader(user, '/lengkapi-biodata')).toBe(true);
        expect(ruteDiizinkanKader(user, '/dasbor')).toBe(false);
        expect(ruteDiizinkanKader(user, '/onboarding/tes-minat')).toBe(false);
    });

    it('mengarahkan ke Tes Minat setelah biodata lengkap', () => {
        const user = kader({ profil: { nim: '12345' } });
        expect(ruteKader(user)).toBe('/onboarding/tes-minat');
        expect(ruteDiizinkanKader(user, '/onboarding/tes-minat')).toBe(true);
        expect(ruteDiizinkanKader(user, '/onboarding')).toBe(false);
        expect(ruteDiizinkanKader(user, '/onboarding/tes-minat/hasil')).toBe(false);
        expect(ruteDiizinkanKader(user, '/dasbor')).toBe(false);
    });

    it('mengarahkan ke Orientasi Minat setelah Tes Minat selesai', () => {
        const user = kader({ profil: { nim: '12345' }, tes_minat_selesai: true });
        expect(ruteKader(user)).toBe('/onboarding');
        for (const path of ['/lengkapi-biodata', '/onboarding', '/onboarding/tes-minat', '/onboarding/tes-minat/hasil']) {
            expect(ruteDiizinkanKader(user, path)).toBe(true);
        }
        expect(ruteDiizinkanKader(user, '/dasbor')).toBe(false);
        expect(ruteDiizinkanKader(user, '/pendampingan')).toBe(false);
    });

    it('membuka semua rute setelah onboarding selesai, termasuk Kader lama tanpa Tes Minat', () => {
        const user = kader({ profil: { nim: '12345' }, tes_minat_selesai: false, onboarding_selesai: true });
        expect(ruteKader(user)).toBeNull();
        expect(ruteDiizinkanKader(user, '/dasbor')).toBe(true);
        expect(ruteDiizinkanKader(user, '/onboarding')).toBe(true);
        expect(ruteKader({ ...user, role: 'fasilitator' })).toBeNull();
    });
});
