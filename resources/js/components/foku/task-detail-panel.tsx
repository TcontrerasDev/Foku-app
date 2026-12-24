import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuPriorityBadge, FokuTaskStatusBadge } from './badge';
import type { FokuPriority, FokuTaskStatus } from './badge';
import { FokuButton } from './button';
import { FokuCheckbox } from './checkbox';
import {
    FokuBoltIcon,
    FokuCalendarIcon,
    FokuCheckIcon,
    FokuChevronDownIcon,
    FokuFlagIcon,
    FokuFolderIcon,
    FokuMoreIcon,
    FokuProgressIcon,
    FokuTagIcon,
    FokuTargetIcon,
    FokuXIcon,
} from './icons';

export type FokuTaskDetailProperty =
    | 'project'
    | 'category'
    | 'dueDate'
    | 'status'
    | 'priority'
    | 'importance'
    | 'urgency';

type PropertyRowProps = {
    icon: ReactNode;
    label: string;
    onSelect?: () => void;
    children: ReactNode;
};

function PropertyRow({ icon, label, onSelect, children }: PropertyRowProps) {
    return (
        <button
            type="button"
            onClick={onSelect}
            className="group flex h-[34px] w-full shrink-0 items-center gap-[10px] rounded-sm text-left transition-colors outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset"
        >
            <span
                aria-hidden="true"
                className="flex size-[18px] shrink-0 items-center justify-center text-sub transition-colors group-hover:text-ink"
            >
                {icon}
            </span>
            <span className="min-w-0 flex-1 truncate text-[14px] leading-[20px] font-medium text-sub">
                {label}
            </span>
            {children}
            <FokuChevronDownIcon className="size-4 shrink-0 text-sub transition-colors group-hover:text-ink" />
        </button>
    );
}

type FokuTaskDetailPanelProps = {
    title: string;
    description?: string;
    completed?: boolean;
    defaultCompleted?: boolean;
    onCompletedChange?: (completed: boolean) => void;
    project: string;
    category?: string;
    dueDate?: string;
    status: FokuTaskStatus;
    priority: FokuPriority;
    important?: boolean;
    urgent?: boolean;
    notes?: string;
    defaultNotes?: string;
    onNotesChange?: (notes: string) => void;
    heading?: string;
    onMore?: () => void;
    onClose?: () => void;
    onPropertySelect?: (property: FokuTaskDetailProperty) => void;
    onCancel?: () => void;
    onSave?: () => void;
    saving?: boolean;
    className?: string;
};

