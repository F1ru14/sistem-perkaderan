import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { RumpunBadge } from './RumpunBadge';
import { StatusBadge } from './StatusBadge';

describe('lencana status dan rumpun', () => {
    it('menampilkan teks status dan ikon', () => {
        render(<StatusBadge status="menunggu" />);
        expect(screen.getByText(/Menunggu respons/)).toBeInTheDocument();
    });

    it('menampilkan label rumpun', () => {
        render(<RumpunBadge rumpun="pengabdi_persyarikatan" />);
        expect(screen.getByText('Pengabdi Persyarikatan')).toBeInTheDocument();
    });
});
