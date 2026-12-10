'use server';

import { read } from '@/lib/api/server';
import type { MushafPage, MushafResult } from '@/lib/mushaf/types';

/** Reads every portal makes the same way, teachers and families alike: a lesson's shared mushaf read again. */

function problemOf(problem: { title?: string; errors: Record<string, string[]> }): { ok: false; message?: string } {
  return { ok: false, message: Object.values(problem.errors)[0]?.[0] ?? (problem.title || undefined) };
}

/**
 * A lesson's shared mushaf as it stands: the page asked for, else the one the
 * teacher has open. Only a read (the teacher's writes are the teacher's
 * actions); the screen draws what comes back.
 */
export async function readMushaf(session: string, page?: number): Promise<MushafResult> {
  const done = await read<{ data: MushafPage }>('/v1/learning/lessons/{session}/mushaf', { params: { session }, query: { page } });
  if (!done.ok) return problemOf(done.problem);
  return { ok: true, mushaf: done.data.data };
}
