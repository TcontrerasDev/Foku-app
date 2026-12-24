import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuButton } from './button';
import { FokuHomeIcon, FokuNotificationsIcon, FokuTimerIcon } from './icons';

type FokuTopbarProps = {
    title?: string;
    icon?: ReactNode;
    onFocus?: () => void;
    focusLabel?: string;
    onNotifications?: () => void;
    notificationsLabel?: string;
    showNotificationDot?: boolean;
    onNewTask?: () => void;
    newTaskLabel?: string;
    className?: string;
};

export function FokuTopbar({
    title = 'Inicio',
    icon,
    onFocus,
    focusLabel = 'Enfoque',
    onNotifications,
    notificationsLabel = 'Notificaciones',
    showNotificationDot = true,
    onNewTask,
    newTaskLabel = 'Nueva tarea',
    className,
}: FokuTopbarProps) {
    return (
        <header
            className={cn(
                'flex h-[72px] w-[1192px] shrink-0 items-center gap-[14px] border-b border-line bg-paper px-[40px]',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className="flex size-[19px] shrink-0 items-center justify-center text-sub"
            >
                {icon ?? <FokuHomeIcon className="size-[19px]" />}
            </span>
            <p className="min-w-0 flex-1 truncate text-[15px] leading-[21px] font-semibold tracking-[-0.01em] text-ink">
                {title}
            </p>
            <button
                type="button"
                onClick={onFocus}
                className="flex h-[38px] shrink-0 items-center justify-center gap-[8px] rounded-[9px] border border-line bg-paper px-[14px] text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink transition-colors outline-none hover:bg-soft focus-visible:ring-2 focus-visible:ring-brand active:bg-violet"
            >
                <FokuTimerIcon className="size-[17px] shrink-0" />
                {focusLabel}
            </button>
            <button
                type="button"
                aria-label={notificationsLabel}
                onClick={onNotifications}
                className="flex size-[36px] shrink-0 items-center justify-center rounded-full text-sub transition-colors outline-none hover:bg-soft hover:text-ink focus-visible:ring-2 focus-visible:ring-brand active:text-accent-strong"
            >
                <FokuNotificationsIcon
                    showIndicator={showNotificationDot}
                    className="size-[36px]"
                />
            </button>
            <FokuButton
                onClick={onNewTask}
                className="h-[40px] w-[150px] shrink-0"
            >
                {newTaskLabel}
            </FokuButton>
        </header>
    );
}
