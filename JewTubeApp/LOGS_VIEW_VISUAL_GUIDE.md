# Command Logs View - Visual & Code Reference Guide

## 1. Page Layout Visual Structure

```
┌────────────────────────────────────────────────────────────────────────────────┐
│                          ADMIN PANEL HEADER                                    │
│                        (Sidebar + Topbar)                                      │
├────────────────────────────────────────────────────────────────────────────────┤
│                                                                                │
│  MAIN CONTENT AREA                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │ Page Title: Command Logs                                             │    │
│  │ Subtitle: Monitor when and what videos were added in command runs    │    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │ Total Exec.  │  │ Success Rate │  │ Failed Exec. │  │ Avg Duration │     │
│  │      45      │  │     95.5%    │  │      2       │  │   2,340ms    │     │
│  │  📊          │  │  ✅          │  │  ❌          │  │  ⏱️          │     │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘     │
│                                                                                │
│  FILTERS & SEARCH                                                             │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │ Command:  [▼ All Commands]  Status: [▼ All Statuses]                │    │
│  │ Date From: [__________]  To: [__________]                            │    │
│  │ Search: [_________________________]  [Filter] [Reset]               │    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  LOGS TABLE                                                                   │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │ Execution ID      │ Command     │ Status │ Started    │ Duration    │ .. │
│  ├──────────────────────────────────────────────────────────────────────┤    │
│  │ exec_abc123       │ youtube     │ ✓ OK   │ 10:30 AM   │ 1,250ms     │ .. │
│  │ exec_def456       │ torahany..  │ ⚠ Warn │ 10:15 AM   │ 3,420ms     │ .. │
│  │ exec_ghi789       │ youtube     │ ✗ Err  │ 10:00 AM   │ 850ms       │ .. │
│  │ ... (more rows)                                                      │    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  PAGINATION: « 1 [2] 3 4 5 » Showing 20-40 of 256 logs                      │
│                                                                                │
└────────────────────────────────────────────────────────────────────────────────┘
```

## 2. Detailed Log View Layout

```
┌────────────────────────────────────────────────────────────────────────────────┐
│                                                                                │
│  < Back to Logs                                                               │
│                                                                                │
│  EXECUTION DETAILS                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │ Execution ID: exec_abc123                                            │    │
│  │ Command: youtube:fetch-latest                                        │    │
│  │ Status: ✓ Success | Started: Oct 27, 2025 10:30:45 AM               │    │
│  │ Duration: 2 minutes 15 seconds (2,150ms)                             │    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  TIMELINE OF EVENTS                                                           │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │                                                                      │    │
│  │  ● Starting fetch from YouTube API                    10:30:45      │    │
│  │    └─ Attempting to retrieve 50 videos               ✓             │    │
│  │                                                                      │    │
│  │  ● Processing videos in batches                       10:31:20      │    │
│  │    └─ Batch 1: 50 videos                              ✓             │    │
│  │    └─ Checking duplicates...                          ✓             │    │
│  │    └─ 3 videos already exist (skipped)                ⚠ Skipped     │    │
│  │    └─ 47 new videos ready to save                     ✓             │    │
│  │                                                                      │    │
│  │  ● Saving to Firestore                                10:31:45      │    │
│  │    └─ Saving video details, thumbnails, metadata      ✓             │    │
│  │    └─ Creating search index entries                   ✓             │    │
│  │    └─ Total saved: 47 videos                          ✓             │    │
│  │                                                                      │    │
│  │  ● Completion                                         10:32:50      │    │
│  │    └─ All operations completed successfully           ✓             │    │
│  │                                                                      │    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  SUMMARY STATISTICS                                                           │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │ Items Fetched: 50        Items Processed: 50      Items Skipped: 3 │    │
│  │ Items Saved: 47          Items Failed: 0          Success Rate: 100%│    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  METADATA                                                                     │
│  ┌──────────────────────────────────────────────────────────────────────┐    │
│  │ {                                                                    │    │
│  │   "source": "YouTube",                                              │    │
│  │   "limit": 50,                                                      │    │
│  │   "api_response_time": 1200,                                        │    │
│  │   "dry_run": false,                                                 │    │
│  │   "user_id": "admin_user_1"                                         │    │
│  │ }                                                                    │    │
│  └──────────────────────────────────────────────────────────────────────┘    │
│                                                                                │
│  [📥 Download CSV] [📋 View Full JSON] [🗑️  Delete Log]                   │
│                                                                                │
└────────────────────────────────────────────────────────────────────────────────┘
```

## 3. Component Code Examples

### Stat Card HTML
```blade
<div class="col-md-3">
    <div class="stat-card-modern">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="stat-label">Total Executions</div>
                <div class="stat-value">{{ $stats['total'] }}</div>
            </div>
            <div class="stat-icon-wrapper primary">
                <i class="bi bi-bar-chart-line"></i>
            </div>
        </div>
    </div>
</div>
```

