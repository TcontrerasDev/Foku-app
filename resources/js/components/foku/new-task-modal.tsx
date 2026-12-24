import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuButton } from './button';
import {
    FokuCalendarIcon,
    FokuFlagIcon,
    FokuFolderIcon,
    FokuPlusIcon,
    FokuTagIcon,
    FokuXIcon,
} from './icons';

export type FokuQuickProperty = 'dueDate' | 'project' | 'category' | 'priority';

const quickProperties: {
    id: FokuQuickProperty;
    label: string;
    icon: ReactNode;
}[] = [
    {
        id: 'dueDate',
        label: 'Hoy',
        icon: <FokuCalendarIcon className="size-[17px]" />,
    },
    {
        id: 'project',
        label: 'Proyecto',
        icon: <FokuFolderIcon className="size-[17px]" />,
    },
    {
        id: 'category',
        label: 'Categoría',
        icon: <FokuTagIcon className="size-[17px]" />,
    },
    {
        id: 'priority',
        label: 'Prioridad',
        icon: <FokuFlagIcon className="size-[17px]" />,
    },
];

type FokuNewTaskModalProps = {
    heading?: string;
    title?: string;
    defaultTitle?: string;
    onTitleChange?: (title: string) => void;
    description?: string;
    defaultDescription?: string;
    onDescriptionChange?: (description: string) => void;
    onQuickProperty?: (property: FokuQuickProperty) => void;
    onMoreOptions?: () => void;
    onCancel?: () => void;
    onClose?: () => void;
    onCreate?: () => void;
    creating?: boolean;
    className?: string;
};

export function FokuNewTaskModal({
    heading = 'Nueva tarea',
    title,
    defaultTitle = '',
    onTitleChange,
    description,
    defaultDescription = '',
    onDescriptionChange,
    onQuickProperty,
    onMoreOptions,
    onCancel,
    onClose,
    onCreate,
    creating = false,
    className,
}: FokuNewTaskModalProps) {
    const headingId = useId();
    const isTitleControlled = title !== undefined;
    const [internalTitle, setInternalTitle] = useState(defaultTitle);
    const titleValue = isTitleControlled ? title : internalTitle;

    const isDescriptionControlled = description !== undefined;
    const [internalDescription, setInternalDescription] =
        useState(defaultDescription);
    const descriptionValue = isDescriptionControlled
        ? description
        : internalDescription;

    const handleTitleChange = (next: string) => {
        if (!isTitleControlled) {
            setInternalTitle(next);
        }

        onTitleChange?.(next);
    };

    const handleDescriptionChange = (next: string) => {
        if (!isDescriptionControlled) {
            setInternalDescription(next);
        }

        onDescriptionChange?.(next);
    };

    return (
        <div
            role="dialog"
            aria-labelledby={headingId}
            className={cn(
                'flex w-[560px] max-w-full flex-col items-start gap-[22px] rounded-[14px] border border-line bg-paper p-[26px] shadow-popover',
                className,
            )}
        >
            <div className="flex h-[25px] w-full shrink-0 items-center gap-[6px]">
                <h2
                    id={headingId}
                    className="min-w-0 flex-1 truncate text-section text-ink"
                >
                    {heading}
                </h2>
                <button
                    type="button"
                    aria-label="Cerrar nueva tarea"
                    onClick={onClose}
                    className="flex size-[18px] shrink-0 items-center justify-center rounded-sm text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:text-accent-strong"
                >
                    <FokuXIcon className="size-[18px]" />
                </button>
            </div>

            <div className="flex w-full shrink-0 flex-col gap-[12px]">
                <div className="flex h-[48px] w-full items-center rounded-md border-2 border-brand bg-paper px-[12px] transition-colors focus-within:ring-2 focus-within:ring-lilac/30">
                    <input
                        type="text"
                        value={titleValue}
                        onChange={(event) =>
                            handleTitleChange(event.target.value)
                        }
                        placeholder="Título de la tarea"
                        aria-label="Título de la tarea"
                        className="h-full w-full min-w-0 bg-transparent text-[17px] leading-[24px] font-semibold tracking-[-0.01em] text-ink outline-none placeholder:text-muted-ink"
                    />
                </div>
                <textarea
                    rows={1}
                    value={descriptionValue}
                    onChange={(event) =>
                        handleDescriptionChange(event.target.value)
                    }
                    placeholder="Añadir una descripción…"
                    aria-label="Descripción de la tarea"
                    className="field-sizing-content min-h-5 w-full resize-none bg-transparent p-0 text-[14px] leading-[20px] text-ink outline-none placeholder:text-muted-ink"
                />
            </div>

            <div className="flex h-[36px] w-full shrink-0 items-center gap-[8px]">
                {quickProperties.map((property) => (
                    <button
                        key={property.id}
                        type="button"
                        onClick={() => onQuickProperty?.(property.id)}
                        className="inline-flex h-[34px] shrink-0 items-center justify-center gap-[8px] rounded-[9px] border border-line bg-paper px-[14px] text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink transition-colors outline-none hover:bg-soft focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:bg-violet"
                    >
                        <span
                            aria-hidden="true"
                            className="flex size-[17px] shrink-0 items-center justify-center"
                        >
                            {property.icon}
                        </span>
                        {property.label}
                    </button>
                ))}
            </div>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <div className="flex h-[40px] w-full shrink-0 items-center gap-[10px]">
                <button
                    type="button"
                    onClick={onMoreOptions}
                    className="min-w-0 flex-1 rounded-sm text-left text-action text-accent-strong transition-colors outline-none hover:text-brand focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper"
                >
                    Más opciones
                </button>
                <FokuButton
                    variant="secondary"
                    icon={null}
                    onClick={onCancel}
                    className="h-[38px] border-line px-[14px]"
                >
                    Cancelar
                </FokuButton>
                <FokuButton
                    icon={<FokuPlusIcon className="size-[17px]" />}
                    loading={creating}
                    onClick={onCreate}
                    className="h-[40px] px-[14px]"
                >
                    Crear tarea
                </FokuButton>
            </div>
        </div>
    );
}
