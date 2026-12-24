import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { FokuAvatar } from './avatar';
import { FokuBrand } from './brand';
import {
    FokuBoardIcon,
    FokuCalendarIcon,
    FokuChevronDownIcon,
    FokuChevronRightIcon,
    FokuFolderIcon,
    FokuGridIcon,
    FokuHelpIcon,
    FokuHomeIcon,
    FokuInboxIcon,
    FokuMoonIcon,
    FokuPanelIcon,
    FokuPlusIcon,
    FokuSearchIcon,
    FokuSettingsIcon,
    FokuSwapIcon,
    FokuTagIcon,
    FokuTaskIcon,
} from './icons';

export type FokuSidebarNavItem = {
    id: string;
    label: string;
    icon?: ReactNode;
    badge?: number | string;
};

export type FokuSidebarProjectTone = 'accent' | 'blue' | 'orange';

export type FokuSidebarProject = {
    id: string;
    name: string;
    tone?: FokuSidebarProjectTone;
};

export type FokuSidebarPreference = 'settings' | 'appearance' | 'help';

export type FokuSidebarUser = {
    name: string;
    subtitle?: string;
    avatarSrc?: string;
    avatarAlt?: string;
};

type FokuSidebarProps = {
    navItems?: FokuSidebarNavItem[];
    activeNavId?: string;
    onNavigate?: (id: string) => void;
    projects?: FokuSidebarProject[];
    activeProjectId?: string;
    onSelectProject?: (id: string) => void;
    user?: FokuSidebarUser;
    activePreference?: FokuSidebarPreference;
    onSelectPreference?: (id: FokuSidebarPreference) => void;
    categoriesOpen?: boolean;
    onToggleCategories?: () => void;
    searchLabel?: string;
    searchShortcut?: string;
    onSearch?: () => void;
    onTogglePanel?: () => void;
    onCreateCategory?: () => void;
    onCreateProject?: () => void;
    onSelectUser?: () => void;
    className?: string;
};

const defaultNavItems: FokuSidebarNavItem[] = [
    {
        id: 'home',
        label: 'Inicio',
        icon: <FokuHomeIcon className="size-[19px]" />,
    },
    {
        id: 'inbox',
        label: 'Bandeja de entrada',
        icon: <FokuInboxIcon className="size-[19px]" />,
        badge: 4,
    },
    {
        id: 'tasks',
        label: 'Mis tareas',
        icon: <FokuTaskIcon className="size-[19px]" />,
        badge: 10,
    },
    {
        id: 'projects',
        label: 'Proyectos',
        icon: <FokuFolderIcon className="size-[19px]" />,
    },
    {
        id: 'eisenhower',
        label: 'Matriz de Eisenhower',
        icon: <FokuGridIcon className="size-[19px]" />,
    },
    {
        id: 'kanban',
        label: 'Kanban',
        icon: <FokuBoardIcon className="size-[19px]" />,
    },
    {
        id: 'calendar',
        label: 'Calendario',
        icon: <FokuCalendarIcon className="size-[19px]" />,
    },
];

const defaultProjects: FokuSidebarProject[] = [
    { id: 'portafolio-web', name: 'Portafolio web', tone: 'accent' },
    { id: 'tesis-de-grado', name: 'Tesis de grado', tone: 'blue' },
    { id: 'identidad-nube', name: 'Identidad Nube', tone: 'orange' },
];

const defaultUser: FokuSidebarUser = {
    name: 'Lucía Torres',
    subtitle: 'Espacio personal',
};

const projectToneClasses: Record<FokuSidebarProjectTone, string> = {
    accent: 'text-accent-strong',
    blue: 'text-blue',
    orange: 'text-orange',
};

const preferenceItems: {
    id: FokuSidebarPreference;
    label: string;
    icon: ReactNode;
    trailing?: ReactNode;
}[] = [
    {
        id: 'settings',
        label: 'Configuración',
        icon: <FokuSettingsIcon className="size-[19px]" />,
    },
    {
        id: 'appearance',
        label: 'Apariencia',
        icon: <FokuMoonIcon className="size-[19px]" />,
        trailing: <FokuChevronRightIcon className="size-[15px]" />,
    },
    {
        id: 'help',
        label: 'Ayuda',
        icon: <FokuHelpIcon className="size-[19px]" />,
    },
];

