import { hasModule } from '../modules';
import type { MenuItem } from '../menu';

/**
 * The family's places (nav.{stage}.* in messages, named for the learner's
 * age): home, the Quran page (plan, exams, certificates), the hifz map and
 * homework. The Quran and the hifz map leave the menu while the academy has
 * the Quran module off (`modules`: me.modules; left out, everything is on).
 */
export function itemsOf(modules?: readonly string[] | null): MenuItem[] {
  const quran = modules ? hasModule(modules, 'quran') : true;
  const quranItems: MenuItem[] = quran
    ? [
        { href: '/family/quran', key: 'quran', icon: 'book' },
        { href: '/family/hifz', key: 'hifz', icon: 'map' },
      ]
    : [];
  return [{ href: '/family', key: 'home', icon: 'home' }, ...quranItems, { href: '/family/homework', key: 'homework', icon: 'file' }];
}
