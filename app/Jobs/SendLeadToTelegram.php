<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\TelegramLeadMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Notifies the team about a saved lead. The lead is safe in the database whatever happens here.
 *
 * The request URL holds the bot token, and HTTP client exceptions quote the URL. Exception messages reach the logs and
 * failed_jobs, and stack traces show call arguments. So no exception leaves send(): handle() throws a fresh one, with
 * no previous exception, that holds only the lead id and the status.
 */
class SendLeadToTelegram implements ShouldQueue
{
    use Queueable;

    /**
     * How long a successful send is remembered, so a retry skips that chat. It only has to outlive the backoff.
     */
    private const SENT_TTL_SECONDS = 3600;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Lead $lead) {}

    public function handle(TelegramLeadMessage $message): void
    {
        if ($this->lead->telegram_sent_at !== null) {
            return;
        }

        $token = (string) config('services.telegram.bot_token');
        $chatIds = (array) config('services.telegram.chat_ids');

        if ($token === '' || $chatIds === []) {
            Log::warning('Telegram lead notification skipped: bot token or chat ids are not set.', ['lead_id' => $this->lead->getKey()]);

            return;
        }

        $text = $message->build($this->lead);
        $failures = [];

        // One broken chat must not keep the lead from the others, so every chat gets its try before the job fails.
        foreach ($chatIds as $chatId) {
            $sentKey = "telegram_lead_sent:{$this->lead->getKey()}:{$chatId}";

            if (Cache::has($sentKey)) {
                continue;
            }

            $failure = $this->send($token, (string) $chatId, $text);

            if ($failure === null) {
                Cache::put($sentKey, true, self::SENT_TTL_SECONDS);
            } else {
                $failures[] = $failure;
            }
        }

        if ($failures !== []) {
            throw new RuntimeException("Telegram send failed for lead {$this->lead->getKey()}: ".implode(', ', $failures));
        }

        $this->lead->forceFill(['telegram_sent_at' => now()])->save();
    }

    /**
     * @return string|null what went wrong, or null when Telegram accepted the message
     */
    private function send(string $token, string $chatId, string $text): ?string
    {
        try {
            $response = Http::asForm()->timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

            return $response->successful() ? null : 'status '.$response->status();
        } catch (Throwable) {
            return 'no response';
        }
    }
}
