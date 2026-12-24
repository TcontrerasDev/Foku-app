import { cn } from '@/lib/utils';
import { FokuFocusLandscape } from './focus-landscape';
import {
    FokuMoreIcon,
    FokuPauseIcon,
    FokuPlayIcon,
    FokuTimerIcon,
} from './icons';

export type FokuPomodoroStatus = 'idle' | 'running';
export type FokuPomodoroTone = 'auto' | 'light' | 'dark';

type FokuPomodoroCardProps = {
    status?: FokuPomodoroStatus;
    tone?: FokuPomodoroTone;
    modeLabel?: string;
    time?: string;
    actionLabel?: string;
    moreLabel?: string;
    onMore?: () => void;
    onStart?: () => void;
    onPause?: () => void;
    className?: string;
};

const toneClasses: Record<FokuPomodoroTone, string> = {
    auto: '',
    light: 'foku-focus-tone-light',
    dark: 'foku-focus-tone-dark',
};

export function FokuPomodoroCard({
    status = 'idle',
    tone = 'auto',
    modeLabel,
    time = '25:00',
    actionLabel,
    moreLabel = 'Más acciones de Pomodoro',
    onMore,
    onStart,
    onPause,
    className,
}: FokuPomodoroCardProps) {
    const isRunning = status === 'running';
    const resolvedModeLabel =
        modeLabel ?? (isRunning ? 'Sesión 1 de 4' : 'Modo concentración');
    const resolvedActionLabel =
        actionLabel ?? (isRunning ? 'Pausar' : 'Iniciar enfoque');

    return (
        <section
            aria-label="Pomodoro"
            className={cn(
                'relative flex h-[188px] w-[400px] shrink-0 flex-col items-start gap-[13px] overflow-clip rounded-2xl bg-light-bg px-[22px] py-[18px]',
                toneClasses[tone],
                className,
            )}
        >
            <FokuFocusLandscape className="pointer-events-none absolute inset-0 size-full" />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-velo-nocturno"
            />
            <div className="relative flex h-[22px] w-full shrink-0 items-center gap-[7px]">
                <FokuTimerIcon className="size-[18px] shrink-0 text-light-ink" />
                <p className="min-w-0 flex-1 truncate text-[15px] leading-[21px] font-semibold tracking-[-0.01em] text-light-ink">
                    {resolvedModeLabel}
                </p>
                <button
                    type="button"
                    aria-label={moreLabel}
                    onClick={onMore}
                    className="flex size-[18px] shrink-0 items-center justify-center rounded-sm text-light-ink transition-opacity outline-none hover:opacity-70 focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-light-bg active:opacity-50"
                >
                    <FokuMoreIcon className="size-[18px]" />
                </button>
            </div>
            <p className="relative shrink-0 text-[46px] leading-[58px] font-bold tracking-[-0.03em] whitespace-nowrap text-light-ink">
                {time}
            </p>
            <button
                type="button"
                onClick={isRunning ? onPause : onStart}
                className="relative flex h-[36px] shrink-0 items-center justify-center gap-[8px] rounded-[9px] bg-brand pr-[16px] pl-[14px] text-action whitespace-nowrap text-white transition-colors outline-none select-none hover:bg-accent-strong focus-visible:border-[3px] focus-visible:border-lilac active:bg-night"
            >
                {isRunning ? (
                    <FokuPauseIcon className="size-[16px] shrink-0" />
                ) : (
                    <FokuPlayIcon className="size-[17px] shrink-0" />
                )}
                {resolvedActionLabel}
            </button>
        </section>
    );
}
