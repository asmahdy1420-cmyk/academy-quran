'use client';

import { useLocale, useTranslations } from 'next-intl';
import { Icon } from '@/components/icons';
import { Link, usePathname } from '@/i18n/navigation';

/** The same page in the other language. */
export function LanguageSwitch({ className }: { className?: string }) {
  const t = useTranslations('common');
  const path = usePathname();
  return (
    <Link href={path} locale={useLocale() === 'ar' ? 'en' : 'ar'} className={className}>
      <Icon name="globe" size={18} />
      {t('language')}
    </Link>
  );
}
