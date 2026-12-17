<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BudgetCapReachedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $periodLabel,
        public readonly string $capUsd,
        public readonly string $currentUsd,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Alert] Platform AI {$this->periodLabel} budget cap reached")
            ->line("Platform API key spending has reached its {$this->periodLabel} budget cap.")
            ->line("Cap: \${$this->capUsd} USD | Reserved + Spent: \${$this->currentUsd} USD")
            ->line('Platform-funded runs have been paused automatically. Users with their own API keys are unaffected.');
    }
}
