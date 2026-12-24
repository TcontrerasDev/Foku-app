import { useState } from 'react';
import { cn } from '@/lib/utils';
import { FokuPriorityBadge } from './badge';
import type { FokuPriority } from './badge';
import { FokuCheckbox } from './checkbox';
import { FokuCalendarIcon, FokuGripIcon, FokuMoreIcon } from './icons';

export type FokuTaskProjectTone = 'lilac' | 'gold';

const projectDotClasses: Record<FokuTaskProjectTone, string> = {
    lilac: 'bg-lilac',
    gold: 'bg-gold',
};

type FokuTaskCardProps = {
    title: string;
    priority: FokuPriority;
    project: string;
    dueDate: string;
    projectTone?: FokuTaskProjectTone;
    category?: string;
    completed?: boolean;
    defaultCompleted?: boolean;
    onCompletedChange?: (completed: boolean) => void;
    onMore?: () => void;
    className?: string;
};

export function FokuTaskCard({
    title,
    priority,
    project,
    dueDate,
    projectTone = 'lilac',
    category,
    completed,
    defaultCompleted = false,
    onCompletedChange,
    onMore,
    className,
}: FokuTaskCardProps) {
    const isControlled = completed !== undefined;
    const [internalCompleted, setInternalCompleted] =
        useState(defaultCompleted);
    const isCompleted = isControlled ? completed : internalCompleted;

    const handleCompletedChange = (next: boolean) => {
        if (!isControlled) {
            setInternalCompleted(next);
        }

        onCompletedChange?.(next);
    };

    return (
        <article
            className={cn(
                'flex w-[378px] max-w-full flex-col gap-[14px] rounded-xl border border-line bg-paper p-4 shadow-card',
                className,
            )}
        >
            <div className="flex h-[25px] w-full items-center gap-[6px]">
                <div className="flex min-w-0 flex-1 items-center">
                    <FokuPriorityBadge value={priority} />
                </div>
                <span
                    className="flex size-[17px] shrink-0 items-center justify-center text-muted-ink"
                    aria-hidden="true"
                >
                    <FokuGripIcon className="size-[17px]" />
                </span>
                <button
                    type="button"
                    aria-label={`Acciones de ${title}`}
                    onClick={onMore}
                    className="flex size-[18px] shrink-0 items-center justify-center rounded-sm text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:text-accent-strong"
                >
                    <FokuMoreIcon className="size-[18px]" />
                </button>
            </div>

            <div className="flex w-full items-center gap-[10px]">
                <FokuCheckbox
                    checked={isCompleted}
                    onCheckedChange={handleCompletedChange}
                    aria-label={
                        isCompleted
                            ? `Marcar «${title}» como pendiente`
                            : `Marcar «${title}» como completada`
                    }
                />
                <p
                    className={cn(
                        'min-w-0 flex-1 text-[15px] leading-[21px] font-semibold tracking-[-0.01em]',
                        isCompleted ? 'text-sub line-through' : 'text-ink',
                    )}
                >
                    {title}
                </p>
            </div>

            <div className="flex h-[22px] w-full items-center gap-[7px]">
                <div className="flex min-w-0 flex-1 items-center gap-[7px]">
                    <span
                        className={cn(
                            'size-2 shrink-0 rounded-full',
                            projectDotClasses[projectTone],
                        )}
                        aria-hidden="true"
                    />
                    <span className="truncate text-[13px] leading-[19px] font-medium text-sub">
                        {project}
                    </span>
                </div>
                {category && (
                    <span className="inline-flex h-6 shrink-0 items-center rounded-sm bg-soft px-2 text-[12px] leading-[18px] font-semibold text-sub">
                        {category}
                    </span>
                )}
            </div>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <div className="flex h-[18px] w-full items-center gap-[7px]">
                <FokuCalendarIcon className="size-[15px] shrink-0 text-sub" />
                <span className="truncate text-[13px] leading-[19px] font-medium text-sub">
                    {dueDate}
                </span>
            </div>
        </article>
    );
}
