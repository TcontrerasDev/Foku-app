import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuPlusIcon, FokuProgressIcon } from './icons';
import type { FokuState } from './types';

export type FokuButtonVariant = 'primary' | 'secondary' | 'tertiary';

type FokuButtonProps = Omit<ComponentProps<'button'>, 'disabled'> & {
    variant?: FokuButtonVariant;
    state?: FokuState;
    loading?: boolean;
    disabled?: boolean;
    icon?: ReactNode;
};

const stateClasses: Record<FokuButtonVariant, Record<FokuState, string>> = {
    primary: {
        normal: 'bg-brand text-white',
        hover: 'bg-accent-strong text-white',
        focus: 'border-[3px] border-lilac bg-brand text-white',
        active: 'bg-night text-white',
        disabled: 'bg-soft text-muted-ink',
        loading: 'bg-brand text-white',
    },
    secondary: {
        normal: 'border border-strong bg-paper text-ink',
        hover: 'border border-strong bg-soft text-ink',
        focus: 'border-[3px] border-lilac bg-paper text-ink',
        active: 'border border-strong bg-violet text-ink',
        disabled: 'border border-strong bg-paper text-muted-ink',
        loading: 'border border-strong bg-paper text-ink',
    },
    tertiary: {
        normal: 'text-accent-strong',
        hover: 'bg-soft text-accent-strong',
        focus: 'border-[3px] border-lilac text-accent-strong',
        active: 'bg-violet text-accent-strong',
        disabled: 'text-muted-ink',
        loading: 'text-accent-strong',
    },
};

const interactiveClasses: Record<FokuButtonVariant, string> = {
    primary:
        'bg-brand text-white hover:bg-accent-strong focus-visible:border-[3px] focus-visible:border-lilac active:bg-night disabled:bg-soft disabled:text-muted-ink',
    secondary:
        'border border-strong bg-paper text-ink hover:bg-soft focus-visible:border-[3px] focus-visible:border-lilac active:border-strong active:bg-violet disabled:text-muted-ink',
    tertiary:
        'text-accent-strong hover:bg-soft focus-visible:border-[3px] focus-visible:border-lilac active:bg-violet disabled:text-muted-ink',
};

export function FokuButton({
    variant = 'primary',
    state,
    loading = false,
    disabled = false,
    icon,
    className,
    children,
    type = 'button',
    ...props
}: FokuButtonProps) {
    const isLoading = loading || state === 'loading';
    const isDisabled = disabled || state === 'disabled' || isLoading;
    const visualClass = state
        ? stateClasses[variant][state]
        : interactiveClasses[variant];

    return (
        <button
            type={type}
            disabled={isDisabled}
            aria-busy={isLoading || undefined}
            className={cn(
                'inline-flex h-10 items-center justify-center gap-2 rounded-[9px] px-3 text-action whitespace-nowrap transition-colors outline-none select-none disabled:pointer-events-none [&_svg]:shrink-0',
                visualClass,
                className,
            )}
            {...props}
        >
            {isLoading ? (
                <FokuProgressIcon className="size-[18px]" />
            ) : icon === undefined ? (
                <FokuPlusIcon className="size-[18px]" />
            ) : (
                icon
            )}
            {children}
        </button>
    );
}
