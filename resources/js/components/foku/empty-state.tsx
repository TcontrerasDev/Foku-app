import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuButton } from './button';
import { FokuInboxIcon } from './icons';

type FokuEmptyStateProps = {
    title: string;
    description: string;
    actionLabel: string;
    onAction?: () => void;
    icon?: ReactNode;
    className?: string;
};

export function FokuEmptyState({
    title,
    description,
    actionLabel,
    onAction,
    icon,
    className,
}: FokuEmptyStateProps) {
    return (
        <div
            className={cn(
                'flex w-[480px] max-w-full flex-col items-center gap-3 rounded-[14px] border border-line bg-paper px-7 py-8 text-center',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className="flex size-[53px] shrink-0 items-center justify-center rounded-2xl bg-violet text-accent-strong"
            >
                {icon ?? <FokuInboxIcon className="size-[26px]" />}
            </span>
            <h3 className="text-[20px] leading-[27px] font-bold tracking-[-0.03em] text-ink">
                {title}
            </h3>
            <p className="text-[14px] leading-5 font-medium text-sub">
                {description}
            </p>
            <FokuButton className="w-[150px]" onClick={onAction}>
                {actionLabel}
            </FokuButton>
        </div>
    );
}
