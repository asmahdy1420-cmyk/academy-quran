import 'server-only';
import { cache } from 'react';
import { call } from './api/server';
import type { Realtime } from './live';

/**
 * Where the live socket listens (null when the API cannot say; the pages
 * still work, refreshed every minute instead). The frame never fails for it.
 */
export const liveOf = cache(async (): Promise<{ realtime: Realtime | null }> => {
  const realtime = await call('get', '/v1/realtime')
    .then(async (r) => (r.ok ? ((await r.json()) as { data: Realtime }).data : null))
    .catch(() => null);
  return { realtime };
});
