<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('description', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"))))
            ->when($request->type, fn ($q, $type) => $q->where('action', 'like', $type . '.%'))
            ->latest()->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('activity.index', compact('logs'));
    }

    public function export(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('description', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"))))
            ->when($request->type, fn ($q, $type) => $q->where('action', 'like', $type . '.%'))
            ->latest()->latest('id')
            ->get();

        $filename = 'lumina-library-activity-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM for proper Excel display
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'Activity ID',
                'Date and Time',
                'User',
                'Action',
                'Description',
            ]);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->id,
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'Deleted user',
                    $log->action,
                    $log->description,
                ]);
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
