import { cn } from '@/lib/utils';
import { FokuLogoMark } from './icons';

export type FokuBrandSize = 'default' | 'compact';

type FokuBrandProps = {
    name?: string;
    size?: FokuBrandSize;
    className?: string;
};

export function FokuBrand({
    name = 'Foku',
    size = 'default',
    className,
}: FokuBrandProps) {
    const isCompact = size === 'compact';

    return (
        <span
            className={cn(
                'flex items-center text-ink',
                isCompact
                    ? 'min-w-0 gap-[9px]'
                    : 'h-[44px] shrink-0 gap-[10px]',
                className,
            )}
        >
            <FokuLogoMark className="size-[34px] shrink-0" />
            <span
                className={cn(
                    'font-bold tracking-[-0.03em]',
                    isCompact
                        ? 'min-w-0 flex-1 truncate text-[27px] leading-[35px]'
                        : 'text-[31px] leading-[39px] whitespace-nowrap',
                )}
            >
                {name}
            </span>
        </span>
    );
}
