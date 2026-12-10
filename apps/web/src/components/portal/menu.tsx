'use client';

import { useTranslations } from 'next-intl';
import { Icon } from '@/components/icons';
import { join } from '@/components/ui';
import { Link, usePathname } from '@/i18n/navigation';
import { isAt, type MenuItem } from '@/lib/menu';

/** The side menu on wide screens; words from `namespace` (nav, or nav.{stage}). */
export function SideMenu({ items, namespace, home }: { items: MenuItem[]; namespace: string; home: string }) {
  const t = useTranslations(namespace);
  const path = usePathname();
  return (
    <nav aria-label={t('menu')}>
      <ul className="space-y-0.5">
        {items.map((item) => {
          const on = isAt(item, path, home);
          return (
            <li key={item.href}>
              <Link
                href={item.href}
                aria-current={on ? 'page' : undefined}
                className={join('flex min-h-11 items-center gap-3 rounded-control px-3 transition-colors', on ? 'bg-brand-soft font-semibold text-brand-strong' : 'text-ink hover:bg-paper')}
              >
                <Icon name={item.icon} className={on ? 'text-brand' : 'text-muted'} />
                {t(item.key)}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}

/** The phone's tab bar. */
export function TabBar({ items, namespace, home }: { items: MenuItem[]; namespace: string; home: string }) {
  const t = useTranslations(namespace);
  const path = usePathname();
  return (
    <nav aria-label={t('menu')} className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
      <ul className="mx-auto grid max-w-lg" style={{ gridTemplateColumns: `repeat(${items.length}, minmax(0, 1fr))` }}>
        {items.map((item) => {
          const on = isAt(item, path, home);
          return (
            <li key={item.href}>
              <Link
                href={item.href}
                aria-current={on ? 'page' : undefined}
                className={join('relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px]', on ? 'font-semibold text-brand-strong' : 'text-muted')}
              >
                <Icon name={item.icon} size={22} className={on ? 'text-brand' : undefined} />
                {t(item.key)}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
