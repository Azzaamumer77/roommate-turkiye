<?php

namespace App\Domains\Notify;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Every notification of the site. Only the kind and a few names are stored, so
 * each reader sees it in their own language. Emails never carry message text
 * or contact details.
 */
class SiteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** A provider that stays down ends in failed_jobs after about 80 minutes. */
    public int $tries = 5;

    public bool $deleteWhenMissingModels = true;

    /** @param  array<string, string>  $params */
    public function __construct(
        public readonly string $kind,
        public readonly string $url,
        public readonly array $params = [],
        public readonly bool $byEmail = false,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->byEmail ? ['database', 'mail'] : ['database'];
    }

    /**
     * The in-app entry is written at once; only email waits for the worker.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync', 'mail' => (string) config('queue.default')];
    }

    /** @return list<int> seconds between attempts */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'url' => $this->url, 'params' => $this->params];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ui = __('ui');
        $replace = [];
        foreach ($this->params as $key => $value) {
            $replace[":$key"] = $value;
        }
        $text = strtr($ui["notify.{$this->kind}"], $replace);

        return (new MailMessage)
            ->subject($ui["notify.{$this->kind}_subject"])
            ->view(['mail.notification', 'mail.notification-text'], [
                'text' => $text,
                'link' => rtrim((string) config('app.url'), '/').$this->url,
                'button' => $ui['notify.open'],
                'footer' => $ui['notify.footer'],
                'locale' => app()->getLocale(),
                'direction' => config('locales.supported.'.app()->getLocale().'.dir', 'ltr'),
            ]);
    }
}
