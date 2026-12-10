import { getTranslations } from 'next-intl/server';
import type { ReactNode } from 'react';
import { signOut } from '@/app/[locale]/sign-in/actions';
import { Icon } from '@/components/icons';
import { LiveRefresh } from '@/components/live-refresh';
import { LanguageSwitch } from '@/components/portal/language-switch';
import { productName } from '@/lib/brand';
import { liveOf } from '@/lib/live-server';
import type { Branding, Me } from '@/lib/viewer';

/**
 * Both areas' frame: the academy and the person, the menu, the page kept
 * live, and the product's footer. `menu` is the side menu on wide screens,
 * `tabs` the bar at the bottom of a phone's screen.
 */
export async function Frame({ person, look, locale, menu, tabs, top, stage, children }: { person: Me; look: Branding; locale: string; menu: ReactNode; tabs: ReactNode; top?: ReactNode; stage?: string; children: ReactNode }) {
  const [t, live] = await Promise.all([getTranslations('common'), liveOf()]);
  const academy = locale === 'ar' ? look.name.ar : look.name.en;
  return (
    <div data-stage={stage} className="min-h-dvh lg:grid lg:grid-cols-[16rem_1fr]">
      <LiveRefresh realtime={live.realtime} />
      <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:start-3 focus:top-3 focus:z-50 focus:rounded-control focus:bg-white focus:px-3 focus:py-2">
        {t('skip')}
      </a>
      <aside className="hidden border-e border-line bg-white lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col">
        <div className="flex items-center gap-3 px-5 pb-4 pt-6">
          <Mark look={look} academy={academy} />
          <p className="font-heading text-[15px] font-bold leading-tight">{academy}</p>
        </div>
        <div className="flex-1 overflow-y-auto px-3 py-2">{menu}</div>
        <div className="space-y-1 border-t border-line p-3">
          <p className="truncate px-3 pb-1 text-sm font-semibold">{person.name}</p>
          <LanguageSwitch className="flex min-h-10 items-center gap-3 rounded-control px-3 text-sm text-muted hover:bg-paper hover:text-ink" />
          <SignOut label={t('signOut')} />
        </div>
      </aside>

      <div className="flex min-w-0 flex-col">
        <header className="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white/95 px-4 py-3 backdrop-blur lg:static lg:border-0 lg:bg-transparent lg:px-10 lg:pt-6 lg:backdrop-blur-none">
          <span className="lg:hidden">
            <Mark look={look} academy={academy} small />
          </span>
          <p className="min-w-0 flex-1 truncate font-heading font-bold lg:hidden">{academy}</p>
          <span className="hidden flex-1 lg:block" />
          {top}
          <span className="lg:hidden">
            <SignOut label={t('signOut')} compact />
          </span>
        </header>
        <main id="main" className="mx-auto w-full max-w-4xl flex-1 px-4 pb-8 pt-5 sm:px-6 lg:px-10 lg:pt-4">
          {children}
        </main>
        <Footer locale={locale} overTabs />
      </div>
      {tabs}
    </div>
  );
}

function SignOut({ label, compact = false }: { label: string; compact?: boolean }) {
  return (
    <form action={signOut}>
      <button
        aria-label={compact ? label : undefined}
        className={compact ? 'grid size-10 place-items-center rounded-control text-muted hover:bg-paper hover:text-ink' : 'flex min-h-10 w-full items-center gap-3 rounded-control px-3 text-sm text-muted hover:bg-paper hover:text-ink'}
      >
        <Icon name="out" size={18} className="rtl:-scale-x-100" />
        {compact ? null : label}
      </button>
    </form>
  );
}

/** The product and its maker, under every page (and above a phone's tab bar). */
export async function Footer({ locale, overTabs = false }: { locale: string; overTabs?: boolean }) {
  const t = await getTranslations('common');
  return (
    <footer className={`px-4 pt-6 text-center text-xs text-muted ${overTabs ? 'pb-24 lg:pb-6' : 'pb-6'}`}>
      {t('footer', { product: productName(locale) })}
    </footer>
  );
}

function Mark({ look, academy, small }: { look: Branding; academy: string; small?: boolean }) {
  const size = small ? 'size-8 text-sm' : 'size-10 text-base';
  if (look.logo_url) {
    // eslint-disable-next-line @next/next/no-img-element -- the academy's own logo, from its branding
    return <img src={look.logo_url} alt="" className={`${size} rounded-control object-contain`} />;
  }
  return (
    <span aria-hidden="true" className={`${size} grid shrink-0 place-items-center rounded-control bg-brand font-heading font-bold text-white`}>
      {academy.trim().charAt(0)}
    </span>
  );
}
