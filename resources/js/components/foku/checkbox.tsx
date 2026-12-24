import { useState } from 'react';
import { cn } from '@/lib/utils';
import { FokuCheckIcon, FokuProgressIcon } from './icons';
import type { FokuState } from './types';

type FokuCheckboxProps = {
    className?: string;
    state?: FokuState;
    checked?: boolean;
    defaultChecked?: boolean;
    onCheckedChange?: (checked: boolean) => void;
    disabled?: boolean;
    loading?: boolean;
    'aria-label'?: string;
};

const stateClasses: Record<FokuState, string> = {
    normal: 'border-[1.5px] border-strong bg-paper',
    hover: 'border-[1.5px] border-sub bg-paper',
    focus: 'border-2 border-brand bg-paper',
    active: 'border-[1.5px] border-green bg-green text-white',
    disabled: 'border-[1.5px] border-line bg-soft',
    loading: 'border-[1.5px] border-line bg-paper',
};

export function FokuCheckbox({
    className,
    state,
    checked,
    defaultChecked = false,
    onCheckedChange,
    disabled = false,
    loading = false,
    'aria-label': ariaLabel = 'Seleccionar',
}: FokuCheckboxProps) {
    const [internalChecked, setInternalChecked] = useState(defaultChecked);
    const isControlled = checked !== undefined;
    const isLoading = loading || state === 'loading';
    const isDisabled = disabled || state === 'disabled' || isLoading;
    const isChecked =
        state === 'active' ||
        (state === undefined &&
            !isLoading &&
            (isControlled ? checked : internalChecked));

    let visualClass: string;

    if (state) {
        visualClass = stateClasses[state];
    } else if (isLoading) {
        visualClass = stateClasses.loading;
    } else if (isDisabled) {
        visualClass = stateClasses.disabled;
    } else if (isChecked) {
        visualClass = stateClasses.active;
    } else {
        visualClass =
            'border-[1.5px] border-strong bg-paper hover:border-sub focus-visible:border-2 focus-visible:border-brand';
    }

    return (
        <button
            type="button"
            role="checkbox"
            aria-checked={isChecked}
            aria-label={ariaLabel}
            disabled={isDisabled}
            className={cn(
                'inline-flex size-5 shrink-0 items-center justify-center rounded-sm transition-colors outline-none disabled:cursor-not-allowed',
                visualClass,
                className,
            )}
            onClick={() => {
                if (isDisabled || state) {
                    return;
                }

                const next = !isChecked;

                if (!isControlled) {
                    setInternalChecked(next);
                }

                onCheckedChange?.(next);
            }}
        >
            {isLoading ? (
                <FokuProgressIcon className="size-4 text-sub" />
            ) : isChecked ? (
                <FokuCheckIcon className="size-4" />
            ) : null}
        </button>
    );
}