export function FokuTaskDetailPanel({
    title,
    description,
    completed,
    defaultCompleted = false,
    onCompletedChange,
    project,
    category,
    dueDate,
    status,
    priority,
    important = false,
    urgent = false,
    notes,
    defaultNotes = '',
    onNotesChange,
    heading = 'Detalle de tarea',
    onMore,
    onClose,
    onPropertySelect,
    onCancel,
    onSave,
    saving = false,
    className,
}: FokuTaskDetailPanelProps) {
    const notesId = useId();
    const isCompletedControlled = completed !== undefined;
    const [internalCompleted, setInternalCompleted] =
        useState(defaultCompleted);
    const isCompleted = isCompletedControlled ? completed : internalCompleted;

    const isNotesControlled = notes !== undefined;
    const [internalNotes, setInternalNotes] = useState(defaultNotes);
    const notesValue = isNotesControlled ? notes : internalNotes;

    const handleCompletedChange = (next: boolean) => {
        if (!isCompletedControlled) {
            setInternalCompleted(next);
        }

        onCompletedChange?.(next);
    };

    const handleNotesChange = (next: string) => {
        if (!isNotesControlled) {
            setInternalNotes(next);
        }

        onNotesChange?.(next);
    };

    return (
        <section
            aria-label={heading}
            className={cn(
                'flex h-[1024px] w-[460px] max-w-full flex-col items-start gap-[24px] border border-line bg-paper p-[28px]',
                className,
            )}
        >
            <div className="flex h-[36px] w-full shrink-0 items-center gap-[12px]">
                <h2 className="min-w-0 flex-1 truncate text-section text-ink">
                    {heading}
                </h2>
                <button
                    type="button"
                    aria-label="Más acciones de la tarea"
                    onClick={onMore}
                    className="flex size-[18px] shrink-0 items-center justify-center rounded-sm text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:text-accent-strong"
                >
                    <FokuMoreIcon className="size-[18px]" />
                </button>
                <button
                    type="button"
                    aria-label="Cerrar detalle de la tarea"
                    onClick={onClose}
                    className="flex size-[18px] shrink-0 items-center justify-center rounded-sm text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-paper active:text-accent-strong"
                >
                    <FokuXIcon className="size-[18px]" />
                </button>
            </div>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <div className="flex w-full shrink-0 items-center gap-[12px]">
                <FokuCheckbox
                    checked={isCompleted}
                    onCheckedChange={handleCompletedChange}
                    aria-label={
                        isCompleted
                            ? 'Marcar tarea como pendiente'
                            : 'Marcar tarea como completada'
                    }
                />
                <h3
                    className={cn(
                        'min-w-0 flex-1 text-[23px] leading-[30px] font-bold tracking-[-0.03em]',
                        isCompleted ? 'text-sub line-through' : 'text-ink',
                    )}
                >
                    {title}
                </h3>
            </div>

            {description && (
                <p className="w-full shrink-0 text-[15px] leading-[21px] tracking-[-0.01em] text-sub">
                    {description}
                </p>
            )}

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <PropertyRow
                icon={<FokuFolderIcon className="size-[18px]" />}
                label="Proyecto"
                onSelect={() => onPropertySelect?.('project')}
            >
                <span className="shrink-0 text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink">
                    {project}
                </span>
            </PropertyRow>

            <PropertyRow
                icon={<FokuTagIcon className="size-[18px]" />}
                label="Categoría"
                onSelect={() => onPropertySelect?.('category')}
            >
                <span className="shrink-0 text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink">
                    {category ?? 'Sin categoría'}
                </span>
            </PropertyRow>

            <PropertyRow
                icon={<FokuCalendarIcon className="size-[18px]" />}
                label="Vencimiento"
                onSelect={() => onPropertySelect?.('dueDate')}
            >
                <span className="shrink-0 text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink">
                    {dueDate ?? 'Sin vencimiento'}
                </span>
            </PropertyRow>

            <PropertyRow
                icon={<FokuProgressIcon className="size-[18px]" />}
                label="Estado"
                onSelect={() => onPropertySelect?.('status')}
            >
                <FokuTaskStatusBadge value={status} />
            </PropertyRow>

            <PropertyRow
                icon={<FokuFlagIcon className="size-[18px]" />}
                label="Prioridad"
                onSelect={() => onPropertySelect?.('priority')}
            >
                <FokuPriorityBadge value={priority} />
            </PropertyRow>

            <PropertyRow
                icon={<FokuTargetIcon className="size-[18px]" />}
                label="Importancia"
                onSelect={() => onPropertySelect?.('importance')}
            >
                <span className="shrink-0 text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink">
                    {important ? 'Importante' : 'No importante'}
                </span>
            </PropertyRow>

            <PropertyRow
                icon={<FokuBoltIcon className="size-[18px]" />}
                label="Urgencia"
                onSelect={() => onPropertySelect?.('urgency')}
            >
                <span className="shrink-0 text-[14px] leading-[20px] font-semibold whitespace-nowrap text-ink">
                    {urgent ? 'Urgente' : 'No urgente'}
                </span>
            </PropertyRow>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <div className="flex min-h-0 w-full flex-1 flex-col gap-[10px]">
                <label
                    htmlFor={notesId}
                    className="shrink-0 text-[15px] leading-[21px] font-semibold tracking-[-0.01em] text-ink"
                >
                    Notas adicionales
                </label>
                <textarea
                    id={notesId}
                    value={notesValue}
                    onChange={(event) => handleNotesChange(event.target.value)}
                    placeholder="Añadir notas…"
                    className="h-[105px] w-full shrink-0 resize-none rounded-lg border border-line bg-bg p-[14px] text-[14px] leading-[20px] text-sub transition-colors outline-none placeholder:text-muted-ink focus:border-brand"
                />
            </div>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <div className="flex h-[42px] w-full shrink-0 items-center gap-[12px]">
                <FokuButton
                    variant="secondary"
                    icon={null}
                    onClick={onCancel}
                    className="h-[42px] flex-1 border-line px-[14px]"
                >
                    Cancelar
                </FokuButton>
                <FokuButton
                    icon={<FokuCheckIcon className="size-[17px]" />}
                    loading={saving}
                    onClick={onSave}
                    className="h-[42px] flex-1 px-[14px]"
                >
                    Guardar cambios
                </FokuButton>
            </div>
        </section>
    );
}
