import type { IconName } from '@/components/icons';

/** A place in an area's menu; `also` are the other addresses it stands for. */
export type MenuItem = { href: string; key: string; icon: IconName; also?: string[] };

/** Whether a place is the page at this path (an area's home only on its own path). */
export function isAt(item: Pick<MenuItem, 'href' | 'also'>, path: string, home: string): boolean {
  const under = (href: string) => path === href || path.startsWith(`${href}/`);
  return (item.href === home ? path === home : under(item.href)) || (item.also ?? []).some(under);
}
