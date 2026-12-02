import type { LucideIcon } from 'lucide-react';
import {
  LayoutDashboard,
  Users,
  Truck,
  BarChart3,
  Settings,
  ClipboardList,
} from 'lucide-react';

export interface NavItem {
  id: string;
  label: string;
  icon: LucideIcon;
  badge?: string;
}

export const NAV_ITEMS: NavItem[] = [
  { id: 'overview', label: 'نظرة عامة', icon: LayoutDashboard },
  { id: 'applicants', label: 'المتقدمون', icon: ClipboardList },
  { id: 'representatives', label: 'المناديب', icon: Truck },
  { id: 'users', label: 'المستخدمون', icon: Users },
  { id: 'analytics', label: 'التقارير', icon: BarChart3 },
  { id: 'settings', label: 'الإعدادات', icon: Settings },
];
