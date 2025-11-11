<?php

namespace App\Observers;

use App\Models\ServiceRequest;
use App\Notifications\ServiceRequestNotification;

class ServiceRequestObserver
{
    public function created(ServiceRequest $serviceRequest): void
    {
        // Notify the requester
        if ($serviceRequest->user) {
            $serviceRequest->user->notify(
                new ServiceRequestNotification($serviceRequest, 'created')
            );
        }
    }

    public function updated(ServiceRequest $serviceRequest): void
    {
        $changes = $serviceRequest->getChanges();

        // Notify on status change
        if (isset($changes['status'])) {
            $action = 'status_updated';

            if ($changes['status'] === 'resolved') {
                $action = 'resolved';
            } elseif ($changes['status'] === 'closed') {
                $action = 'closed';
            }

            // Notify the requester
            if ($serviceRequest->user) {
                $serviceRequest->user->notify(
                    new ServiceRequestNotification($serviceRequest, $action)
                );
            }
        }

        // Notify on assignment
        if (isset($changes['assigned_to']) && $changes['assigned_to']) {
            $assignedUser = $serviceRequest->assignedTo;
            if ($assignedUser) {
                $assignedUser->notify(
                    new ServiceRequestNotification($serviceRequest, 'assigned')
                );
            }
        }
    }
}
