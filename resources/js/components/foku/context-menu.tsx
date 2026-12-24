import { useRef } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuChevronRightIcon } from './icons';

export type FokuContextMenuItem = {
    id: string;
    label: string;
    icon?: ReactNode;
    submenu?: boolean;
    tone?: 'default' | 'destructive';
    disabled?: boolean;
};

type FokuContextMenuProps = {
    items: FokuContextMenuItem[];
    onAction?: (id: string) => void;
    className?: string;
    'aria-label'?: string;
};

export function FokuContextMenu({
    items,
    onAction,
    className,
    'aria-label': ariaLabel = 'Acciones de la tarea',
}: FokuContextMenuProps) {
    const menuRef = useRef<HTMLDivElement>(null);

    const handleKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (
            event.key !== 'ArrowDown' &&
            event.key !== 'ArrowUp' &&
            event.key !== 'Home' &&
            event.key !== 'End'
        ) {
            return;
        }

        const enabledItems = Array.from(
            menuRef.current?.querySelectorAll<HTMLButtonElement>(
                '[role="menuitem"]:not(:disabled)',
            ) ?? [],
        );

        if (enabledItems.length === 0) {
            return;
        }

        const currentIndex = enabledItems.indexOf(
            document.activeElement as HTMLButtonElement,
        );

        let nextIndex = 0;

        if (event.key === 'End') {
            nextIndex = enabledItems.length - 1;
        } else if (event.key === 'ArrowDown') {
            nextIndex =
                currentIndex < 0 ? 0 : (currentIndex + 1) % enabledItems.length;
        } else if (event.key === 'ArrowUp') {
            nextIndex =
                currentIndex < 0
                    ? enabledItems.length - 1
                    : (currentIndex - 1 + enabledItems.length) %
                      enabledItems.length;
        }

        event.preventDefault();
        enabledItems[nextIndex]?.focus();
    };

    return (
        <div
            ref={menuRef}
            role="menu"
            aria-label={ariaLabel}
            onKeyDown={handleKeyDown}
            className={cn(
                'flex w-[250px] max-w-full flex-col gap-0.5 rounded-[14px] border border-line bg-paper p-2 shadow-popover',
                className,
            )}
        >
            {items.map((item) => {
                const isDestructive = item.tone === 'destructive';

                return (
                    <button
                        key={item.id}
                        type="button"
                        role="menuitem"
                        disabled={item.disabled}
                        aria-haspopup={item.submenu ? 'menu' : undefined}
                        onClick={() => onAction?.(item.id)}
                        className={cn(
                            'group flex h-9 w-full items-center gap-[10px] rounded-sm px-[10px] text-left text-[14px] leading-5 font-medium transition-colors outline-none disabled:pointer-events-none disabled:text-muted-ink',
                            isDestructive
                                ? 'text-red hover:bg-rose focus-visible:bg-rose focus-visible:ring-2 focus-visible:ring-red focus-visible:ring-inset active:bg-rose'
                                : 'text-ink hover:bg-soft focus-visible:bg-soft focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset active:bg-violet',
                        )}
                    >
                        {item.icon && (
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'flex size-4 shrink-0 items-center justify-center',
                                    isDestructive
                                        ? 'text-red group-disabled:text-muted-ink'
                                        : 'text-sub transition-colors group-hover:text-ink group-focus-visible:text-ink group-disabled:text-muted-ink',
                                )}
                            >
                                {item.icon}
                            </span>
                        )}
                        <span className="min-w-0 flex-1 truncate">
                            {item.label}
                        </span>
                        {item.submenu && (
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'flex size-[15px] shrink-0 items-center justify-center',
                                    isDestructive ? 'text-red' : 'text-sub',
                                )}
                            >
                                <FokuChevronRightIcon className="size-[15px]" />
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
