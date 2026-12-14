<?php

namespace App\Domains\Notify;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Every notification of the site. Only the kind and a few names are stored, so
 * each reader sees it in their own language. Emails never carry message text
 * or contact details.
 */
class SiteNotification extends Notification
{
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
