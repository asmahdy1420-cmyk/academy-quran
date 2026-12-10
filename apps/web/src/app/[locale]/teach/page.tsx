import { getTranslations } from 'next-intl/server';
import { PlaceCard } from '@/components/portal/place-card';
import { Empty, Heading } from '@/components/ui';
import { firstName } from '@/lib/games/world';
import { hasModule, modulesOf } from '@/lib/modules';
import { me } from '@/lib/viewer';

/** The teacher's home: the way into the Quran exams they examine. */
export default async function TeachHome() {
  const [t, nav, person] = await Promise.all([getTranslations('home'), getTranslations('nav'), me()]);
  const quran = hasModule(modulesOf(person), 'quran');
  return (
    <div>
      <Heading title={t('hello', { name: firstName(person.name) })} hint={t('teachLead')} />
      {quran ? (
        <div className="stagger grid gap-3">
          <PlaceCard href="/teach/exams" icon="trophy" title={nav('exams')} lead={t('examsLead')} />
        </div>
      ) : (
        <Empty>{t('quranOff')}</Empty>
      )}
    </div>
  );
}