### Status Badge HTML
```blade
@if($log->status === 'success')
    <span class="badge bg-success-subtle text-success">
        <i class="bi bi-check-circle"></i> Success
    </span>
@elseif($log->status === 'warning')
    <span class="badge bg-warning-subtle text-warning">
        <i class="bi bi-exclamation-circle"></i> Warning
    </span>
@else
    <span class="badge bg-danger-subtle text-danger">
        <i class="bi bi-x-circle"></i> Error
    </span>
@endif
```

### Table Row HTML
```blade
<tr>
    <td>
        <a href="{{ route('web.logs.show', $log->id) }}" 
           class="text-decoration-none">
            <code>{{ substr($log->execution_id, 0, 12) }}...</code>
        </a>
    </td>
    <td>{{ $log->command_name }}</td>
    <td>
        @include('components.status-badge', ['status' => $log->status])
    </td>
    <td>{{ $log->started_at->format('M d, Y H:i A') }}</td>
    <td>
        <span class="badge bg-light text-dark">
            {{ number_format($log->duration_ms) }}ms
        </span>
    </td>
    <td>{{ $log->items_fetched }}</td>
    <td>{{ $log->items_processed }}</td>
    <td>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('web.logs.show', $log->id) }}" 
               class="btn btn-outline-primary">
                <i class="bi bi-eye"></i>
            </a>
            <button class="btn btn-outline-danger" 
                    onclick="deleteLog('{{ $log->id }}')">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </td>
</tr>
```

### Filter Form HTML
```blade
<form method="GET" action="{{ route('web.logs.index') }}" class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Command</label>
        <select name="command" class="form-select">
            <option value="">All Commands</option>
            <option value="youtube" {{ $command === 'youtube' ? 'selected' : '' }}>
                YouTube Fetch
            </option>
            <option value="torahanytime" {{ $command === 'torahanytime' ? 'selected' : '' }}>
                TorahAnytime Fetch
            </option>
        </select>
    </div>
    
    <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <option value="success" {{ $status === 'success' ? 'selected' : '' }}>
                Success
            </option>
            <option value="warning" {{ $status === 'warning' ? 'selected' : '' }}>
                Warning
            </option>
            <option value="error" {{ $status === 'error' ? 'selected' : '' }}>
                Error
            </option>
        </select>
    </div>
    
    <div class="col-md-2">
        <label class="form-label">From</label>
        <input type="date" name="from_date" class="form-control" 
               value="{{ $fromDate ?? '' }}">
    </div>
    
    <div class="col-md-2">
        <label class="form-label">To</label>
        <input type="date" name="to_date" class="form-control" 
               value="{{ $toDate ?? '' }}">
    </div>
    
    <div class="col-md-2 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-primary-modern flex-grow-1">
            <i class="bi bi-funnel"></i> Filter
        </button>
    </div>
</form>
```

### Timeline Event HTML
```blade
<div class="timeline">
    @foreach($log->detailed_logs as $entry)
        <div class="timeline-item">
            <div class="timeline-marker" style="border-color: 
                {{ $entry['status'] === 'success' ? '#48bb78' : 
                   ($entry['status'] === 'warning' ? '#f6ad55' : '#fc5c65') }}">
                <i class="bi 
                   {{ $entry['status'] === 'success' ? 'bi-check-circle-fill' : 
                      ($entry['status'] === 'warning' ? 'bi-exclamation-circle-fill' : 'bi-x-circle-fill') }}"></i>
            </div>
            <div class="timeline-content">
                <h6 class="mb-1">{{ $entry['action'] }}</h6>
                <p class="text-muted mb-1">{{ $entry['message'] }}</p>
                <small class="text-muted">
                    {{ $entry['timestamp']->format('H:i:s') }}
                    ({{ $entry['timestamp']->diffForHumans() }})
                </small>
            </div>
        </div>
    @endforeach
</div>
```

## 4. CSS Classes Reference

### Container Classes
```css
.modern-card                 /* Main card container */
.card-header-modern          /* Card header with background */
.card-body-modern            /* Card body padding */
.card-footer-modern          /* Card footer for pagination */

.stat-card-modern            /* Statistics card container */
.stat-label                  /* Stats label text */
.stat-value                  /* Large stats number */
.stat-icon-wrapper           /* Icon container, use modifiers: .primary, .success, .warning, .danger */
```

### Badge Classes
```css
.badge                       /* Badge container */
.bg-success-subtle           /* Light green background */
.text-success                /* Green text */
.bg-warning-subtle           /* Light yellow background */
.text-warning                /* Orange text */
.bg-danger-subtle            /* Light red background */
.text-danger                 /* Red text */
.bg-light                    /* Gray background */
.text-dark                   /* Dark text */
```

### Button Classes
```css
.btn-primary-modern          /* Main action button (purple) */
.btn-outline-primary         /* Secondary button */
.btn-outline-secondary       /* Tertiary button */
.btn-outline-danger          /* Danger/delete button */
.btn-sm                      /* Small button */
```

### Table Classes
```css
.modern-table                /* Table styling */
.table-responsive            /* Responsive wrapper */
.btn-group                   /* Group button actions */
```

