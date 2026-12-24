import { cn } from '@/lib/utils';

type FokuAvatarProps = {
    name?: string;
    src?: string;
    alt?: string;
    className?: string;
};

function getInitials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export function FokuAvatar({
    name = '',
    src,
    alt = '',
    className,
}: FokuAvatarProps) {
    if (src) {
        return (
            <img
                src={src}
                alt={alt}
                width={36}
                height={36}
                className={cn(
                    'size-[36px] shrink-0 rounded-[18px] object-cover',
                    className,
                )}
            />
        );
    }

    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-[36px] shrink-0 items-center justify-center rounded-[18px] bg-violet text-[12px] leading-[18px] font-semibold text-accent-strong',
                className,
            )}
        >
            {getInitials(name)}
        </span>
    );
}
