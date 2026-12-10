<?php

namespace Modules\Platform\Ai;

use Modules\Platform\Models\AiUsage;
use Modules\SharedKernel\Ai\AiFailed;
use Modules\SharedKernel\Ai\AiFeature;
use Modules\SharedKernel\Ai\AudioClip;
use Modules\SharedKernel\Ai\Capabilities;
use Modules\SharedKernel\Ai\HeardWord;
use Modules\SharedKernel\Ai\SpeechToText;
use Modules\SharedKernel\Ai\Transcript;

/**
 * Locally, without a key (AI_DRIVER=demo, never in production): hears what a
 * recording's .txt beside it says, else the capability's demo words.
 */
final class DemoSpeechToText implements SpeechToText
{
    public function transcribe(AiFeature|string $capability, AudioClip $clip, string $language = 'ara'): Transcript
    {
        if ($clip->bytes() === 0) {
            throw new AiFailed('unheard');
        }
        $key = Capabilities::key($capability);
        $side = $clip->path.'.txt';
        $text = is_file($side) ? trim((string) file_get_contents($side)) : (string) (app(Capabilities::class)->get($key)->demo['heard'] ?? '');
        $words = [];
        foreach (preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $word) {
            $words[] = new HeardWord($word, $i * 0.5, $i * 0.5 + 0.4);
        }
        AiUsage::note($key, 'demo', 'demo', ['audio_seconds' => (int) ceil(count($words) * 0.5)], 'ok');

        return new Transcript($text, $words, count($words) * 0.5, 'demo');
    }
}
