import { Bell, Menu, Moon, Search, Sun } from 'lucide-react';
import { useTheme } from '@/contexts/ThemeContext';

interface HeaderProps {
  title: string;
  subtitle?: string;
  onMenuClick: () => void;
}

export function Header({ title, subtitle, onMenuClick }: HeaderProps) {
  const { isDark, toggleTheme } = useTheme();

  return (
    <header
      className="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-4 border-b border-border bg-surface-elevated/80 px-4 backdrop-blur-md sm:px-6"
      style={{ boxShadow: 'var(--shadow-header)' }}
    >
      {/* Mobile menu */}
      <button
        type="button"
        onClick={onMenuClick}
        className="flex h-9 w-9 items-center justify-center rounded-lg border border-border text-muted transition-colors hover:bg-surface hover:text-text lg:hidden"
        aria-label="فتح القائمة"
      >
        <Menu className="h-5 w-5" />
      </button>

      {/* Page title (desktop) */}
      <div className="hidden min-w-0 lg:block">
        <h1 className="truncate text-base font-bold text-text">{title}</h1>
        {subtitle && <p className="truncate text-xs text-muted">{subtitle}</p>}
      </div>

      {/* Global search */}
      <div className="relative mx-auto w-full max-w-md flex-1">
        <Search className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
        <input
          type="search"
          placeholder="بحث عام..."
          className="h-10 w-full rounded-xl border border-border bg-surface pr-10 pl-4 text-sm text-text placeholder:text-muted transition-colors focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
        />
      </div>

      {/* Actions */}
      <div className="flex shrink-0 items-center gap-2 sm:gap-3">
        {/* Theme toggle */}
        <button
          type="button"
          onClick={toggleTheme}
          aria-label={isDark ? 'الوضع الفاتح' : 'الوضع الداكن'}
          className="flex h-9 w-9 items-center justify-center rounded-lg border border-border text-muted transition-colors hover:bg-surface hover:text-text"
        >
          {isDark ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
        </button>

        {/* Notifications */}
        <button
          type="button"
          aria-label="الإشعارات"
          className="relative flex h-9 w-9 items-center justify-center rounded-lg border border-border text-muted transition-colors hover:bg-surface hover:text-text"
        >
          <Bell className="h-4 w-4" />
          <span className="absolute top-1.5 left-1.5 h-2 w-2 rounded-full bg-danger ring-2 ring-surface-elevated" />
        </button>

        {/* User profile */}
        <button
          type="button"
          className="flex items-center gap-2.5 rounded-xl border border-border bg-surface px-2 py-1.5 transition-colors hover:border-accent/40 sm:px-3"
        >
          <div className="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-xs font-bold text-white">
            ز
          </div>
          <div className="hidden text-right sm:block">
            <p className="text-xs font-semibold text-text">زيد</p>
            <p className="text-[10px] text-muted">مدير النظام</p>
          </div>
        </button>
      </div>
    </header>
  );
}
