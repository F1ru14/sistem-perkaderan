import { RUMPUN_LABEL } from '../lib/labels';

export function RumpunBadge({ rumpun }: { rumpun: string }) {
    return <span className={`badge rumpun-${rumpun}`}>{RUMPUN_LABEL[rumpun] ?? rumpun}</span>;
}
