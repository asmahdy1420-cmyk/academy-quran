import { hasModule } from '../modules';
import type { MenuItem } from '../menu';

/** The teacher's places: home and the Quran exams (while the academy has the Quran module on). */
export function teachItems(modules?: readonly string[] | null): MenuItem[] {
  const quran = modules ? hasModule(modules, 'quran') : true;
  return [{ href: '/teach', key: 'today', icon: 'home' }, ...(quran ? [{ href: '/teach/exams', key: 'exams', icon: 'trophy' } satisfies MenuItem] : [])];
}
