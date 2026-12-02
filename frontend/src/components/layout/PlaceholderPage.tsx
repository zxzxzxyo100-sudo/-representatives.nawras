import { motion } from 'framer-motion';

interface PlaceholderPageProps {
  title: string;
  description: string;
}

export function PlaceholderPage({ title, description }: PlaceholderPageProps) {
  return (
    <motion.div
      initial={{ opacity: 0, scale: 0.98 }}
      animate={{ opacity: 1, scale: 1 }}
      className="flex min-h-[60vh] flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-surface-elevated p-12 text-center"
      style={{ boxShadow: 'var(--shadow-card)' }}
    >
      <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-accent-soft">
        <span className="text-2xl">🚀</span>
      </div>
      <h2 className="text-xl font-bold text-text">{title}</h2>
      <p className="mt-2 max-w-md text-sm text-muted">{description}</p>
      <p className="mt-6 rounded-lg bg-surface px-4 py-2 text-xs text-muted">
        سيتم بناء هذا القسم في المراحل القادمة
      </p>
    </motion.div>
  );
}
