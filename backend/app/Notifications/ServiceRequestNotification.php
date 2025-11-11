<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceRequestNotification extends Notification
{
    use Queueable;

    protected $serviceRequest;
    protected $action;
    protected $message;

    public function __construct(ServiceRequest $serviceRequest, string $action, string $message = '')
    {
        $this->serviceRequest = $serviceRequest;
        $this->action = $action;
        $this->message = $message;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mailMessage = (new MailMessage)
            ->subject($this->getSubject())
            ->greeting('Hello ' . $notifiable->first_name . ',');

        switch ($this->action) {
            case 'created':
                $mailMessage->line('Your ICT service request has been submitted successfully.')
                    ->line('Ticket Number: ' . $this->serviceRequest->ticket_number)
                    ->line('Task/Problem: ' . $this->serviceRequest->ict_task_requested)
                    ->line('Status: ' . ucfirst($this->serviceRequest->status));
                break;

            case 'status_updated':
                $mailMessage->line('The status of your ICT service request has been updated.')
                    ->line('Ticket Number: ' . $this->serviceRequest->ticket_number)
                    ->line('New Status: ' . ucfirst($this->serviceRequest->status));
                break;

            case 'assigned':
                $mailMessage->line('An ICT service request has been assigned to you.')
                    ->line('Ticket Number: ' . $this->serviceRequest->ticket_number)
                    ->line('Task/Problem: ' . $this->serviceRequest->ict_task_requested)
                    ->line('Priority: ' . ucfirst($this->serviceRequest->priority));
                break;

            case 'resolved':
                $mailMessage->line('Your ICT service request has been resolved.')
                    ->line('Ticket Number: ' . $this->serviceRequest->ticket_number)
                    ->line('Task/Problem: ' . $this->serviceRequest->ict_task_requested);
                break;

            case 'closed':
                $mailMessage->line('Your ICT service request has been closed.')
                    ->line('Ticket Number: ' . $this->serviceRequest->ticket_number);
                break;
        }

        if ($this->message) {
            $mailMessage->line($this->message);
        }

        $mailMessage->action('View Request', url('/requests/' . $this->serviceRequest->id))
            ->line('Thank you for using the ICT Service Request System!');

        return $mailMessage;
    }

    protected function getSubject(): string
    {
        $subjects = [
            'created' => 'ICT Request Created',
            'status_updated' => 'ICT Request Status Updated',
            'assigned' => 'ICT Request Assigned',
            'resolved' => 'ICT Request Resolved',
            'closed' => 'ICT Request Closed',
        ];

        return ($subjects[$this->action] ?? 'ICT Request Update') . ' - ' . $this->serviceRequest->ticket_number;
    }
}
