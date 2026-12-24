import { Head } from '@inertiajs/react';
import { useState } from 'react';
import avatarLucia from '@/assets/foku/avatar-lucia.png';
import {
    FokuAvatar,
    FokuBookIcon,
    FokuBrand,
    FokuButton,
    FokuCheckbox,
    FokuContextMenu,
    FokuCopyIcon,
    FokuEditIcon,
    FokuEmptyState,
    FokuFlagIcon,
    FokuFocusLandscape,
    FokuFolderIcon,
    FokuInput,
    FokuLayersIcon,
    FokuNavItem,
    FokuNewTaskModal,
    FokuPenIcon,
    FokuPomodoroCard,
    FokuPriorityBadge,
    FokuProgress,
    FokuProjectCard,
    FokuProjectPicker,
    FokuSelect,
    FokuSidebar,
    FokuTaskCard,
    FokuTaskDetailPanel,
    FokuTaskStatusBadge,
    FokuToast,
    FokuTooltip,
    FokuTopbar,
    FokuTrashIcon,
} from '@/components/foku';
import type {
    FokuContextMenuItem,
    FokuPriority,
    FokuProjectPickerOption,
    FokuSelectOption,
    FokuSidebarPreference,
    FokuState,
    FokuTaskStatus,
} from '@/components/foku';

const states: { value: FokuState; label: string }[] = [
    { value: 'normal', label: 'Normal' },
    { value: 'hover', label: 'Hover' },
    { value: 'focus', label: 'Focus' },
    { value: 'active', label: 'Active' },
    { value: 'disabled', label: 'Disabled' },
    { value: 'loading', label: 'Loading' },
];

const buttonVariants = ['primary', 'secondary', 'tertiary'] as const;

const priorities: FokuPriority[] = ['Alta', 'Media', 'Baja'];

const taskStatuses: FokuTaskStatus[] = [
    'Pendiente',
    'En progreso',
    'Completada',
];

const progressValues = [0, 25, 50, 75, 100];

const projectOptions: FokuSelectOption[] = [
    { value: 'tesis', label: 'Tesis de grado' },
    { value: 'portafolio', label: 'Rediseño del portafolio' },
    { value: 'estadistica', label: 'Curso de estadística' },
    { value: 'archivado', label: 'Proyecto archivado', disabled: true },
];

const projectPickerOptions: FokuProjectPickerOption[] = [
    { value: 'portafolio-web', label: 'Portafolio web', tone: 'accent' },
    { value: 'tesis-de-grado', label: 'Tesis de grado', tone: 'blue' },
    { value: 'identidad-nube', label: 'Identidad Nube', tone: 'orange' },
];

const contextMenuItems: FokuContextMenuItem[] = [
    {
        id: 'edit',
        label: 'Editar tarea',
        icon: <FokuEditIcon className="size-4" />,
    },
    {
        id: 'move',
        label: 'Mover a proyecto',
        icon: <FokuFolderIcon className="size-4" />,
        submenu: true,
    },
    {
        id: 'priority',
        label: 'Cambiar prioridad',
        icon: <FokuFlagIcon className="size-4" />,
        submenu: true,
    },
    {
        id: 'duplicate',
        label: 'Duplicar',
        icon: <FokuCopyIcon className="size-4" />,
    },
    {
        id: 'delete',
        label: 'Eliminar',
        icon: <FokuTrashIcon className="size-4" />,
        tone: 'destructive',
    },
];

