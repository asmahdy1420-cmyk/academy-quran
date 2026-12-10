import { cookies } from 'next/headers';
import { redirect } from 'next/navigation';
import { homeOf, SESSION_COOKIE } from '@/lib/session';
import { me } from '@/lib/viewer';

type Props = { params: Promise<{ locale: string }> };

/** Each person signed in starts in their own area (teachers teach, families have theirs); staff use the back office; a visitor signs in. */
export default async function Home({ params }: Props) {
  const { locale } = await params;
  if (!(await cookies()).has(SESSION_COOKIE)) redirect(`/${locale}/sign-in`);
  const home = homeOf((await me()).roles);
  redirect(home === 'staff' ? '/admin' : `/${locale}/${home}`);
}
