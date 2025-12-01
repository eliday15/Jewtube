<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformReport extends Model
{
    use HasFactory;

    protected $table = 'platform_reports';

    protected $fillable = [
        'firebase_id',
        'reported_by_user_id',
        'video_id',
        'comment_id',
        'channel_id',
        'report_type',
        'reason',
        'description',
        'status',
        'resolved_by_user_id',
        'resolved_at',
        'admin_notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    // Report types
    const TYPE_VIDEO = 'video';
    const TYPE_COMMENT = 'comment';
    const TYPE_CHANNEL = 'channel';
    const TYPE_USER = 'user';

    // Report reasons (matching Flutter app)
    const REASON_SEXUAL_CONTENT = 'Sexual Content';
    const REASON_VIOLENCE = 'Violent or repulsive content';
    const REASON_MISINFORMATION = 'Misinformation';
    const REASON_TERRORISM = 'Terrorism';
    const REASON_RIGHTS_INFRINGEMENT = 'Infringes my rights';
    const REASON_SPAM = 'Spam or misleading';
    const REASON_HARMFUL_ACTS = 'Promotes harmful or dangerous acts';
    const REASON_HARASSMENT = 'Harassment or bullying';
    const REASON_HATEFUL_CONTENT = 'Hateful or abusive content';
    const REASON_OTHER = 'Other';

    // Report statuses
    const STATUS_PENDING = 'pending';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_DISMISSED = 'dismissed';

    /**
     * Get all available report reasons
     */
    public static function getReasons(): array
    {
        return [
            self::REASON_SEXUAL_CONTENT,
            self::REASON_VIOLENCE,
            self::REASON_MISINFORMATION,
            self::REASON_TERRORISM,
            self::REASON_RIGHTS_INFRINGEMENT,
            self::REASON_SPAM,
            self::REASON_HARMFUL_ACTS,
            self::REASON_HARASSMENT,
            self::REASON_HATEFUL_CONTENT,
            self::REASON_OTHER,
        ];
    }

    /**
     * Get all available statuses
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_RESOLVED,
            self::STATUS_DISMISSED,
        ];
    }

    /**
     * Relationship: User who reported
     */
    public function reportedBy()
    {
        return $this->belongsTo(PlatformUser::class, 'reported_by_user_id');
    }

    /**
     * Relationship: Reported video
     */
    public function video()
    {
        return $this->belongsTo(PlatformVideo::class, 'video_id');
    }

    /**
     * Relationship: Reported comment
     */
    public function comment()
    {
        return $this->belongsTo(PlatformComment::class, 'comment_id');
    }

    /**
     * Relationship: Reported channel
     */
    public function channel()
    {
        return $this->belongsTo(PlatformChannel::class, 'channel_id');
    }

    /**
     * Relationship: Admin who resolved
     */
    public function resolvedBy()
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    /**
     * Scope: Only pending reports
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope: Only under review reports
     */
    public function scopeUnderReview($query)
    {
        return $query->where('status', self::STATUS_UNDER_REVIEW);
    }

    /**
     * Scope: Only resolved reports
     */
    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    /**
     * Scope: Only dismissed reports
     */
    public function scopeDismissed($query)
    {
        return $query->where('status', self::STATUS_DISMISSED);
    }

    /**
     * Scope: Filter by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('report_type', $type);
    }

    /**
     * Check if report is pending
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if report is under review
     */
    public function isUnderReview(): bool
    {
        return $this->status === self::STATUS_UNDER_REVIEW;
    }

    /**
     * Check if report is resolved
     */
    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    /**
     * Check if report is dismissed
     */
    public function isDismissed(): bool
    {
        return $this->status === self::STATUS_DISMISSED;
    }

    /**
     * Mark report as under review
     */
    public function markAsUnderReview(): bool
    {
        $this->status = self::STATUS_UNDER_REVIEW;
        return $this->save();
    }

    /**
     * Mark report as resolved
     */
    public function markAsResolved($adminId, $notes = null): bool
    {
        $this->status = self::STATUS_RESOLVED;
        $this->resolved_by_user_id = $adminId;
        $this->resolved_at = now();
        if ($notes) {
            $this->admin_notes = $notes;
        }
        return $this->save();
    }

    /**
     * Mark report as dismissed
     */
    public function markAsDismissed($adminId, $notes = null): bool
    {
        $this->status = self::STATUS_DISMISSED;
        $this->resolved_by_user_id = $adminId;
        $this->resolved_at = now();
        if ($notes) {
            $this->admin_notes = $notes;
        }
        return $this->save();
    }

    /**
     * Get the reported item (video, comment, channel, or user)
     */
    public function getReportedItem()
    {
        switch ($this->report_type) {
            case self::TYPE_VIDEO:
                return $this->video;
            case self::TYPE_COMMENT:
                return $this->comment;
            case self::TYPE_CHANNEL:
                return $this->channel;
            case self::TYPE_USER:
                return $this->reportedBy;
            default:
                return null;
        }
    }

    /**
     * Get display title for the report
     */
    public function getDisplayTitle(): string
    {
        $item = $this->getReportedItem();

        if (!$item) {
            return 'Unknown Item';
        }

        switch ($this->report_type) {
            case self::TYPE_VIDEO:
                return $item->title ?? 'Unknown Video';
            case self::TYPE_COMMENT:
                return substr($item->comment_text ?? 'Unknown Comment', 0, 50) . '...';
            case self::TYPE_CHANNEL:
                return $item->channel_name ?? 'Unknown Channel';
            case self::TYPE_USER:
                return $item->name ?? $item->email ?? 'Unknown User';
            default:
                return 'Unknown Item';
        }
    }

    /**
     * Get badge color for status
     */
    public function getStatusBadgeColor(): string
    {
        switch ($this->status) {
            case self::STATUS_PENDING:
                return 'warning';
            case self::STATUS_UNDER_REVIEW:
                return 'info';
            case self::STATUS_RESOLVED:
                return 'success';
            case self::STATUS_DISMISSED:
                return 'secondary';
            default:
                return 'secondary';
        }
    }
}
