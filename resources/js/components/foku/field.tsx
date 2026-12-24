import * as SelectPrimitive from '@radix-ui/react-select';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';
import { FokuCheckIcon, FokuChevronDownIcon, FokuProgressIcon } from './icons';
import type { FokuState } from './types';

const fieldStateClasses: Record<FokuState, string> = {
    normal: 'border border-strong bg-paper text-sub',
    hover: 'border border-muted-ink bg-paper text-sub',
    focus: 'border-2 border-brand bg-paper text-sub',
    active: 'border border-accent-strong bg-paper text-ink',
    disabled: 'border border-line bg-soft text-sub',
    loading: 'border border-line bg-paper text-sub',
};

const interactiveFieldClasses =
    'border border-strong bg-paper text-sub transition-colors hover:border-muted-ink focus-within:border-2 focus-within:border-brand';

const fieldBaseClasses =
    'relative flex h-[42px] w-full items-center gap-2 rounded-md px-3 transition-colors';

type FokuInputProps = Omit<ComponentProps<'input'>, 'className'> & {
    className?: string;
    state?: FokuState;
    loading?: boolean;
};

export function FokuInput({
    state,
    loading = false,
    className,
    placeholder,
    disabled = false,
    type = 'text',
    ...props
}: FokuInputProps) {
    const isLoading = loading || state === 'loading';
    const isDisabled = disabled || state === 'disabled' || isLoading;
    const visualClass = state
        ? fieldStateClasses[state]
        : isLoading
          ? fieldStateClasses.loading
          : isDisabled
            ? fieldStateClasses.disabled
            : interactiveFieldClasses;

    return (
        <div
            className={cn(fieldBaseClasses, visualClass, className)}
            data-state={state}
        >
            {isLoading ? (
                <>
                    <span className="flex-1 text-control text-sub">
                        Cargando…
                    </span>
                    <FokuProgressIcon className="size-4 shrink-0 text-sub" />
                </>
            ) : (
                <input
                    type={type}
                    placeholder={placeholder}
                    disabled={isDisabled}
                    className={cn(
                        'h-full min-w-0 flex-1 bg-transparent text-control outline-none placeholder:text-sub disabled:cursor-not-allowed',
                        isDisabled ? 'text-sub' : 'text-ink',
                    )}
                    {...props}
                />
            )}
        </div>
    );
}

export type FokuSelectOption = {
    value: string;
    label: string;
    disabled?: boolean;
};

type FokuSelectProps = {
    className?: string;
    state?: FokuState;
    loading?: boolean;
    options: FokuSelectOption[];
    disabled?: boolean;
    placeholder?: string;
    value?: string;
    defaultValue?: string;
    onValueChange?: (value: string) => void;
    name?: string;
    required?: boolean;
    id?: string;
    'aria-label'?: string;
};

const selectStateClasses: Record<FokuState, string> = {
    normal: 'border border-strong bg-paper text-ink data-[placeholder]:text-sub',
    hover: 'border border-muted-ink bg-paper text-ink data-[placeholder]:text-sub',
    focus: 'border-2 border-brand bg-paper text-ink data-[placeholder]:text-sub',
    active: 'border border-accent-strong bg-paper text-ink data-[placeholder]:text-sub',
    disabled: 'border border-line bg-soft text-sub',
    loading: 'border border-line bg-paper text-sub',
};

const interactiveSelectClasses =
    'border border-strong bg-paper text-ink transition-colors hover:border-muted-ink focus-visible:border-2 focus-visible:border-brand data-[placeholder]:text-sub';

const selectTriggerBaseClasses =
    'group flex h-[42px] w-full cursor-pointer items-center justify-between gap-2 rounded-md px-3 text-left text-control transition-colors outline-none disabled:cursor-not-allowed data-[state=open]:border-accent-strong';

const selectContentClasses =
    'z-50 max-h-[var(--radix-select-content-available-height)] max-w-[var(--radix-select-content-available-width)] min-w-[var(--radix-select-trigger-width)] origin-[var(--radix-select-content-transform-origin)] overflow-x-hidden overflow-y-auto rounded-xl border border-line bg-paper text-ink shadow-card outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2';

