'use server';

import { refresh } from 'next/cache';
import { send, type Outcome } from '@/lib/api/server';
import type { MushafPage, MushafResult, WordRef } from '@/lib/mushaf/types';
import type { PartKey, PartRecord } from '@/lib/quran/types';

/**
 * The teacher's Quran writes (hifz map, shared mushaf, lesson and exam results). Each calls the same API endpoint (and so the same
 * Action) as the app and the panels, then refreshes the page it came from.
 * A form gets back the API's own words, and the fields it named.
 */
export type Result = { ok: boolean; message?: string; errors?: Record<string, string[]> };

function result(outcome: Outcome<unknown>): Result {
  if (outcome.ok) {
    refresh();
    return { ok: true };
  }
  return { ok: false, message: outcome.problem.title || undefined, errors: outcome.problem.errors };
}

/** One student's record of a Quran lesson: the parts they recited. */
export type QuranStudentRecord = { student_id: string; parts: Partial<Record<PartKey, PartRecord>> };

export type HifzChoice = { juz?: number[]; surahs?: number[]; pages?: number[] };

/**
 * Says what a student already knows by heart (whole parts, surahs or pages)
 * and how well: each page starts again as memorized, due for review as that
 * says. Back comes how many pages it marked.
 */
export async function markHifz(enrollment: string, choice: HifzChoice, strength: 'strong' | 'good' | 'weak'): Promise<Result & { count?: number }> {
  const done = await send<{ data: { marked: number } }>('post', '/v1/teacher/students/{enrollment}/hifz/memorized', { params: { enrollment }, body: { ...choice, strength } });
  return done.ok ? { ...result(done), count: done.data.data.marked } : result(done);
}

/** Takes pages off a student's map (marked by mistake): they are new again. */
export async function clearHifz(enrollment: string, choice: HifzChoice): Promise<Result & { count?: number }> {
  const done = await send<{ data: { cleared: number } }>('post', '/v1/teacher/students/{enrollment}/hifz/clear', { params: { enrollment }, body: choice });
  return done.ok ? { ...result(done), count: done.data.data.cleared } : result(done);
}

function mushafOf(outcome: Outcome<{ data: MushafPage }>): MushafResult {
  if (outcome.ok) return { ok: true, mushaf: outcome.data.data };
  return { ok: false, message: Object.values(outcome.problem.errors)[0]?.[0] ?? (outcome.problem.title || undefined) };
}

/*
 * The lesson's shared mushaf: the teacher turns its pages and marks words
 * (the student's screen follows, live). Each answers the page as it stands,
 * which the screen draws; nothing else on the page changes, so nothing
 * refreshes. Not money nor lessons: no idempotency key.
 */

/** Turns the lesson's mushaf to a page. */
export async function turnMushaf(session: string, page: number): Promise<MushafResult> {
  return mushafOf(await send<{ data: MushafPage }>('put', '/v1/learning/lessons/{session}/mushaf', { params: { session }, body: { page } }));
}

/** Marks a word (wrong, hesitation, tajweed); marking it again changes what it was. Answers `page`. */
export async function markWord(session: string, word: WordRef, kind: string, page: number): Promise<MushafResult> {
  return mushafOf(await send<{ data: MushafPage }>('post', '/v1/learning/lessons/{session}/mistakes', { params: { session }, body: { ...word, kind, page } }));
}

/** Takes a word's mark off. Answers `page`. */
export async function unmarkWord(session: string, word: WordRef, page: number): Promise<MushafResult> {
  return mushafOf(await send<{ data: MushafPage }>('delete', '/v1/learning/lessons/{session}/mistakes', { params: { session }, query: { ...word, page } }));
}

/*
 * The Quran program (docs/architecture/02, section 26): recording what each
 * student recited of a lesson's portion, a student's pace, and an exam's
 * result. A record moves the plan (and an exam may earn a certificate), so
 * each submit sends one idempotency key: a retry answers the first time.
 */

/** What each student recited of today's portion (POST quran/lessons/{session}/result); once per lesson and student. */
export async function recordQuranLesson(session: string, students: QuranStudentRecord[], key: string): Promise<Result> {
  return result(await send('post', '/v1/quran/lessons/{session}/result', { params: { session }, body: { students }, idempotencyKey: key }));
}

/** A student's own pace: the new amount a lesson, the near review (portions) and the far review (pages); null is the program's. */
export async function saveQuranPace(enrollment: string, pace: { new_amount: number | null; near_portions: number | null; far_pages: number | null }): Promise<Result> {
  return result(await send('patch', '/v1/quran/students/{enrollment}/plan', { params: { enrollment }, body: pace }));
}

/** An exam's result from its examiner: the mistakes by kind (else the lesson's mushaf marks), their own grade with a note, and a fail's retake day. */
export async function recordQuranExam(exam: string, record: PartRecord & { retake_on: string | null }, key: string): Promise<Result> {
  return result(await send('post', '/v1/quran/exams/{exam}/result', { params: { exam }, body: record, idempotencyKey: key }));
}