export default function DesignSystem() {
    const [dark, setDark] = useState(
        () =>
            typeof document !== 'undefined' &&
            document.documentElement.classList.contains('dark'),
    );
    const [toasts, setToasts] = useState({ success: true, error: true });
    const [activeNavId, setActiveNavId] = useState<string | undefined>();
    const [activeProjectId, setActiveProjectId] = useState<
        string | undefined
    >();
    const [activePreference, setActivePreference] = useState<
        FokuSidebarPreference | undefined
    >();
    const [categoriesOpen, setCategoriesOpen] = useState(false);
    const [showNotificationDot, setShowNotificationDot] = useState(true);

    const toggleDark = () => {
        const next = !dark;

        setDark(next);
        document.documentElement.classList.toggle('dark', next);
    };

    const restoreToasts = () => {
        setToasts({ success: true, error: true });
    };

    return (
        <>
            <Head title="Sistema de diseño — Componentes" />
            <div className="min-h-screen w-full bg-bg px-4 py-6 text-ink">
                <div className="mx-auto flex w-full max-w-[1250px] flex-col gap-4">
                    <div className="flex justify-end gap-2">
                        {(!toasts.success || !toasts.error) && (
                            <button
                                type="button"
                                onClick={restoreToasts}
                                className="inline-flex h-9 items-center rounded-md border border-line bg-paper px-3 text-action text-ink transition-colors hover:bg-soft"
                            >
                                Restaurar avisos
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={toggleDark}
                            className="inline-flex h-9 items-center rounded-md border border-line bg-paper px-3 text-action text-ink transition-colors hover:bg-soft"
                        >
                            {dark ? 'Modo claro' : 'Modo oscuro'}
                        </button>
                    </div>

                    <div className="overflow-x-auto rounded-3xl bg-paper shadow-card">
                        <div className="min-w-[1250px] p-[44px]">
                            <div className="flex flex-col gap-[26px]">
                                <h1 className="text-title text-ink">
                                    Controles e interacción
                                </h1>

                                <div className="grid grid-cols-6 gap-x-1">
                                    {states.map((state) => (
                                        <span
                                            key={state.value}
                                            className="text-meta leading-[19px] font-semibold text-sub"
                                        >
                                            {state.label}
                                        </span>
                                    ))}
                                </div>

                                <div className="flex flex-col gap-4">
                                    {buttonVariants.map((variant) => (
                                        <div
                                            key={variant}
                                            className="grid grid-cols-6 gap-x-1"
                                        >
                                            {states.map(({ value }) => (
                                                <FokuButton
                                                    key={value}
                                                    variant={variant}
                                                    state={value}
                                                    className="w-[150px]"
                                                >
                                                    {value === 'loading'
                                                        ? 'Creando…'
                                                        : 'Nueva tarea'}
                                                </FokuButton>
                                            ))}
                                        </div>
                                    ))}
                                </div>

                                <h2 className="text-section text-ink">
                                    Entrada de datos
                                </h2>

                                <div className="flex flex-col gap-3">
                                    <div className="grid grid-cols-6 gap-x-1">
                                        {states.map(({ value }) => (
                                            <FokuInput
                                                key={value}
                                                state={value}
                                                placeholder="Título de tarea"
                                                defaultValue={
                                                    value === 'active'
                                                        ? 'Revisar notas'
                                                        : undefined
                                                }
                                                aria-label={`Campo de texto — ${value}`}
                                                className="w-[174px]"
                                            />
                                        ))}
                                    </div>
                                    <div className="grid grid-cols-6 gap-x-1">
                                        {states.map(({ value }) => (
                                            <FokuSelect
                                                key={value}
                                                state={value}
                                                options={projectOptions}
                                                placeholder="Proyecto"
                                                defaultValue={
                                                    value === 'active'
                                                        ? 'tesis'
                                                        : undefined
                                                }
                                                aria-label={`Selector — ${value}`}
                                                className="w-[174px]"
                                            />
                                        ))}
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-x-9 gap-y-4">
                                    <div className="flex items-center gap-[18px]">
                                        {states.map(({ value }) => (
                                            <FokuCheckbox
                                                key={value}
                                                state={value}
                                                aria-label={`Checkbox — ${value}`}
                                            />
                                        ))}
                                    </div>
                                    <div className="flex items-center gap-2.5">
                                        {priorities.map((value) => (
                                            <FokuPriorityBadge
                                                key={value}
                                                value={value}
                                            />
                                        ))}
                                    </div>
                                    <div className="flex items-center gap-2.5">
                                        {taskStatuses.map((value) => (
                                            <FokuTaskStatusBadge
                                                key={value}
                                                value={value}
                                            />
                                        ))}
                                    </div>
                                </div>

                                <h2 className="text-section text-ink">
                                    Navegación y progreso
                                </h2>

                                <div className="grid grid-cols-6 gap-x-1">
                                    {states.map(({ value }) => (
                                        <FokuNavItem
                                            key={value}
                                            state={value}
                                            className="w-[184px]"
                                        >
                                            Inicio
                                        </FokuNavItem>
                                    ))}
                                </div>

                                <div className="flex flex-wrap items-start gap-x-[30px] gap-y-4">
                                    {progressValues.map((value) => (
                                        <FokuProgress
                                            key={value}
                                            value={value}
                                            className="w-[192px]"
                                        />
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <section className="min-w-[1250px] bg-bg p-10">
                            <div className="flex w-[1170px] flex-col gap-7">
                                <h2 className="text-[30px] leading-[38px] font-bold tracking-[-0.03em] text-ink">
                                    Tarjetas y mensajes
                                </h2>

                                <div className="grid grid-cols-3 gap-[18px]">
                                    <FokuProjectCard
                                        name="Portafolio web"
                                        completedTasks={6}
                                        totalTasks={10}
                                        dueDate="28 dic"
                                        progress={60}
                                        tone="brand"
                                        icon={
                                            <FokuLayersIcon className="size-[20.9px]" />
                                        }
                                    />
                                    <FokuProjectCard
                                        name="Tesis de grado"
                                        completedTasks={4}
                                        totalTasks={7}
                                        dueDate="30 dic"
                                        progress={57}
                                        tone="blue"
                                        icon={
                                            <FokuBookIcon className="size-[20.9px]" />
                                        }
                                    />
                                    <FokuProjectCard
                                        name="Identidad Nube"
                                        completedTasks={2}
                                        totalTasks={5}
                                        dueDate="29 dic"
                                        progress={40}
                                        tone="gold"
                                        icon={
                                            <FokuPenIcon className="size-[20.9px]" />
                                        }
                                    />
                                </div>

                                <div className="grid grid-cols-3 gap-[18px]">
                                    <FokuTaskCard
                                        title="Entregar propuesta de diseño"
                                        priority="Alta"
                                        project="Identidad Nube"
                                        projectTone="gold"
                                        category="Freelance"
                                        dueDate="Hoy · 15:00"
                                    />
                                    <FokuTaskCard
                                        title="Preparar casos de estudio"
                                        priority="Media"
                                        project="Portafolio web"
                                        projectTone="lilac"
                                        category="Personal"
                                        dueDate="Mañana · 10:00"
                                    />
                                    <FokuTaskCard
                                        title="Diseñar la navegación"
                                        priority="Alta"
                                        project="Portafolio web"
                                        projectTone="lilac"
                                        category="Personal"
                                        dueDate="Hoy · 10:00"
                                        defaultCompleted
                                    />
                                </div>

                                <div className="flex w-[1150px] items-start gap-5">
                                    <div className="flex w-[380px] shrink-0 flex-col gap-5">
                                        {toasts.success && (
                                            <FokuToast
                                                variant="success"
                                                message="Tarea creada"
                                                onClose={() =>
                                                    setToasts((current) => ({
                                                        ...current,
                                                        success: false,
                                                    }))
                                                }
                                            />
                                        )}
                                        {toasts.error && (
                                            <FokuToast
                                                variant="error"
                                                message="No se guardaron los cambios"
                                                onClose={() =>
                                                    setToasts((current) => ({
                                                        ...current,
                                                        error: false,
                                                    }))
                                                }
                                            />
                                        )}
                                        <FokuTooltip>
                                            Crear tarea rápida
                                        </FokuTooltip>
                                    </div>

                                    <FokuContextMenu items={contextMenuItems} />

                                    <FokuEmptyState
                                        title="Tu bandeja está al día"
                                        description="Anota una idea o tarea y organízala más tarde."
                                        actionLabel="Nueva tarea"
                                    />
                                </div>
                            </div>
                        </section>
                    </div>

                    <div className="overflow-x-auto">
                        <section
                            aria-label="Crear y editar"
                            className="flex w-[1132px] items-start gap-[32px] rounded-3xl bg-bg p-[40px]"
                        >
                            <h2 className="sr-only">Crear y editar</h2>
                            <FokuTaskDetailPanel
                                title="Entregar propuesta de diseño"
                                description="Revisar el alcance y enviar el PDF final."
                                project="Identidad Nube"
                                category="Freelance"
                                dueDate="Hoy, 15:00"
                                status="En progreso"
                                priority="Alta"
                                important
                                urgent
                                defaultNotes="Incluir las dos alternativas de portada y comprobar los enlaces antes del envío."
                                className="shrink-0"
                            />
                            <div className="flex w-[560px] shrink-0 flex-col items-start gap-[28px]">
                                <FokuNewTaskModal
                                    defaultTitle="Preparar presentación"
                                    className="shrink-0"
                                />
                                <FokuProjectPicker
                                    options={projectPickerOptions}
                                    defaultValue="identidad-nube"
                                    className="shrink-0"
                                />
                            </div>
                        </section>
                    </div>

                    <div className="overflow-x-auto">
                        <section
                            aria-label="Navegación · Escritorio"
                            className="flex h-[1088px] w-[1536px] items-start gap-[32px] rounded-[20px] bg-bg p-[32px]"
                        >
                            <h2 className="sr-only">Navegación · Escritorio</h2>
                            <FokuSidebar
                                activeNavId={activeNavId}
                                onNavigate={setActiveNavId}
                                activeProjectId={activeProjectId}
                                onSelectProject={setActiveProjectId}
                                activePreference={activePreference}
                                onSelectPreference={setActivePreference}
                                categoriesOpen={categoriesOpen}
                                onToggleCategories={() =>
                                    setCategoriesOpen((open) => !open)
                                }
                                user={{
                                    name: 'Lucía Torres',
                                    subtitle: 'Espacio personal',
                                    avatarSrc: avatarLucia,
                                }}
                            />
                            <div className="flex w-[1192px] shrink-0 flex-col items-start gap-[32px]">
                                <FokuTopbar
                                    title="Inicio"
                                    showNotificationDot={showNotificationDot}
                                    onNotifications={() =>
                                        setShowNotificationDot(
                                            (visible) => !visible,
                                        )
                                    }
                                />
                                <FokuPomodoroCard />
                            </div>
                        </section>
                    </div>

                    <div className="overflow-x-auto">
                        <section
                            aria-label="Foku · Identidad y recursos"
                            className="flex h-[236px] w-[1250px] shrink-0 items-center gap-[44px] rounded-[22px] bg-paper px-[36px] py-[20px]"
                        >
                            <h2 className="sr-only">
                                Foku · Identidad y recursos
                            </h2>
                            <div className="flex min-w-0 flex-1 flex-col items-start gap-[12px]">
                                <FokuBrand />
                                <p className="text-[14px] leading-[20px] font-medium whitespace-nowrap text-sub">
                                    Símbolo y nombre
                                </p>
                            </div>
                            <div className="flex w-[195px] shrink-0 flex-col items-start gap-[14px]">
                                <FokuAvatar src={avatarLucia} alt="" />
                                <p className="text-[14px] leading-[20px] font-medium whitespace-nowrap text-sub">
                                    Avatar de perfil
                                </p>
                            </div>
                            <FokuFocusLandscape className="shrink-0" />
                        </section>
                    </div>

                    <div className="overflow-x-auto">
                        <section
                            aria-label="Enfoque · Temas y estados"
                            className="flex h-[236px] w-[1536px] shrink-0 items-center gap-[30px] rounded-[22px] bg-bg px-[38px] py-[24px]"
                        >
                            <h2 className="sr-only">
                                Enfoque · Temas y estados
                            </h2>
                            <div className="flex min-w-0 flex-1 flex-col items-start gap-[6px]">
                                <p className="text-[22px] leading-[29px] font-bold tracking-[-0.03em] whitespace-nowrap text-ink">
                                    Modo concentración
                                </p>
                                <p className="text-[14px] leading-[20px] font-medium whitespace-pre text-sub">
                                    {'25 min de enfoque  /  5 min de pausa'}
                                </p>
                            </div>
                            <FokuPomodoroCard tone="dark" status="idle" />
                            <FokuPomodoroCard
                                tone="light"
                                status="running"
                                time="18:42"
                            />
                        </section>
                    </div>
                </div>
            </div>
        </>
    );
}
