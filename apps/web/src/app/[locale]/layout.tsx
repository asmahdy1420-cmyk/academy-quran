import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { hasLocale, NextIntlClientProvider } from 'next-intl';
import { headers } from 'next/headers';
import type { CSSProperties, ReactNode } from 'react';
import '@fontsource-variable/cairo';
import '@fontsource-variable/plus-jakarta-sans';
import { routing } from '@/i18n/routing';
import { BRAND_COLORS, productName } from '@/lib/brand';
import { NONCE_HEADER } from '@/lib/csp';
import { TIMEZONE_COOKIE } from '@/lib/session';
import { branding } from '@/lib/viewer';
import '../globals.css';

type Props = { children: ReactNode; params: Promise<{ locale: string }> };

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const look = await branding();
  return {
    title: { default: productName(locale), template: `%s · ${productName(locale)}` },
    // The academy's own icon when it has one; else the browser's.
    icons: look.favicon_url ? { icon: look.favicon_url } : undefined,
  };
}

// The page writes the viewer's zone for the next requests (sent to the API as X-Timezone).
const zoneScript = `try{var z=Intl.DateTimeFormat().resolvedOptions().timeZone;if(z&&document.cookie.indexOf('${TIMEZONE_COOKIE}='+encodeURIComponent(z))<0){document.cookie='${TIMEZONE_COOKIE}='+encodeURIComponent(z)+';path=/;max-age=31536000;samesite=lax'}}catch(e){}`;

/** The product's colours, the same for every academy (lib/brand.ts). */
const style = {
  '--brand': BRAND_COLORS.primary,
  '--accent': BRAND_COLORS.green,
  '--info': BRAND_COLORS.teal,
  '--attention': '#B7791F',
  '--danger': '#B42318',
  '--neutral': '#57534E',
  '--background': BRAND_COLORS.background,
} as CSSProperties;

export default async function LocaleLayout({ children, params }: Props) {
  const { locale } = await params;
  if (!hasLocale(routing.locales, locale)) notFound();
  const nonce = (await headers()).get(NONCE_HEADER) ?? undefined;

  return (
    <html lang={locale} dir={locale === 'ar' ? 'rtl' : 'ltr'} style={style}>
      <head>
        <script nonce={nonce} dangerouslySetInnerHTML={{ __html: zoneScript }} />
      </head>
      <body className="font-sans text-[15px] leading-relaxed">
        <NextIntlClientProvider>{children}</NextIntlClientProvider>
      </body>
    </html>
  );
}
