import type { ReactNode } from 'react';
import { Frame } from '@/components/portal/frame';
import { SideMenu, TabBar } from '@/components/portal/menu';
import type { Family } from '@/lib/family/context';
import { itemsOf } from '@/lib/family/nav-items';
import { modulesOf } from '@/lib/modules';
import type { Branding, Me } from '@/lib/viewer';
import { LearnerSwitch } from './learner-switch';

/**
 * The family's frame: the menu named for the learner's age (kids, middle,
 * teen or classic), and a guardian with several children picks whose pages
 * they see.
 */
export function FamilyShell({ person, look, locale, fam, children }: { person: Me; look: Branding; locale: string; fam: Family; children: ReactNode }) {
  const items = itemsOf(modulesOf(person));
  const namespace = `nav.${fam.stage}`;
  return (
    <Frame
      person={person}
      look={look}
      locale={locale}
      stage={fam.stage}
      menu={<SideMenu items={items} namespace={namespace} home="/family" />}
      tabs={<TabBar items={items} namespace={namespace} home="/family" />}
      top={fam.current ? <LearnerSwitch learners={fam.learners} current={fam.current.id} /> : null}
    >
      {children}
    </Frame>
  );
}
