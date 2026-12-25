import type { User } from './types';

export function ruteKader(user: User | null): string | null {
    if (!user || user.role !== 'kader') return null;
    if (!user.profil) return '/lengkapi-biodata';
    if (!user.onboarding_selesai) {
        return user.tes_minat_selesai ? '/onboarding' : '/onboarding/tes-minat';
    }
    return null;
}

export function ruteDiizinkanKader(user: User, path: string): boolean {
    if (user.role !== 'kader') return true;
    if (!user.profil) return path === '/lengkapi-biodata';
    if (!user.onboarding_selesai) {
        if (user.tes_minat_selesai) {
            return ['/lengkapi-biodata', '/onboarding', '/onboarding/tes-minat', '/onboarding/tes-minat/hasil'].includes(path);
        }
        return ['/lengkapi-biodata', '/onboarding/tes-minat'].includes(path);
    }
    return true;
}
