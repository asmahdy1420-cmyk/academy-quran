import type { Homework } from '../teach/types';

/**
 * What the family endpoints answer (students and guardians), as the pages read
 * them. Every endpoint takes the learner (`learner_id`, through FamilyView):
 * a guardian's child, or the student themself.
 */

/** The look of the person signed in: a student's own stage, or classic for adults and every guardian. */
export type Stage = 'kids' | 'middle' | 'teen' | 'classic';
export const STAGES: readonly Stage[] = ['kids', 'middle', 'teen', 'classic'];

export type Learner = { id: string; name: string; is_self: boolean; stage: Stage };
export type Learners = { data: Learner[]; viewer_stage: Stage };

export type { Homework };