### Layout Classes
```css
.row g-3                     /* Bootstrap grid with gap */
.col-md-3                    /* 3-column layout */
.col-md-4                    /* 4-column layout */
.col-md-6                    /* 6-column layout (half) */
.d-flex                      /* Flexbox */
.justify-content-between     /* Space-between */
.align-items-center          /* Vertical center */
```

## 5. Bootstrap Icons Used

```
📊 Charts/Stats
bi-bar-chart-line            /* Overall statistics */
bi-pie-chart                 /* Percentage/rates */

✓ Success
bi-check-circle              /* Success status */
bi-check-circle-fill         /* Success filled */

⚠ Warning
bi-exclamation-circle        /* Warning status */
bi-exclamation-circle-fill   /* Warning filled */

✗ Error
bi-x-circle                  /* Error status */
bi-x-circle-fill             /* Error filled */

👁 Actions
bi-eye                       /* View/Show */
bi-eye-slash                 /* Hidden */

🔧 Operations
bi-pencil                    /* Edit */
bi-trash                     /* Delete */
bi-download                  /* Export/Download */

📝 Logs
bi-journal-text              /* Logs icon (sidebar) */
bi-journal-check             /* Completed logs */

⏱ Time
bi-calendar3                 /* Date/calendar */
bi-clock                     /* Time */

🔗 Navigation
bi-chevron-right             /* Next/Forward */
bi-chevron-left              /* Previous/Back */
bi-arrow-left                /* Back arrow */
```

## 6. Color Reference

```css
Success (Green)
  Primary: #48bb78
  Subtle: #d1f2eb
  
Warning (Orange)
  Primary: #f6ad55
  Subtle: #fde8d0
  
Danger (Red)
  Primary: #fc5c65
  Subtle: #ffd5d9
  
Info (Blue)
  Primary: #4299e1
  Subtle: #d6efff
  
Primary (Purple-Blue)
  Primary: #667eea
  Dark: #5a67d8
  Light: #a5b4fc
  
Secondary (Purple)
  Primary: #764ba2
```

## 7. Filter Form Structure

```
┌─ Command Filter ──┐  ┌─ Status Filter ──┐  ┌─ Date Range ──┐  ┌─ Search ──┐
│ All Commands ▼    │  │ All Status ▼     │  │ From: __  To: │  │ _________ │
│ • youtube         │  │ • success        │  │ [______] [__] │  │           │
│ • torahanytime    │  │ • warning        │  │               │  │  [Filter] │
│ • migration       │  │ • error          │  │               │  │  [Reset]  │
└───────────────────┘  └──────────────────┘  └───────────────┘  └───────────┘
```

## 8. Table Column Breakdown

| Column | Purpose | Width | Content Type |
|--------|---------|-------|--------------|
| Exec ID | Unique identifier per run | 20% | Truncated code (monospace) |
| Command | Which command ran | 20% | Text (torahanytime/youtube) |
| Status | Execution result | 12% | Badge (success/warning/error) |
| Started | When execution started | 18% | DateTime formatted |
| Duration | How long it took | 12% | Number with 'ms' suffix |
| Items F. | Videos/lectures fetched | 8% | Number |
| Items P. | Successfully processed | 8% | Number |
| Actions | View/Delete buttons | 12% | Button group |

## 9. Pagination Example

```blade
<!-- Show count -->
<div class="text-muted">
    Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} 
    of {{ $logs->total() }} logs
</div>

<!-- Pagination links -->
{{ $logs->appends(request()->query())->links('pagination::bootstrap-5') }}
```

Displays: "Showing 1 to 20 of 256 logs"
With links: « 1 [2] 3 4 5 »

## 10. Export CSV Implementation

```php
// In LogController
public function export($id)
{
    $log = CommandLog::find($id);
    
    $filename = "log_{$log->execution_id}_" . date('Y-m-d_H-i-s') . ".csv";
    
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"$filename\""
    ];
    
    $data = [
        ['Execution ID', $log->execution_id],
        ['Command', $log->command_name],
        ['Status', $log->status],
        ['Started At', $log->started_at],
        ['Completed At', $log->completed_at],
        ['Duration (ms)', $log->duration_ms],
        ['Items Fetched', $log->items_fetched],
        ['Items Processed', $log->items_processed],
        ['Items Skipped', $log->items_skipped],
        ['Items Failed', $log->items_failed],
        ['Message', $log->message],
    ];
    
    return response()->stream(
        function() use ($data) {
            $handle = fopen('php://output', 'w');
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        },
        200,
        $headers
    );
}
```

---

## Quick Reference: What Goes Where

**Statistics Cards** (top of page)
- Total Executions
- Success Rate %
- Failed Executions count
- Average Duration ms

**Filter Section**
- Command dropdown
- Status filter
- Date range (from/to)
- Search box
- Filter button
- Reset button

**Main Table**
- Execution ID (link to details)
- Command name
- Status badge
- Timestamp
- Duration
- Item counts
- Action buttons

**Detailed View**
- Execution header info
- Timeline with events
- Summary statistics
- Metadata display
- Export button
- Back link