type SidebarRowProps = {
    icon: ReactNode;
    children: ReactNode;
    active?: boolean;
    badge?: number | string;
    onClick?: () => void;
    trailing?: ReactNode;
    ariaExpanded?: boolean;
    ariaCurrent?: 'page';
};

function SidebarRow({
    icon,
    children,
    active = false,
    badge,
    onClick,
    trailing,
    ariaExpanded,
    ariaCurrent,
}: SidebarRowProps) {
    const hasBadge = badge !== undefined && badge !== null;

    return (
        <button
            type="button"
            onClick={onClick}
            aria-expanded={ariaExpanded}
            aria-current={ariaCurrent}
            className={cn(
                'group flex h-[40px] w-full shrink-0 items-center rounded-[9px] text-[14px] leading-[20px] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset',
                active
                    ? 'bg-violet font-semibold text-accent-strong'
                    : 'font-medium text-ink hover:bg-soft',
                hasBadge
                    ? 'gap-[8px] pr-[8px] pl-[12px]'
                    : 'gap-[12px] px-[12px]',
            )}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'flex size-[19px] shrink-0 items-center justify-center transition-colors',
                    active
                        ? 'text-accent-strong'
                        : 'text-sub group-hover:text-ink',
                )}
            >
                {icon}
            </span>
            <span className="min-w-0 flex-1 truncate text-left">
                {children}
            </span>
            {hasBadge && (
                <span className="flex h-[24px] shrink-0 items-center justify-center rounded-[6px] bg-soft px-[8px] text-[12px] leading-[18px] font-semibold text-sub">
                    {badge}
                </span>
            )}
            {trailing && (
                <span
                    aria-hidden="true"
                    className="flex size-[15px] shrink-0 items-center justify-center text-sub"
                >
                    {trailing}
                </span>
            )}
        </button>
    );
}

type SidebarSectionHeaderProps = {
    label: string;
    addLabel: string;
    onAdd?: () => void;
};

function SidebarSectionHeader({
    label,
    addLabel,
    onAdd,
}: SidebarSectionHeaderProps) {
    return (
        <div className="flex h-[26px] w-full shrink-0 items-center gap-[8px] px-[12px]">
            <span className="min-w-0 flex-1 text-[12px] leading-[18px] font-semibold tracking-[0.05em] text-muted-ink uppercase">
                {label}
            </span>
            <button
                type="button"
                aria-label={addLabel}
                onClick={onAdd}
                className="flex size-[16px] shrink-0 items-center justify-center rounded-[4px] text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand active:text-accent-strong"
            >
                <FokuPlusIcon className="size-[16px]" />
            </button>
        </div>
    );
}

