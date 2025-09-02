<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RejectNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    protected $model;
    protected $message;
    protected $title;
    protected $url;
    protected $channels;
    protected $extra;

    /**
     * Universal, reusable notification.
     *
     * @param mixed $model           Any related model (optional)
     * @param string|null $message   Short human-readable message
     * @param array $extra           Additional key/value payload to include
     * @param string|null $title     Notification title
     * @param string|null $url       Optional URL for clients to open
     * @param array $channels        Delivery channels (default: ['database'])
     */
    public function __construct($model = null, $message = null, ?string $title = null, ?string $url = null, ?array $extra = [], array $channels = ['database'])
    {
        $this->model = $model;
        $this->message = $message;
        $this->title = $title;
        $this->url = $url;
        $this->channels = $channels;
        $this->extra = $extra;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels ?: ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    // public function toMail(object $notifiable): MailMessage
    // {
    //     return (new MailMessage)
    //         ->line('The introduction to the notification.')
    //         ->action('Notification Action', url('/'))
    //         ->line('Thank you for using our application!');
    // }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    protected function buildPayload(object $notifiable): array
    {
        $modelType = is_object($this->model) ? get_class($this->model) : null;
        $modelId = is_object($this->model) && isset($this->model->material_request_id)
            ? $this->model->material_request_id
            : (is_object($this->model) && isset($this->model->id) ? $this->model->id : null);

        $base = [
            'title' => $this->title ?? 'Notification',
            'message' => $this->message ?? 'This proposal has been rejected.',
            'model_type' => $modelType,
            'model_id' => $modelId,
            'url' => $this->url,
        ];

        // Best-effort common fields if present on the model
        if (is_object($this->model)) {
            if (isset($this->model->status)) {
                $base['status'] = $this->model->status;
            }
            if (isset($this->model->requested_date)) {
                $base['requested_date'] = $this->model->requested_date;
            }
            if (isset($this->model->due_date)) {
                $base['due_date'] = $this->model->due_date;
            }
            if (method_exists($this->model, 'relationLoaded') && $this->model->relationLoaded('createdBy') && $this->model->createdBy) {
                $base['requester'] = $this->model->createdBy->full_name ?? null;
            }
            if (method_exists($this->model, 'relationLoaded') && $this->model->relationLoaded('rejectedBy') && $this->model->rejectedBy) {
                $base['rejected_by'] = $this->model->rejectedBy->full_name ?? null;
            }
            if (isset($this->model->rejected_reason)) {
                $base['rejected_reason'] = $this->model->rejected_reason;
            }
        }

        return array_filter(array_merge($base, $this->extra), function ($value) {
            return $value !== null;
        });
    }

    public function toArray(object $notifiable): array
    {
        return $this->buildPayload($notifiable);
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->buildPayload($notifiable);
    }
}
