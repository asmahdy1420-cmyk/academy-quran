<?php

namespace Modules\Platform\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Platform\Models\AiUsage;
use Modules\SharedKernel\Ai\AiFailed;
use Modules\SharedKernel\Ai\AiFeature;
use Modules\SharedKernel\Ai\AudioClip;
use Modules\SharedKernel\Ai\Capabilities;
use Modules\SharedKernel\Ai\HeardWord;
use Modules\SharedKernel\Ai\SpeechToText;
use Modules\SharedKernel\Ai\Transcript;

/** Speech to text through ElevenLabs (Scribe), with word timings. */
final class ElevenLabsSpeechToText implements SpeechToText
{
    public function transcribe(AiFeature|string $capability, AudioClip $clip, string $language = 'ara'): Transcript
    {
        $feature = Capabilities::key($capability);
        $key = (string) config('platform.ai.speech.key');
        $model = (string) config('platform.ai.speech.model');
        if ($key === '') {
            throw new AiFailed('not_configured');
        }
        if ($clip->bytes() === 0) {
            throw new AiFailed('unheard');
        }
        $query = config('platform.ai.speech.zero_retention') ? '?enable_logging=false' : '';
        $file = fopen($clip->path, 'r');
        try {
            $response = Http::baseUrl(rtrim((string) config('platform.ai.speech.base_url'), '/').'/v1')
                ->withHeaders(['xi-api-key' => $key])
                ->timeout((int) config('platform.ai.speech.timeout', 25))
                ->connectTimeout(10)
                ->attach('file', $file, $clip->name, ['Content-Type' => $clip->mime])
                ->post('/speech-to-text'.$query, [
                    'model_id' => $model, 'language_code' => $language,
                    'timestamps_granularity' => 'word', 'tag_audio_events' => 'false',
                ]);
        } catch (ConnectionException) {
            AiUsage::note($feature, 'elevenlabs', $model, [], 'unavailable');
            throw new AiFailed('unavailable', __('shared::ai.failed.unavailable'));
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
        if (! $response->successful()) {
            $outcome = $response->status() >= 500 || in_array($response->status(), [401, 429], true) ? 'unavailable' : 'unheard';
            AiUsage::note($feature, 'elevenlabs', $model, [], $outcome);
            throw new AiFailed($outcome);
        }
        $transcript = self::read((array) $response->json(), $model);
        AiUsage::note($feature, 'elevenlabs', $model, ['audio_seconds' => (int) ceil($transcript->seconds)], $transcript->text === '' ? 'unheard' : 'ok');
        if (trim($transcript->text) === '') {
            throw new AiFailed('unheard');
        }

        return $transcript;
    }

    /** @param array<string, mixed> $body */
    public static function read(array $body, string $model): Transcript
    {
        $words = [];
        foreach ((array) ($body['words'] ?? []) as $word) {
            if (! is_array($word) || ($word['type'] ?? 'word') !== 'word' || trim((string) ($word['text'] ?? '')) === '') {
                continue;
            }
            $words[] = new HeardWord(trim((string) $word['text']), (float) ($word['start'] ?? 0), (float) ($word['end'] ?? 0));
        }
        $seconds = $words === [] ? 0.0 : max(array_map(fn (HeardWord $w) => $w->end, $words));

        return new Transcript(trim((string) ($body['text'] ?? '')), $words, $seconds, $model);
    }
}
