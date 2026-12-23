import { useQuery } from '@tanstack/react-query';
import { LogOut } from 'lucide-react';
import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api } from '../lib/api';
import { PERAN_LABEL, RUMPUN_LABEL } from '../lib/labels';

export default function ProfilPage() {
    const { user, logout } = useAuth();
    const navigate = useNavigate();
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [form, setForm] = useState({ current_password: '', password: '', password_confirmation: '' });
    const { data: minatKader } = useQuery({
        queryKey: ['kader-minat'],
        enabled: user?.role === 'kader' && Boolean(user.onboarding_selesai),
        queryFn: async () => {
            const res = await api.get('/pendampingan', { params: { per_page: 100 } });
            const map = new Map<string, { id: string; nama: string; rumpun: string; rumpun_label: string }>();
            for (const p of res.data.data as Array<{ kader_minat?: Array<{ minat: { id: string; nama: string; rumpun: string; rumpun_label: string } }> }>) {
                for (const km of p.kader_minat ?? []) {
                    if (km.minat) map.set(km.minat.id, km.minat);
                }
            }
            return [...map.values()];
        },
    });
    if (!user) return null;

    const gantiSandi = async (e: React.FormEvent) => {
        e.preventDefault();
        setPesan('');
        setError('');
        try {
            await api.post('/change-password', form);
            setForm({ current_password: '', password: '', password_confirmation: '' });
            setPesan('Password berhasil diperbarui.');
        } catch (err) {
            const data = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })?.response?.data;
            setError(data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message || 'Gagal memperbarui password.');
        }
    };

    const keluar = async () => {
        await logout();
        navigate('/masuk', { replace: true });
    };

    return (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div className="card space-y-3">
                <h2 className="text-2xl font-bold">Profil</h2>
                <dl className="text-sm space-y-2">
                    <div><dt className="muted">Nama</dt><dd className="font-semibold">{user.name}</dd></div>
                    <div><dt className="muted">Username</dt><dd>{user.username}</dd></div>
                    <div><dt className="muted">Email</dt><dd>{user.email ?? '-'}</dd></div>
                    <div><dt className="muted">Peran</dt><dd>{PERAN_LABEL[user.role]}</dd></div>
                    <div><dt className="muted">Status akun</dt><dd><StatusBadge status={user.status} /></dd></div>
                    {user.role === 'kader' && user.profil && (
                        <>
                            <div><dt className="muted">NIM</dt><dd>{user.profil.nim}</dd></div>
                            <div><dt className="muted">Angkatan</dt><dd>{user.profil.angkatan}</dd></div>
                            <div><dt className="muted">WhatsApp</dt><dd>{user.profil.whatsapp}</dd></div>
                            <div><dt className="muted">Status rujukan</dt><dd>{user.profil.siap_rujukan ? 'Siap rujukan' : 'Belum siap rujukan'}</dd></div>
                        </>
                    )}
                </dl>
                {user.role === 'kader' && (
                    <div>
                        <div className="flex items-center justify-between gap-2 mb-1">
                            <h3 className="font-semibold text-sm">Minat &amp; rumpun</h3>
                            <Link to="/lengkapi-biodata" className="btn btn-secondary btn-sm">Ubah biodata</Link>
                        </div>
                        {!minatKader || minatKader.length === 0 ? (
                            <p className="muted">Belum memilih minat.</p>
                        ) : (
                            <ul className="space-y-1 text-sm">
                                {minatKader.map((m) => (
                                    <li key={m.id}>{m.nama} <span className={`badge rumpun-${m.rumpun}`}>{m.rumpun_label}</span></li>
                                ))}
                            </ul>
                        )}
                    </div>
                )}
                {user.role === 'fasilitator' && user.profil && (
                    <div>
                        <p className="text-sm"><strong>Kapasitas:</strong> {user.profil.kapasitas}</p>
                        <p className="text-sm"><strong>Beban Kader aktif:</strong> {user.profil.beban_aktif ?? 0}/{user.profil.kapasitas}</p>
                        <p className="text-sm"><strong>Cakupan rumpun:</strong></p>
                        <div className="flex flex-wrap gap-1 mt-1">
                            {(user.profil.rumpun ?? []).map((r: string) => (
                                <span key={r} className={`badge rumpun-${r}`}>{RUMPUN_LABEL[r] ?? r}</span>
                            ))}
                        </div>
                        <p className="muted text-sm mt-1">Fasilitator ditawarkan kepada Kader yang rumpun minatnya termasuk dalam cakupan rumpun ini.</p>
                    </div>
                )}
                {user.role === 'mentor' && user.profil && (
                    <div className="text-sm space-y-1">
                        <p className="font-semibold">Minat keahlian</p>
                        <ul className="space-y-1">
                            {(user.profil.minat_keahlian ?? []).map((m: { id: string; nama: string; rumpun: string; rumpun_label: string }) => (
                                <li key={m.id}>{m.nama} <span className={`badge rumpun-${m.rumpun}`}>{m.rumpun_label}</span></li>
                            ))}
                        </ul>
                        {user.profil.jabatan_organisasi && <p><strong>Jabatan/organisasi:</strong> {user.profil.jabatan_organisasi}</p>}
                        {user.profil.biografi && <p><strong>Biografi:</strong> {user.profil.biografi}</p>}
                        {user.profil.contact_email && <p><strong>Kontak email:</strong> {user.profil.contact_email}</p>}
                        {user.profil.contact_whatsapp && <p><strong>Kontak WhatsApp:</strong> {user.profil.contact_whatsapp}</p>}
                    </div>
                )}
                <button type="button" className="btn btn-danger btn-sm" onClick={keluar}>
                    <LogOut size={16} aria-hidden="true" /> Logout
                </button>
            </div>
            <div className="card">
                <h2 className="section-title mb-1">Ganti Password</h2>
                <p className="muted mb-3">Reset password melalui Admin.</p>
                {pesan && <Alert variant="success">{pesan}</Alert>}
                {error && <Alert variant="danger">{error}</Alert>}
                <form onSubmit={gantiSandi} className="space-y-3 mt-2">
                    <div>
                        <label htmlFor="current_password" className="label">Password saat ini</label>
                        <input id="current_password" type="password" autoComplete="current-password" required className="input" value={form.current_password} onChange={(e) => setForm({ ...form, current_password: e.target.value })} />
                    </div>
                    <div>
                        <label htmlFor="password" className="label">Password baru</label>
                        <input id="password" type="password" autoComplete="new-password" required className="input" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
                        <p className="field-hint">8–72 karakter, memuat huruf dan angka.</p>
                    </div>
                    <div>
                        <label htmlFor="password_confirmation" className="label">Konfirmasi password baru</label>
                        <input id="password_confirmation" type="password" autoComplete="new-password" required className="input" value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
                    </div>
                    <button type="submit" className="btn btn-primary">Simpan password</button>
                </form>
            </div>
        </div>
    );
}
