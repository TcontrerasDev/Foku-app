import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuHomeIcon, FokuProgressIcon } from './icons';
import type { FokuState } from './types';

type FokuNavItemProps = {
    children: ReactNode;
    icon?: ReactNode;
    state?: FokuState;
    active?: boolean;
    loading?: boolean;
    disabled?: boolean;
    href?: string;
    className?: string;
    onClick?: () => void;
};

const stateClasses: Record<FokuState, string> = {
    normal: 'text-ink',
    hover: 'bg-soft text-ink',
    focus: 'border border-brand text-ink',
    active: 'bg-violet font-semibold text-accent-strong',
    disabled: 'text-muted-ink',
    loading: 'text-ink',
};

export function FokuNavItem({
    children,
    icon,
    state,
    active = false,
    loading = false,
    disabled = false,
    href,
    className,
    onClick,
}: FokuNavItemProps) {
    const isLoading = loading || state === 'loading';
    const isDisabled = disabled || state === 'disabled' || isLoading;
    const isActive =
        state === 'active' || (state === undefined && active && !isLoading);

    const visualClass = state
        ? stateClasses[state]
        : isDisabled
          ? stateClasses.disabled
          : isActive
            ? stateClasses.active
            : 'text-ink hover:bg-soft focus-visible:border focus-visible:border-brand';

    const iconTone = isActive
        ? 'text-accent-strong'
        : isLoading
          ? 'text-ink'
          : 'text-sub';

    const classes = cn(
        'inline-flex h-10 w-full items-center gap-2.5 rounded-md px-3 text-control whitespace-nowrap transition-colors outline-none disabled:cursor-not-allowed',
        visualClass,
        className,
    );

    const content = (
        <>
            <span
                className={cn(
                    'flex size-[19px] shrink-0 items-center justify-center',
                    iconTone,
                )}
            >
                {isLoading ? (
                    <FokuProgressIcon className="size-[19px]" />
                ) : (
                    (icon ?? <FokuHomeIcon className="size-[19px]" />)
                )}
            </span>
            <span className="flex-1 text-left">{children}</span>
        </>
    );

    if (href) {
        return (
            <a
                href={href}
                aria-current={isActive ? 'page' : undefined}
                className={classes}
                onClick={onClick}
            >
                {content}
            </a>
        );
    }

    return (
        <button
            type="button"
            disabled={isDisabled}
            aria-current={isActive ? 'page' : undefined}
            className={classes}
            onClick={onClick}
        >
            {content}
        </button>
    );
}
