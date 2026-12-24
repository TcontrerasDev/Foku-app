import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuCalendarIcon, FokuLayersIcon, FokuMoreIcon } from './icons';
import { FokuProgress } from './progress';

export type FokuProjectTone = 'brand' | 'blue' | 'gold';

const toneClasses: Record<
    FokuProjectTone,
    { tile: string; progress: FokuProjectTone }
> = {
    brand: {
        tile: 'bg-violet text-accent-strong',
        progress: 'brand',
    },
    blue: {
        tile: 'bg-sky text-blue',
        progress: 'blue',
    },
    gold: {
        tile: 'bg-cream text-orange',
        progress: 'gold',
    },
};

type FokuProjectCardProps = {
    name: string;
    completedTasks: number;
    totalTasks: number;
    dueDate: string;
    progress: number;
    tone?: FokuProjectTone;
    icon?: ReactNode;
    onMore?: () => void;
    className?: string;
};

export function FokuProjectCard({
    name,
    completedTasks,
    totalTasks,
    dueDate,
    progress,
    tone = 'brand',
    icon,
    onMore,
    className,
}: FokuProjectCardProps) {
    const percentage = Math.round(Math.min(100, Math.max(0, progress)));
    const taskNoun = totalTasks === 1 ? 'tarea' : 'tareas';

    return (
        <article
            className={cn(
                'flex w-[378px] max-w-full flex-col gap-[13px] rounded-[15px] border border-line bg-paper px-[18px] py-[17px] shadow-card',
                className,
            )}
        >
            <div className="flex w-full items-center gap-3">
                <span
                    className={cn(
                        'flex size-[38px] shrink-0 items-center justify-center rounded-[10px]',
                        toneClasses[tone].tile,
                    )}
                    aria-hidden="true"
                >
                    {icon ?? <FokuLayersIcon className="size-[20.9px]" />}
                </span>
                <div className="flex min-w-0 flex-1 flex-col gap-px">
                    <h3 className="truncate text-[16px] leading-[23px] font-bold tracking-[-0.01em] text-ink">
                        {name}
                    </h3>
                    <p className="truncate text-[13px] leading-[19px] font-medium text-sub">
                        {completedTasks} de {totalTasks} {taskNoun}
                    </p>
                </div>
                <button
                    type="button"
                    aria-label={`Acciones de ${name}`}
                    onClick={onMore}
                    className="flex size-[18px] shrink-0 items-center justify-center rounded-sm text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:text-accent-strong"
                >
                    <FokuMoreIcon className="size-[18px]" />
                </button>
            </div>

            <div className="flex h-5 w-full items-center gap-2">
                <FokuCalendarIcon className="size-[15px] shrink-0 text-sub" />
                <span className="min-w-0 flex-1 truncate text-[13px] leading-[19px] font-medium text-sub">
                    {dueDate}
                </span>
                <span className="shrink-0 text-[14px] leading-5 font-semibold text-ink">
                    {percentage}%
                </span>
            </div>

            <FokuProgress
                value={percentage}
                showLabel={false}
                tone={toneClasses[tone].progress}
                aria-label={`Avance de ${name}`}
            />
        </article>
    );
}
