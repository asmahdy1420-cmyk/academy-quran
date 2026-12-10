import type { ReactNode } from 'react';
import { Frame } from '@/components/portal/frame';
import { SideMenu, TabBar } from '@/components/portal/menu';
import { modulesOf } from '@/lib/modules';
import { teachItems } from '@/lib/teach/nav-items';
import type { Branding, Me } from '@/lib/viewer';

/** The teacher's frame: home and the Quran exams. */
export function Shell({ person, look, locale, children }: { person: Me; look: Branding; locale: string; children: ReactNode }) {
  const items = teachItems(modulesOf(person));
  return (
    <Frame
      person={person}
      look={look}
      locale={locale}
      menu={<SideMenu items={items} namespace="nav" home="/teach" />}
      tabs={<TabBar items={items} namespace="nav" home="/teach" />}
    >
      {children}
    </Frame>
  );
}
