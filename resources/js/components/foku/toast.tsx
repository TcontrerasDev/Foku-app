import { cn } from '@/lib/utils';
import { FokuDoneIcon, FokuFlagIcon, FokuXIcon } from './icons';

export type FokuToastVariant = 'success' | 'error';

const variantClasses: Record<FokuToastVariant, string> = {
    success: 'bg-mint text-green',
    error: 'bg-rose text-red',
};

type FokuToastProps = {
    variant?: FokuToastVariant;
    message: string;
    onClose?: () => void;
    className?: string;
};

export function FokuToast({
    variant = 'success',
    message,
    onClose,
    className,
}: FokuToastProps) {
    const isError = variant === 'error';
    const Icon = isError ? FokuFlagIcon : FokuDoneIcon;

    return (
        <div
            role={isError ? 'alert' : 'status'}
            className={cn(
                'flex h-[54px] w-[380px] max-w-full items-center gap-[10px] rounded-lg px-4 text-[14px] leading-5 font-semibold',
                variantClasses[variant],
                className,
            )}
        >
            <Icon className="size-5 shrink-0" />
            <p className="min-w-0 flex-1">{message}</p>
            {onClose && (
                <button
                    type="button"
                    aria-label="Cerrar aviso"
                    onClick={onClose}
                    className="flex size-4 shrink-0 items-center justify-center rounded-sm transition-colors outline-none hover:bg-ink/10 focus-visible:bg-ink/10 focus-visible:ring-2 focus-visible:ring-current focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:bg-ink/15"
                >
                    <FokuXIcon className="size-4" />
                </button>
            )}
        </div>
    );
}
