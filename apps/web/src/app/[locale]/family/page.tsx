import { getTranslations } from 'next-intl/server';
import { PlaceCard } from '@/components/portal/place-card';
import { Empty, Heading } from '@/components/ui';
import { get } from '@/lib/api/server';
import { family } from '@/lib/family/context';
import type { Homework } from '@/lib/family/types';
import { firstName } from '@/lib/games/world';
import { hasModule, modulesOf } from '@/lib/modules';
import { me } from '@/lib/viewer';

/** The family's home: the Quran, the hifz map and homework, for the learner on screen. */
export default async function FamilyHome() {
  const [t, fam, person] = await Promise.all([getTranslations('home'), family(), me()]);
  const learner = fam.current;
  if (!learner) return <Empty>{(await getTranslations('family'))('noLearner')}</Empty>;
  const nav = await getTranslations(`nav.${fam.stage}`);
  const quran = hasModule(modulesOf(person), 'quran');
  const homework = await get<{ data: Homework[] }>('/v1/learning/homework', { query: { student_id: learner.id } });
  const open = homework.data.filter((h) => h.status === 'assigned' || h.status === 'missed').length;
  const about = learner.is_self ? t('familyLeadSelf') : t('familyLead', { name: firstName(learner.name) });

  return (
    <div>
      <Heading title={t('hello', { name: firstName(person.name) })} hint={about} />
      <div className="stagger grid gap-3">
        {quran ? (
          <>
            <PlaceCard href="/family/quran" icon="book" title={nav('quran')} lead={t('quranLead')} />
            <PlaceCard href="/family/hifz" icon="map" title={nav('hifz')} lead={t('hifzLead')} />
          </>
        ) : null}
        <PlaceCard href="/family/homework" icon="file" title={nav('homework')} lead={t('homeworkLead')} trailing={open > 0 ? t('openHomework', { n: open }) : undefined} />
      </div>
    </div>
  );
}
