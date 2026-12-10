'use server';

import { refresh } from 'next/cache';
import { cookies, headers } from 'next/headers';
import { send, type Outcome } from '@/lib/api/server';
import { LEARNER_COOKIE } from '@/lib/family/context';

/**
 * The family's writes, through the same endpoints (and so the same Actions)
 * as the app. The API checks each one again (whose learner it is).
 */
export type Result = { ok: boolean; message?: string; errors?: Record<string, string[]> };

function result(outcome: Outcome<unknown>): Result {
  if (outcome.ok) {
    refresh();
    return { ok: true };
  }
  const first = Object.values(outcome.problem.errors)[0]?.[0];
  return { ok: false, message: first ?? (outcome.problem.title || undefined), errors: outcome.problem.errors };
}

/** Whose pages a guardian sees; kept for this browser. */
export async function chooseLearner(id: string): Promise<void> {
  const secure = ((await headers()).get('x-forwarded-proto') ?? 'http') === 'https';
  (await cookies()).set(LEARNER_COOKIE, id, { httpOnly: true, secure, sameSite: 'lax', path: '/', maxAge: 60 * 60 * 24 * 365 });
  refresh();
}

/**
 * Says how a hifz page went (1 forgot, 2 hard, 3 good, 4 easy): the page's
 * review for today, about the learner on screen. One key per press, so a
 * retry counts once.
 */
export async function gradeHifzPage(learnerId: string, page: number, grade: number, key: string): Promise<Result> {
  return result(
    await send('post', '/v1/learning/hifz/pages/{page}/grade', {
      params: { page: String(page) },
      query: { learner_id: learnerId },
      body: { grade },
      idempotencyKey: key,
    }),
  );
}

/**
 * Recites a hifz page (`audio`, a recording made in the browser): it is heard
 * and checked in the background, and the hifz signal brings the result to the
 * page. `off`: the academy has the check off, so the learner says how it went.
 */
export async function reciteHifzPage(learnerId: string, page: number, form: FormData): Promise<Result & { id?: string; off?: boolean }> {
  const audio = form.get('audio');
  if (!(audio instanceof File) || audio.size === 0) return { ok: false };
  const sent = new FormData();
  sent.set('audio', audio, audio.name || 'recitation.webm');
  sent.set('learner_id', learnerId);
  const done = await send<{ data: { id: string } }>('post', '/v1/learning/hifz/pages/{page}/recitations', { params: { page: String(page) }, form: sent });
  if (!done.ok) return { ...result(done), off: done.problem.extra?.reason === 'off' };
  return { ok: true, id: done.data.data.id };
}

/** Hands homework in: words, and a file (a recording made in the browser, a picture or a PDF). */
export async function handIn(id: string, form: FormData): Promise<Result> {
  const sent = new FormData();
  const body = String(form.get('body') ?? '').trim();
  if (body) sent.set('body', body);
  const file = form.get('file');
  if (file instanceof File && file.size > 0) sent.set('file', file, file.name || 'recording.webm');
  return result(await send('post', '/v1/learning/homework/{homework}/submissions', { params: { homework: id }, form: sent }));
}
