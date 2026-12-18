import type { ReactNode } from 'react';

export function Alert({ variant = 'info', children }: { variant?: 'success' | 'danger' | 'warning' | 'info'; children: ReactNode }) {
    return (
        <div className={`alert alert-${variant}`} role={variant === 'danger' ? 'alert' : 'status'}>
            {children}
        </div>
    );
}

export function ErrorList({ errors }: { errors: Record<string, string> }) {
    const daftar = Object.entries(errors);
    if (daftar.length === 0) return null;
    return (
        <Alert variant="danger">
            <p className="font-semibold mb-1">Periksa kembali isian Anda:</p>
            <ul className="list-disc pl-5 space-y-0.5">
                {daftar.map(([key, msg]) => (
                    <li key={key}>{msg}</li>
                ))}
            </ul>
        </Alert>
    );
}

export function FieldError({ message }: { message?: string }) {
    if (!message) return null;
    return <p className="field-error">{message}</p>;
}
