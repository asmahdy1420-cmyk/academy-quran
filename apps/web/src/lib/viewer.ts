import 'server-only';
import { headers } from 'next/headers';
import { cache } from 'react';
import { call, get } from './api/server';
import { PRODUCT_NAME } from './brand';
import type { TimeFormat } from './time';

/**
 * The academy's own name and marks (GET /branding). The product's colours and
 * fonts are its own (lib/brand.ts); the academy keeps its name and logo.
 */
export type Branding = {
  name: { ar: string; en: string };
  logo_url?: string | null;
  /** The browser tab's icon the academy chose. */
  favicon_url?: string | null;
};

/** Until (or unless) the academy's arrives: the product's own name. */
export const FALLBACK_BRANDING: Branding = { name: { ar: PRODUCT_NAME.ar, en: PRODUCT_NAME.en } };

// The look changes rarely: kept five minutes per host, as GET /branding asks (Cache-Control 300).
const looks = new Map<string, { at: number; branding: Branding }>();

/** The academy's name and logo for this host. */
export const branding = cache(async (): Promise<Branding> => {
  const host = (await headers()).get('host') ?? '';
  const kept = looks.get(host);
  if (kept && Date.now() - kept.at < 300_000) return kept.branding;
  try {
    const response = await call('get', '/v1/branding');
    if (!response.ok) return kept?.branding ?? FALLBACK_BRANDING;
    const found = ((await response.json()) as { data: Branding }).data;
    looks.set(host, { at: Date.now(), branding: found });
    return found;
  } catch {
    return kept?.branding ?? FALLBACK_BRANDING;
  }
});

export type Me = {
  id: string;
  name: string;
  email: string | null;
  roles: string[];
  locale: string | null;
  /** The zone the person chose for their account, or null while they have none. */
  timezone?: string | null;
  /** The zone this answer's times are written in (the zone chosen on this browser, else the device's, else the account's, else the academy's). */
  display_timezone: string;
  /** display_timezone as people read it, in the reader's language: "القاهرة (UTC+2)". */
  timezone_label: string;
  /** The device's clock (X-Timezone) and the account's differ. */
  timezone_mismatch: boolean;
  /** How this person reads a clock: their own choice, else the academy's. */
  time_format: TimeFormat;
  /** Their own choice, or null while they follow the academy's. */
  time_format_choice: TimeFormat | null;
  /** Whether they show the floating zone chip (hidden from its card, shown again from My account). */
  zone_chip?: boolean;
  /** The areas the academy's plan includes (crm, online_payments, import, custom_branding, payroll). */
  plan_features?: string[];
  /** The academy's modules that are on (paid in its plan, optional not hidden; the core is not listed): lib/modules.ts. */
  modules?: string[];
  /** The academy's own clock is the one for everyone who has not chosen theirs. */
  academy: { id: string; slug: string; name_ar: string; name_en: string; default_timezone: string; timezone_label: string; time_format: TimeFormat } | null;
};

/** The signed-in person (their roles decide their portal). */
export const me = cache(async (): Promise<Me> => {
  return (await get<{ data: Me }>('/v1/me')).data;
});
