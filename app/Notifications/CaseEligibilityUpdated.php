<?php

namespace App\Notifications;

use App\Models\MedicalCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseEligibilityUpdated extends Notification
{
    use Queueable;

    public function __construct(
        public readonly MedicalCase $medicalCase,
        public readonly string $outcome
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($notifiable->locale ?? 'fr', ['fr', 'en', 'ar'], true)
            ? $notifiable->locale
            : app()->getLocale();

        if ($this->outcome === MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT) {
            return (new MailMessage)
                ->subject(__('notif_eligible_subject', ['id' => $this->medicalCase->id], $locale))
                ->greeting(__('notif_greeting', ['name' => $notifiable->name], $locale))
                ->line(__('notif_eligible_line', ['region' => $this->medicalCase->anatomical_region], $locale))
                ->action(__('notif_view_portal', [], $locale), route('dashboard'))
                ->line(__('notif_closing', [], $locale));
        }

        if ($this->outcome === MedicalCase::STATUS_DOCUMENTS_REQUESTED) {
            return (new MailMessage)
                ->subject(__('notif_docs_subject', ['id' => $this->medicalCase->id], $locale))
                ->greeting(__('notif_greeting', ['name' => $notifiable->name], $locale))
                ->line(__('notif_docs_line', ['region' => $this->medicalCase->anatomical_region], $locale))
                ->line((string) ($this->medicalCase->assistant_notes ?? ''))
                ->action(__('notif_view_portal', [], $locale), route('dashboard'));
        }

        return (new MailMessage)
            ->subject(__('notif_declined_subject', ['id' => $this->medicalCase->id], $locale))
            ->greeting(__('notif_greeting', ['name' => $notifiable->name], $locale))
            ->line(__('notif_declined_line', ['region' => $this->medicalCase->anatomical_region], $locale))
            ->line((string) ($this->medicalCase->triage_note ?? ''))
            ->action(__('notif_view_portal', [], $locale), route('dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'medical_case_id' => $this->medicalCase->id,
            'anatomical_region' => $this->medicalCase->anatomical_region,
            'outcome' => $this->outcome,
            'triage_note' => $this->medicalCase->triage_note,
            'assistant_notes' => $this->medicalCase->assistant_notes,
        ];
    }
}
