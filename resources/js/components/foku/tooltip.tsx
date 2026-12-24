import * as TooltipPrimitive from '@radix-ui/react-tooltip';
import type { ComponentProps, ReactElement, ReactNode } from 'react';
import { cn } from '@/lib/utils';

const tooltipBubbleClasses =
    'inline-flex h-[34px] w-fit items-center rounded-[7px] bg-night px-3 text-[13px] leading-[19px] font-medium whitespace-nowrap text-white';

type FokuTooltipProps = {
    children: ReactNode;
    className?: string;
    trigger?: ReactElement;
    side?: ComponentProps<typeof TooltipPrimitive.Content>['side'];
    sideOffset?: number;
    defaultOpen?: boolean;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
};

export function FokuTooltip({
    children,
    className,
    trigger,
    side = 'top',
    sideOffset = 6,
    defaultOpen,
    open,
    onOpenChange,
}: FokuTooltipProps) {
    if (!trigger) {
        return (
            <span
                role="tooltip"
                className={cn(tooltipBubbleClasses, className)}
            >
                {children}
            </span>
        );
    }

    return (
        <TooltipPrimitive.Root
            defaultOpen={defaultOpen}
            open={open}
            onOpenChange={onOpenChange}
        >
            <TooltipPrimitive.Trigger asChild>
                {trigger}
            </TooltipPrimitive.Trigger>
            <TooltipPrimitive.Portal>
                <TooltipPrimitive.Content
                    side={side}
                    sideOffset={sideOffset}
                    collisionPadding={8}
                    className={cn(
                        tooltipBubbleClasses,
                        'z-50 origin-[var(--radix-tooltip-content-transform-origin)] animate-in fade-in-0 zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95',
                        className,
                    )}
                >
                    {children}
                </TooltipPrimitive.Content>
            </TooltipPrimitive.Portal>
        </TooltipPrimitive.Root>
    );
}
