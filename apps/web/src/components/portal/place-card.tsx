import { Icon, type IconName } from '@/components/icons';
import { Link } from '@/i18n/navigation';

/** A home page's way into one place: its icon, name and a line about it. */
export function PlaceCard({ href, icon, title, lead, trailing }: { href: string; icon: IconName; title: string; lead: string; trailing?: string }) {
  return (
    <Link href={href} className="lift flex items-center gap-4 rounded-card border border-line bg-white p-5 hover:border-brand-line">
      <span aria-hidden="true" className="grid size-12 shrink-0 place-items-center rounded-control bg-brand-soft text-brand">
        <Icon name={icon} size={24} />
      </span>
      <span className="min-w-0 flex-1">
        <span className="block font-heading text-lg font-bold">{title}</span>
        <span className="block text-sm text-muted">{lead}</span>
      </span>
      {trailing ? <span className="shrink-0 rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-semibold text-accent">{trailing}</span> : null}
      <Icon name="chevron" size={18} className="shrink-0 text-muted rtl:-scale-x-100" />
    </Link>
  );
}
