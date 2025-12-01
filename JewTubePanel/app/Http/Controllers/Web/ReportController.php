<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PlatformReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    /**
     * Display a listing of reports
     */
    public function index(Request $request)
    {
        $query = PlatformReport::with(['reportedBy', 'video', 'comment', 'channel', 'resolvedBy'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('report_type', $request->type);
        }

        // Search by reporter name or report ID
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%$search%")
                    ->orWhereHas('reportedBy', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                            ->orWhere('email', 'like', "%$search%");
                    });
            });
        }

        $reports = $query->paginate(20)->withQueryString();

        $statusCounts = [
            'all' => PlatformReport::count(),
            'pending' => PlatformReport::pending()->count(),
            'under_review' => PlatformReport::underReview()->count(),
            'resolved' => PlatformReport::resolved()->count(),
            'dismissed' => PlatformReport::dismissed()->count(),
        ];

        return view('web.reports.index', compact('reports', 'statusCounts'));
    }

    /**
     * Display the specified report
     */
    public function show(PlatformReport $report)
    {
        $report->load(['reportedBy', 'video', 'comment', 'channel', 'resolvedBy']);

        return view('web.reports.show', compact('report'));
    }

    /**
     * Mark report as under review
     */
    public function markAsUnderReview(PlatformReport $report)
    {
        $report->markAsUnderReview();

        return redirect()->back()->with('success', 'Report marked as under review.');
    }

    /**
     * Mark report as resolved
     */
    public function markAsResolved(Request $request, PlatformReport $report)
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $report->markAsResolved(Auth::id(), $request->admin_notes);

        return redirect()->back()->with('success', 'Report marked as resolved.');
    }

    /**
     * Mark report as dismissed
     */
    public function markAsDismissed(Request $request, PlatformReport $report)
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $report->markAsDismissed(Auth::id(), $request->admin_notes);

        return redirect()->back()->with('success', 'Report dismissed.');
    }

    /**
     * Delete a report
     */
    public function destroy(PlatformReport $report)
    {
        $report->delete();

        return redirect()->route('web.reports.index')->with('success', 'Report deleted successfully.');
    }

    /**
     * Bulk action on reports
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:mark_review,mark_resolved,mark_dismissed,delete',
            'report_ids' => 'required|array',
            'report_ids.*' => 'exists:platform_reports,id',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $reports = PlatformReport::whereIn('id', $request->report_ids)->get();

        foreach ($reports as $report) {
            switch ($request->action) {
                case 'mark_review':
                    $report->markAsUnderReview();
                    break;
                case 'mark_resolved':
                    $report->markAsResolved(Auth::id(), $request->admin_notes);
                    break;
                case 'mark_dismissed':
                    $report->markAsDismissed(Auth::id(), $request->admin_notes);
                    break;
                case 'delete':
                    $report->delete();
                    break;
            }
        }

        $actionText = str_replace('_', ' ', $request->action);

        // Return JSON for AJAX requests
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => count($reports) . " reports {$actionText}.",
            ]);
        }

        return redirect()->back()->with('success', count($reports) . " reports {$actionText}.");
    }
}
