import { describe, expect, it } from 'vitest';
import { isAt } from '../menu';
import { teachItems } from '../teach/nav-items';
import { itemsOf } from './nav-items';

describe('menus', () => {
  it('lists the Quran and the hifz map while the module is on', () => {
    expect(itemsOf(['quran']).map((i) => i.key)).toEqual(['home', 'quran', 'hifz', 'homework']);
    expect(itemsOf(null).map((i) => i.key)).toEqual(['home', 'quran', 'hifz', 'homework']);
    expect(teachItems(['quran']).map((i) => i.key)).toEqual(['today', 'exams']);
  });

  it('drops them while the module is off', () => {
    expect(itemsOf([]).map((i) => i.key)).toEqual(['home', 'homework']);
    expect(teachItems([]).map((i) => i.key)).toEqual(['today']);
  });

  it('marks an area home only on its own path', () => {
    expect(isAt({ href: '/family' }, '/family', '/family')).toBe(true);
    expect(isAt({ href: '/family' }, '/family/quran', '/family')).toBe(false);
    expect(isAt({ href: '/family/hifz' }, '/family/hifz/12', '/family')).toBe(true);
  });
});