const selectItemClasses =
    'relative flex h-10 w-full cursor-pointer items-center gap-2 rounded-md px-3 text-control text-ink outline-none transition-colors select-none data-[disabled]:pointer-events-none data-[disabled]:text-muted-ink data-[highlighted]:bg-soft data-[highlighted]:text-ink data-[state=checked]:bg-violet data-[state=checked]:font-semibold data-[state=checked]:text-accent-strong data-[state=checked]:data-[highlighted]:bg-violet data-[state=checked]:data-[highlighted]:text-accent-strong';

export function FokuSelect({
    state,
    loading = false,
    className,
    options,
    disabled = false,
    placeholder = 'Seleccionar…',
    value,
    defaultValue,
    onValueChange,
    name,
    required = false,
    id,
    'aria-label': ariaLabel,
}: FokuSelectProps) {
    const isLoading = loading || state === 'loading';
    const isDisabled = disabled || state === 'disabled' || isLoading;
    const visualClass = state
        ? selectStateClasses[state]
        : isLoading
          ? selectStateClasses.loading
          : isDisabled
            ? selectStateClasses.disabled
            : interactiveSelectClasses;

    return (
        <SelectPrimitive.Root
            value={value}
            defaultValue={defaultValue}
            onValueChange={onValueChange}
            disabled={isDisabled}
            name={name}
            required={required}
        >
            <SelectPrimitive.Trigger
                id={id}
                aria-label={ariaLabel}
                className={cn(selectTriggerBaseClasses, visualClass, className)}
            >
                {isLoading ? (
                    <>
                        <span className="min-w-0 flex-1 truncate text-control text-sub">
                            Cargando…
                        </span>
                        <FokuProgressIcon className="size-4 shrink-0 text-sub" />
                    </>
                ) : (
                    <>
                        <span className="min-w-0 flex-1 truncate text-control">
                            <SelectPrimitive.Value placeholder={placeholder} />
                        </span>
                        <SelectPrimitive.Icon asChild>
                            <FokuChevronDownIcon className="size-4 shrink-0 text-sub transition-transform duration-150 group-data-[state=open]:rotate-180" />
                        </SelectPrimitive.Icon>
                    </>
                )}
            </SelectPrimitive.Trigger>

            {!isLoading && (
                <SelectPrimitive.Portal>
                    <SelectPrimitive.Content
                        position="popper"
                        sideOffset={6}
                        align="start"
                        collisionPadding={8}
                        className={selectContentClasses}
                    >
                        <SelectPrimitive.ScrollUpButton className="flex cursor-default items-center justify-center py-1 text-sub">
                            <FokuChevronDownIcon className="size-4 rotate-180" />
                        </SelectPrimitive.ScrollUpButton>
                        <SelectPrimitive.Viewport className="p-1">
                            {options.map((option) => (
                                <SelectPrimitive.Item
                                    key={option.value}
                                    value={option.value}
                                    disabled={option.disabled}
                                    className={selectItemClasses}
                                >
                                    <SelectPrimitive.ItemText className="min-w-0 flex-1 truncate">
                                        {option.label}
                                    </SelectPrimitive.ItemText>
                                    <SelectPrimitive.ItemIndicator className="flex size-4 shrink-0 items-center justify-center text-accent-strong">
                                        <FokuCheckIcon className="size-4" />
                                    </SelectPrimitive.ItemIndicator>
                                </SelectPrimitive.Item>
                            ))}
                        </SelectPrimitive.Viewport>
                        <SelectPrimitive.ScrollDownButton className="flex cursor-default items-center justify-center py-1 text-sub">
                            <FokuChevronDownIcon className="size-4" />
                        </SelectPrimitive.ScrollDownButton>
                    </SelectPrimitive.Content>
                </SelectPrimitive.Portal>
            )}
        </SelectPrimitive.Root>
    );
}
