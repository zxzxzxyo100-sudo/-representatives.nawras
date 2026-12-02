import { motion } from 'framer-motion';
import { ChevronLeft, LogOut, Package2 } from 'lucide-react';
import { NAV_ITEMS } from '@/config/navigation';
import { cn } from '@/utils/cn';

interface SidebarProps {
  collapsed: boolean;
  activeId: string;
  onToggle: () => void;
  onNavigate: (id: string) => void;
}

export function Sidebar({ collapsed, activeId, onToggle, onNavigate }: SidebarProps) {
  return (
    <motion.aside
      initial={false}
      animate={{ width: collapsed ? 72 : 260 }}
      transition={{ duration: 0.25, ease: [0.4, 0, 0.2, 1] }}
      className="relative z-30 flex h-full shrink-0 flex-col overflow-hidden bg-sidebar text-white"
      aria-label="القائمة الجانبية"
    >
      {/* Brand */}
      <div className="flex h-16 items-center gap-3 border-b border-white/10 px-4">
        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-accent/20">
          <Package2 className="h-5 w-5 text-accent" strokeWidth={2.2} />
        </div>
        <motion.div
          initial={false}
          animate={{ opacity: collapsed ? 0 : 1, width: collapsed ? 0 : 'auto' }}
          transition={{ duration: 0.2 }}
          className="overflow-hidden whitespace-nowrap"
        >
          <p className="text-sm font-bold tracking-tight">Captain</p>
          <p className="text-[11px] text-white/50">لوحة الإدارة</p>
        </motion.div>
      </div>

      {/* Navigation */}
      <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        {NAV_ITEMS.map((item) => {
          const Icon = item.icon;
          const isActive = activeId === item.id;

          return (
            <button
              key={item.id}
              type="button"
              onClick={() => onNavigate(item.id)}
              title={collapsed ? item.label : undefined}
              className={cn(
                'group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                isActive
                  ? 'bg-sidebar-active text-white shadow-sm'
                  : 'text-white/70 hover:bg-sidebar-hover hover:text-white',
              )}
            >
              <Icon
                className={cn('h-5 w-5 shrink-0', isActive ? 'text-accent' : 'text-white/60 group-hover:text-white')}
                strokeWidth={2}
              />
              <motion.span
                initial={false}
                animate={{ opacity: collapsed ? 0 : 1, width: collapsed ? 0 : 'auto' }}
                transition={{ duration: 0.2 }}
                className="overflow-hidden whitespace-nowrap"
              >
                {item.label}
              </motion.span>
              {item.badge && !collapsed && (
                <span className="mr-auto rounded-full bg-accent/20 px-2 py-0.5 text-[10px] font-semibold text-accent">
                  {item.badge}
                </span>
              )}
            </button>
          );
        })}
      </nav>

      {/* Footer */}
      <div className="border-t border-white/10 p-3">
        <button
          type="button"
          className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-white/60 transition-colors hover:bg-sidebar-hover hover:text-white"
          title="تسجيل الخروج"
        >
          <LogOut className="h-5 w-5 shrink-0" strokeWidth={2} />
          <motion.span
            initial={false}
            animate={{ opacity: collapsed ? 0 : 1, width: collapsed ? 0 : 'auto' }}
            transition={{ duration: 0.2 }}
            className="overflow-hidden whitespace-nowrap"
          >
            تسجيل الخروج
          </motion.span>
        </button>
      </div>

      {/* Collapse toggle */}
      <button
        type="button"
        onClick={onToggle}
        aria-label={collapsed ? 'توسيع القائمة' : 'طي القائمة'}
        className="absolute -left-3 top-20 z-40 flex h-6 w-6 items-center justify-center rounded-full border border-border bg-surface-elevated text-muted shadow-card transition-colors hover:text-text"
      >
        <motion.span animate={{ rotate: collapsed ? 180 : 0 }} transition={{ duration: 0.25 }}>
          <ChevronLeft className="h-3.5 w-3.5" />
        </motion.span>
      </button>
    </motion.aside>
  );
}
