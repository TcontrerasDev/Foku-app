import { cn } from '@/lib/utils';
import { FokuFlagIcon, FokuIndicatorIcon } from './icons';

export type FokuPriority = 'Alta' | 'Media' | 'Baja';

export type FokuTaskStatus = 'Pendiente' | 'En progreso' | 'Completada';

const priorityClasses: Record<FokuPriority, string> = {
    Alta: 'bg-rose text-red',
    Media: 'bg-cream text-orange',
    Baja: 'bg-soft text-sub',
};

const statusClasses: Record<FokuTaskStatus, string> = {
    Pendiente: 'bg-soft text-sub',
    'En progreso': 'bg-violet text-accent-strong',
    Completada: 'bg-mint text-green',
};

const badgeBaseClasses =
    'inline-flex h-[25px] items-center gap-1.5 rounded-sm px-[9px] text-label leading-[18px] whitespace-nowrap';

type FokuPriorityBadgeProps = {
    value: FokuPriority;
    className?: string;
};

export function FokuPriorityBadge({
    value,
    className,
}: FokuPriorityBadgeProps) {
    return (
        <span
            className={cn(badgeBaseClasses, priorityClasses[value], className)}
        >
            <FokuFlagIcon className="size-[13px] shrink-0" />
            {value}
        </span>
    );
}

type FokuTaskStatusBadgeProps = {
    value: FokuTaskStatus;
    className?: string;
};

export function FokuTaskStatusBadge({
    value,
    className,
}: FokuTaskStatusBadgeProps) {
    return (
        <span className={cn(badgeBaseClasses, statusClasses[value], className)}>
            <FokuIndicatorIcon className="size-[7px] shrink-0" />
            {value}
        </span>
    );
}
