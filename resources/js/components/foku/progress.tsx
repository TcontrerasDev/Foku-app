import { cn } from '@/lib/utils';

export type FokuProgressTone = 'brand' | 'green' | 'blue' | 'gold';

const toneClasses: Record<FokuProgressTone, string> = {
    brand: 'bg-brand',
    green: 'bg-green',
    blue: 'bg-blue',
    gold: 'bg-gold',
};

type FokuProgressProps = {
    value: number;
    label?: string;
    showLabel?: boolean;
    tone?: FokuProgressTone;
    className?: string;
    'aria-label'?: string;
};

export function FokuProgress({
    value,
    label,
    showLabel = true,
    tone,
    className,
    'aria-label': ariaLabel,
}: FokuProgressProps) {
    const clamped = Math.min(100, Math.max(0, value));
    const width = clamped === 0 ? '2px' : `${clamped}%`;
    const resolvedTone = tone ?? (clamped >= 100 ? 'green' : 'brand');

    return (
        <div className={cn('flex w-full flex-col gap-[7px]', className)}>
            {showLabel && (
                <span className="text-meta leading-[19px] font-semibold text-sub">
                    {label ?? `${clamped}%`}
                </span>
            )}
            <div
                role="progressbar"
                aria-valuenow={clamped}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-label={ariaLabel ?? label ?? 'Progreso'}
                className="h-[6px] w-full overflow-hidden rounded-[9px] bg-track"
            >
                <div
                    className={cn(
                        'h-full rounded-[9px]',
                        toneClasses[resolvedTone],
                    )}
                    style={{ width }}
                />
            </div>
        </div>
    );
}
