import { AnimatePresence, motion } from 'framer-motion';
import { useCallback, useState, type ReactNode } from 'react';
import { Header } from './Header';
import { Sidebar } from './Sidebar';
import { NAV_ITEMS } from '@/config/navigation';

interface DashboardLayoutProps {
  children: ReactNode;
  activeId?: string;
  onNavigate?: (id: string) => void;
}

const PAGE_META: Record<string, { title: string; subtitle: string }> = {
  overview: { title: 'نظرة عامة', subtitle: 'لوحة التحكم الرئيسية' },
  applicants: { title: 'المتقدمون', subtitle: 'إدارة طلبات التقديم' },
  representatives: { title: 'المناديب', subtitle: 'إدارة المناديب النشطين' },
  users: { title: 'المستخدمون', subtitle: 'إدارة حسابات النظام' },
  analytics: { title: 'التقارير', subtitle: 'التحليلات والإحصائيات' },
  settings: { title: 'الإعدادات', subtitle: 'تهيئة النظام' },
};

export function DashboardLayout({
  children,
  activeId = 'overview',
  onNavigate,
}: DashboardLayoutProps) {
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);

  const meta = PAGE_META[activeId] ?? PAGE_META.overview;

  const handleNavigate = useCallback(
    (id: string) => {
      onNavigate?.(id);
      setMobileOpen(false);
    },
    [onNavigate],
  );

  return (
    <div className="flex h-dvh overflow-hidden bg-surface">
      {/* Desktop sidebar */}
      <div className="hidden lg:block">
        <Sidebar
          collapsed={collapsed}
          activeId={activeId}
          onToggle={() => setCollapsed((v) => !v)}
          onNavigate={handleNavigate}
        />
      </div>

      {/* Mobile sidebar overlay */}
      <AnimatePresence>
        {mobileOpen && (
          <>
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              transition={{ duration: 0.2 }}
              className="fixed inset-0 z-40 bg-black/50 lg:hidden"
              onClick={() => setMobileOpen(false)}
            />
            <motion.div
              initial={{ x: '100%' }}
              animate={{ x: 0 }}
              exit={{ x: '100%' }}
              transition={{ duration: 0.25, ease: [0.4, 0, 0.2, 1] }}
              className="fixed inset-y-0 right-0 z-50 lg:hidden"
            >
              <Sidebar
                collapsed={false}
                activeId={activeId}
                onToggle={() => setMobileOpen(false)}
                onNavigate={handleNavigate}
              />
            </motion.div>
          </>
        )}
      </AnimatePresence>

      {/* Main area */}
      <div className="flex min-w-0 flex-1 flex-col overflow-hidden">
        <Header
          title={meta.title}
          subtitle={meta.subtitle}
          onMenuClick={() => setMobileOpen(true)}
        />

        <main className="flex-1 overflow-y-auto">
          <AnimatePresence mode="wait">
            <motion.div
              key={activeId}
              initial={{ opacity: 0, y: 8 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -4 }}
              transition={{ duration: 0.2 }}
              className="mx-auto w-full max-w-[1440px] p-4 sm:p-6"
            >
              {children}
            </motion.div>
          </AnimatePresence>
        </main>
      </div>
    </div>
  );
}

export { NAV_ITEMS };
