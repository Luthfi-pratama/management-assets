import {
    ArchiveX,
    ArrowLeftRight,
    Boxes,
    CalendarCheck,
    CircleHelp,
    ClipboardList,
    Database,
    FileBadge,
    FileBarChart,
    LayoutDashboard,
    LucideIcon,
    PackageCheck,
    Palette,
    ScanLine,
    Settings,
    ShieldCheck,
    Stamp,
    Truck,
    UserCog,
    Users,
    Wrench,
} from 'lucide-react';
import React from 'react';

const ICON_MAP: Record<string, LucideIcon> = {
    LayoutDashboard,
    Boxes,
    ScanLine,
    Wrench,
    CalendarCheck,
    PackageCheck,
    ArrowLeftRight,
    Truck,
    ClipboardList,
    ArchiveX,
    Stamp,
    FileBarChart,
    ShieldCheck,
    Database,
    Users,
    UserCog,
    FileBadge,
    Settings,
    Palette,
    CircleHelp,
};

export const DynamicIcon: React.FC<{ name: string; className?: string }> = ({
    name,
    className,
}) => {
    const IconComponent = ICON_MAP[name] || CircleHelp;
    return <IconComponent className={className} />;
};
