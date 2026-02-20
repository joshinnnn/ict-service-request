<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Models\RequestActivity;
use App\Notifications\ServiceRequestNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ServiceRequest::with(['user', 'assignedTo']);

        // Filter by status (only if value is not empty)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by division (only if value is not empty)
        if ($request->filled('division')) {
            $query->where('division', $request->division);
        }

        // Filter by assigned IT personnel (only if value is not empty)
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        // Search functionality (only if value is not empty)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Role-based filtering
        $user = $request->user();

        if ($user->isAdmin()) {
            // Admins can see all requests - no filtering
        } elseif ($user->isITPersonnel()) {
            // IT Personnel can see all requests or filter by assigned
            if ($request->has('my_requests') && $request->my_requests) {
                $query->where('assigned_to', $user->id);
            }
        } elseif ($user->isUser()) {
            // Regular users can see all requests from their division
            $query->where('division', $user->division);
        }

        $requests = $query->latest()->paginate($request->per_page ?? 15);

        return response()->json($requests);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'division' => 'required|string',
            'ict_task_requested' => 'required|string',
            'description' => 'required|string',
        ]);

        $serviceRequest = ServiceRequest::create([
            ...$validated,
            'user_id' => $request->user()?->id, // Optional - null if not authenticated
        ]);

        // Log activity only if user is authenticated
        if ($request->user()) {
            RequestActivity::create([
                'service_request_id' => $serviceRequest->id,
                'user_id' => $request->user()->id,
                'action' => 'created',
                'description' => 'Service request created',
            ]);
        }

        return response()->json([
            'message' => 'Service request created successfully',
            'data' => $serviceRequest->load(['user', 'assignedTo']),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $serviceRequest = ServiceRequest::with(['user', 'assignedTo', 'activities.user'])
            ->findOrFail($id);

        return response()->json($serviceRequest);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $serviceRequest = ServiceRequest::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:pending,in_progress,resolved',
            'assigned_to' => 'sometimes|nullable|exists:users,id',
            'resolved_at' => 'sometimes|nullable|date',
        ]);

        $changes = [];
        $oldData = $serviceRequest->toArray();

        $serviceRequest->update($validated);

        // Track status changes
        if (isset($validated['status']) && $oldData['status'] !== $validated['status']) {
            $changes['status'] = [
                'from' => $oldData['status'],
                'to' => $validated['status']
            ];

            if ($validated['status'] === 'resolved') {
                // Use provided resolved_at or default to now
                $serviceRequest->update([
                    'resolved_at' => isset($validated['resolved_at']) ? $validated['resolved_at'] : now()
                ]);
            }
        }

        // Track assignment changes
        if (isset($validated['assigned_to']) && $oldData['assigned_to'] !== $validated['assigned_to']) {
            $changes['assigned_to'] = [
                'from' => $oldData['assigned_to'],
                'to' => $validated['assigned_to']
            ];
        }

        // Log activity
        if (!empty($changes)) {
            RequestActivity::create([
                'service_request_id' => $serviceRequest->id,
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'description' => 'Service request updated',
                'changes' => $changes,
            ]);
        }

        return response()->json([
            'message' => 'Service request updated successfully',
            'data' => $serviceRequest->load(['user', 'assignedTo']),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $serviceRequest = ServiceRequest::findOrFail($id);
        $serviceRequest->delete();

        return response()->json([
            'message' => 'Service request deleted successfully',
        ]);
    }

    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();

        $baseQuery = ServiceRequest::query();

        // Apply role-based filtering
        if ($user->isAdmin()) {
            // Admins can see all statistics - no filtering
        } elseif ($user->isITPersonnel()) {
            // IT Personnel can see all statistics or filter by assigned
            if ($request->has('my_requests') && $request->my_requests) {
                $baseQuery->where('assigned_to', $user->id);
            }
        } elseif ($user->isUser()) {
            // Regular users can see statistics from their division
            $baseQuery->where('division', $user->division);
        }

        // Check for custom date range first
        $hasCustomDateRange = $request->filled('start_date') && $request->filled('end_date');
        
        if ($hasCustomDateRange) {
            // Use custom date range
            try {
                $startDate = \Carbon\Carbon::parse($request->input('start_date'))->startOfDay();
                $endDate = \Carbon\Carbon::parse($request->input('end_date'))->endOfDay();
                $dateRange = ['start' => $startDate, 'end' => $endDate];
            } catch (\Exception $e) {
                return response()->json(['error' => 'Invalid date format'], 400);
            }
        } else {
            // Use period-based filtering
            $period = $request->input('period', 'all'); // all, year, quarter, month, week, day
            $now = now();

            // Helper function to get date range based on period
            $getDateRange = function() use ($period, $now) {
                switch ($period) {
                    case 'day':
                        return [
                            'start' => $now->copy()->startOfDay(),
                            'end' => $now->copy()->endOfDay()
                        ];
                    case 'week':
                        return [
                            'start' => $now->copy()->startOfWeek(),
                            'end' => $now->copy()->endOfWeek()
                        ];
                    case 'month':
                        return [
                            'start' => $now->copy()->startOfMonth(),
                            'end' => $now->copy()->endOfMonth()
                        ];
                    case 'quarter':
                        $quarter = ceil($now->month / 3);
                        $startMonth = ($quarter - 1) * 3 + 1;
                        $endMonth = $quarter * 3;
                        return [
                            'start' => $now->copy()->month($startMonth)->startOfMonth(),
                            'end' => $now->copy()->month($endMonth)->endOfMonth()
                        ];
                    case 'year':
                        return [
                            'start' => $now->copy()->startOfYear(),
                            'end' => $now->copy()->endOfYear()
                        ];
                    default:
                        return null; // no date filtering
                }
            };

            $dateRange = $getDateRange();
        }

        // Apply date-based filtering to base query for created records
        if ($dateRange) {
            $baseQuery->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
        }

        $statistics = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'by_task_type' => (clone $baseQuery)
                ->select('ict_task_requested', DB::raw('count(*) as count'))
                ->groupBy('ict_task_requested')
                ->get(),
            'by_division' => (clone $baseQuery)
                ->select('division', DB::raw('count(*) as count'))
                ->groupBy('division')
                ->get(),
        ];

        // For resolved requests, use resolved_at date if period filtering is enabled
        if ($dateRange) {
            $statistics['resolved'] = ServiceRequest::where('status', 'resolved')
                ->whereBetween('resolved_at', [$dateRange['start'], $dateRange['end']])
                ->when(!$user->isAdmin(), function ($q) use ($user) {
                    if ($user->isITPersonnel()) {
                        // IT Personnel can see all
                    } elseif ($user->isUser()) {
                        // Regular users see their division
                        return $q->where('division', $user->division);
                    }
                })
                ->count();
        } else {
            // For 'all' period, just count resolved regardless of resolved_at date
            $statistics['resolved'] = (clone $baseQuery)->where('status', 'resolved')->count();
        }

        return response()->json($statistics);
    }

    public function addNote(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'description' => 'required|string',
        ]);

        $serviceRequest = ServiceRequest::findOrFail($id);

        RequestActivity::create([
            'service_request_id' => $serviceRequest->id,
            'user_id' => $request->user()->id,
            'action' => 'note_added',
            'description' => $validated['description'],
        ]);

        return response()->json([
            'message' => 'Note added successfully',
        ]);
    }
}
