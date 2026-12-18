import { statusIcon, statusLabel, statusVariant } from '../lib/labels';

export function StatusBadge({ status }: { status: string }) {
    return (
        <span className={`badge badge-${statusVariant(status)}`}>
            <span aria-hidden="true">{statusIcon(status)}</span> {statusLabel(status)}
        </span>
    );
}
