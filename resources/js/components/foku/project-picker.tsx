import { useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { cn } from '@/lib/utils';
import { FokuCheckIcon, FokuFolderIcon } from './icons';

export type FokuProjectOptionTone = 'accent' | 'blue' | 'orange' | 'sub';

const toneClasses: Record<FokuProjectOptionTone, string> = {
    accent: 'text-accent-strong',
    blue: 'text-blue',
    orange: 'text-orange',
    sub: 'text-sub',
};

export type FokuProjectPickerOption = {
    value: string;
    label: string;
    tone?: FokuProjectOptionTone;
    disabled?: boolean;
};

type FokuProjectPickerProps = {
    options: FokuProjectPickerOption[];
    value?: string;
    defaultValue?: string;
    onValueChange?: (value: string) => void;
    className?: string;
    'aria-label'?: string;
};

export function FokuProjectPicker({
    options,
    value,
    defaultValue,
    onValueChange,
    className,
    'aria-label': ariaLabel = 'Proyecto',
}: FokuProjectPickerProps) {
    const pickerRef = useRef<HTMLDivElement>(null);
    const isControlled = value !== undefined;
    const [internalValue, setInternalValue] = useState(defaultValue);
    const selectedValue = isControlled ? value : internalValue;

    const handleSelect = (next: string) => {
        if (!isControlled) {
            setInternalValue(next);
        }

        onValueChange?.(next);
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (
            event.key !== 'ArrowDown' &&
            event.key !== 'ArrowUp' &&
            event.key !== 'Home' &&
            event.key !== 'End'
        ) {
            return;
        }

        const enabledOptions = Array.from(
            pickerRef.current?.querySelectorAll<HTMLButtonElement>(
                '[role="option"]:not(:disabled)',
            ) ?? [],
        );

        if (enabledOptions.length === 0) {
            return;
        }

        const currentIndex = enabledOptions.indexOf(
            document.activeElement as HTMLButtonElement,
        );

        let nextIndex = 0;

        if (event.key === 'End') {
            nextIndex = enabledOptions.length - 1;
        } else if (event.key === 'ArrowDown') {
            nextIndex =
                currentIndex < 0
                    ? 0
                    : (currentIndex + 1) % enabledOptions.length;
        } else if (event.key === 'ArrowUp') {
            nextIndex =
                currentIndex < 0
                    ? enabledOptions.length - 1
                    : (currentIndex - 1 + enabledOptions.length) %
                      enabledOptions.length;
        }

        event.preventDefault();
        enabledOptions[nextIndex]?.focus();
    };

    return (
        <div
            ref={pickerRef}
            role="listbox"
            aria-label={ariaLabel}
            onKeyDown={handleKeyDown}
            className={cn(
                'flex w-[278px] max-w-full flex-col gap-[4px] rounded-[14px] border border-line bg-paper p-[10px] shadow-popover',
                className,
            )}
        >
            {options.map((option) => {
                const isSelected = selectedValue === option.value;
                const tone = option.tone ?? 'accent';

                return (
                    <button
                        key={option.value}
                        type="button"
                        role="option"
                        aria-selected={isSelected}
                        disabled={option.disabled}
                        onClick={() => handleSelect(option.value)}
                        className={cn(
                            'flex h-[40px] w-full shrink-0 items-center gap-[10px] rounded-[7px] px-[10px] text-left text-[14px] leading-[20px] font-medium text-ink transition-colors outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset disabled:pointer-events-none disabled:text-muted-ink',
                            isSelected
                                ? 'bg-violet'
                                : 'hover:bg-soft active:bg-violet',
                        )}
                    >
                        <span
                            aria-hidden="true"
                            className={cn(
                                'flex size-[17px] shrink-0 items-center justify-center',
                                option.disabled
                                    ? 'text-muted-ink'
                                    : toneClasses[tone],
                            )}
                        >
                            <FokuFolderIcon className="size-[17px]" />
                        </span>
                        <span className="min-w-0 flex-1 truncate">
                            {option.label}
                        </span>
                        {isSelected && (
                            <span
                                aria-hidden="true"
                                className="flex size-4 shrink-0 items-center justify-center text-accent-strong"
                            >
                                <FokuCheckIcon className="size-4" />
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