export function FokuSidebar({
    navItems = defaultNavItems,
    activeNavId,
    onNavigate,
    projects = defaultProjects,
    activeProjectId,
    onSelectProject,
    user = defaultUser,
    activePreference,
    onSelectPreference,
    categoriesOpen = false,
    onToggleCategories,
    searchLabel = 'Buscar',
    searchShortcut = 'Ctrl K',
    onSearch,
    onTogglePanel,
    onCreateCategory,
    onCreateProject,
    onSelectUser,
    className,
}: FokuSidebarProps) {
    return (
        <aside
            aria-label="Navegación principal"
            className={cn(
                'flex h-[1024px] w-[248px] shrink-0 flex-col items-start gap-[20px] border-r border-line bg-paper px-[16px] py-[22px]',
                className,
            )}
        >
            <div className="flex h-[38px] w-full shrink-0 items-center gap-[9px] px-[10px]">
                <FokuBrand size="compact" className="min-w-0 flex-1" />
                <button
                    type="button"
                    aria-label="Alternar barra lateral"
                    onClick={onTogglePanel}
                    className="flex size-[19px] shrink-0 items-center justify-center rounded-[4px] text-sub transition-colors outline-none hover:text-ink focus-visible:ring-2 focus-visible:ring-brand active:text-accent-strong"
                >
                    <FokuPanelIcon className="size-[19px]" />
                </button>
            </div>

            <button
                type="button"
                aria-keyshortcuts="Control+K"
                onClick={onSearch}
                className="flex h-[40px] w-full shrink-0 items-center gap-[9px] rounded-[9px] border border-line bg-bg px-[12px] text-left transition-colors outline-none hover:bg-soft focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset"
            >
                <FokuSearchIcon className="size-[18px] shrink-0 text-sub" />
                <span className="min-w-0 flex-1 truncate text-[14px] leading-[20px] font-medium text-sub">
                    {searchLabel}
                </span>
                <kbd className="flex h-[22px] shrink-0 items-center rounded-[5px] border border-line bg-paper px-[6px] font-sans text-[11px] leading-[18px] font-medium text-sub">
                    {searchShortcut}
                </kbd>
            </button>

            <nav
                aria-label="Menú principal"
                className="flex w-full shrink-0 flex-col items-start gap-[4px]"
            >
                {navItems.map((item) => (
                    <SidebarRow
                        key={item.id}
                        icon={
                            item.icon ?? (
                                <FokuHomeIcon className="size-[19px]" />
                            )
                        }
                        active={activeNavId === item.id}
                        ariaCurrent={
                            activeNavId === item.id ? 'page' : undefined
                        }
                        badge={item.badge}
                        onClick={() => onNavigate?.(item.id)}
                    >
                        {item.label}
                    </SidebarRow>
                ))}
            </nav>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <div className="flex w-full shrink-0 flex-col items-start gap-[6px]">
                <SidebarSectionHeader
                    label="Organización"
                    addLabel="Añadir categoría"
                    onAdd={onCreateCategory}
                />
                <SidebarRow
                    icon={<FokuTagIcon className="size-[19px]" />}
                    ariaExpanded={categoriesOpen}
                    onClick={onToggleCategories}
                    trailing={
                        <FokuChevronDownIcon
                            className={cn(
                                'size-[15px] transition-transform',
                                categoriesOpen && 'rotate-180',
                            )}
                        />
                    }
                >
                    Categorías
                </SidebarRow>
            </div>

            <div className="flex min-h-0 w-full flex-1 flex-col items-start gap-[4px]">
                <SidebarSectionHeader
                    label="Proyectos recientes"
                    addLabel="Añadir proyecto"
                    onAdd={onCreateProject}
                />
                {projects.map((project) => {
                    const active = activeProjectId === project.id;
                    const tone = project.tone ?? 'accent';

                    return (
                        <button
                            key={project.id}
                            type="button"
                            aria-current={active ? 'page' : undefined}
                            onClick={() => onSelectProject?.(project.id)}
                            className={cn(
                                'group flex h-[37px] w-full shrink-0 items-center gap-[12px] rounded-[9px] px-[13px] text-left text-[14px] leading-[20px] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset',
                                active
                                    ? 'bg-violet font-semibold text-accent-strong'
                                    : 'font-medium text-ink hover:bg-soft',
                            )}
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'flex size-[17px] shrink-0 items-center justify-center',
                                    projectToneClasses[tone],
                                )}
                            >
                                <FokuFolderIcon className="size-[17px]" />
                            </span>
                            <span className="min-w-0 flex-1 truncate">
                                {project.name}
                            </span>
                        </button>
                    );
                })}
            </div>

            <div className="flex w-full shrink-0 flex-col items-start gap-px">
                {preferenceItems.map((item) => {
                    const active = activePreference === item.id;

                    return (
                        <SidebarRow
                            key={item.id}
                            icon={item.icon}
                            active={active}
                            trailing={item.trailing}
                            onClick={() => onSelectPreference?.(item.id)}
                        >
                            {item.label}
                        </SidebarRow>
                    );
                })}
            </div>

            <div className="h-px w-full shrink-0 bg-line" aria-hidden="true" />

            <button
                type="button"
                onClick={onSelectUser}
                className="flex h-[44px] w-full shrink-0 items-center gap-[11px] rounded-[9px] px-[8px] text-left transition-colors outline-none hover:bg-soft focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset"
            >
                <FokuAvatar
                    name={user.name}
                    src={user.avatarSrc}
                    alt={user.avatarAlt ?? ''}
                />
                <span className="flex min-w-0 flex-1 flex-col items-start gap-px">
                    <span className="w-full truncate text-[14px] leading-[20px] font-semibold text-ink">
                        {user.name}
                    </span>
                    {user.subtitle && (
                        <span className="w-full truncate text-[12px] leading-[18px] font-medium text-sub">
                            {user.subtitle}
                        </span>
                    )}
                </span>
                <FokuSwapIcon
                    aria-hidden="true"
                    className="size-[18px] shrink-0 text-sub"
                />
            </button>
        </aside>
    );
}
