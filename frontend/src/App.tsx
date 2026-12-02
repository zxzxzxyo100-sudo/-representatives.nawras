import { useState } from 'react';
import { DashboardLayout } from '@/components/layout/DashboardLayout';
import { PlaceholderPage } from '@/components/layout/PlaceholderPage';

const PAGE_CONTENT: Record<string, { title: string; description: string }> = {
  overview: {
    title: 'مرحباً بك في لوحة التحكم',
    description: 'هذه الصفحة ستعرض بطاقات الإحصائيات والرسوم البيانية في المرحلة 3.',
  },
  applicants: {
    title: 'المتقدمون',
    description: 'جدول بيانات المتقدمين مع الفلترة والترتيب سيُبنى في المرحلة 2 و3.',
  },
  representatives: {
    title: 'المناديب',
    description: 'إدارة المناديب النشطين والفروع.',
  },
  users: {
    title: 'المستخدمون',
    description: 'إدارة حسابات المسؤولين والصلاحيات.',
  },
  analytics: {
    title: 'التقارير والتحليلات',
    description: 'تقارير الأداء والإيرادات والشحنات.',
  },
  settings: {
    title: 'الإعدادات',
    description: 'تهيئة الاتصال بقاعدة البيانات وإعدادات المزامنة.',
  },
};

function App() {
  const [activePage, setActivePage] = useState('overview');
  const content = PAGE_CONTENT[activePage] ?? PAGE_CONTENT.overview;

  return (
    <DashboardLayout activeId={activePage} onNavigate={setActivePage}>
      {activePage === 'overview' ? (
        <div className="space-y-6">
          {/* Welcome banner */}
          <div
            className="relative overflow-hidden rounded-2xl bg-primary p-6 text-white sm:p-8"
            style={{ boxShadow: 'var(--shadow-card)' }}
          >
            <div className="relative z-10">
              <p className="text-sm font-medium text-white/70">Captain Admin Dashboard</p>
              <h2 className="mt-1 text-2xl font-bold sm:text-3xl">لوحة إدارة احترافية</h2>
              <p className="mt-3 max-w-lg text-sm text-white/80">
                المرحلة 1 مكتملة — الهيكل الأساسي (Sidebar + Header + Main) جاهز.
                أكّد للمتابعة إلى المرحلة 2.
              </p>
            </div>
            <div className="absolute -left-8 -top-8 h-40 w-40 rounded-full bg-white/5" />
            <div className="absolute -bottom-12 -right-6 h-56 w-56 rounded-full bg-white/5" />
          </div>

          <PlaceholderPage title={content.title} description={content.description} />
        </div>
      ) : (
        <PlaceholderPage title={content.title} description={content.description} />
      )}
    </DashboardLayout>
  );
}

export default App;
