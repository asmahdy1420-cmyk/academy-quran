/**
 * The product's own name and look, in one place. The name can be set per
 * deployment with NEXT_PUBLIC_PRODUCT_NAME (Latin) and
 * NEXT_PUBLIC_PRODUCT_NAME_AR (Arabic); both are read at build time.
 * The academy (the tenant) keeps its own name and logo from GET /branding.
 */
export const PRODUCT_NAME = {
  en: process.env.NEXT_PUBLIC_PRODUCT_NAME || 'Rattil',
  ar: process.env.NEXT_PUBLIC_PRODUCT_NAME_AR || process.env.NEXT_PUBLIC_PRODUCT_NAME || 'رتّل',
} as const;

export function productName(locale: string): string {
  return locale === 'ar' ? PRODUCT_NAME.ar : PRODUCT_NAME.en;
}

/** Who makes the product, as the footer says it. */
export const MAKER = 'Progma Tech';

/** The product's colours (globals.css reads them as --brand and the rest). */
export const BRAND_COLORS = {
  primary: '#0F4C5C',
  green: '#158566',
  teal: '#176E73',
  background: '#FBFAF6',
} as const;
