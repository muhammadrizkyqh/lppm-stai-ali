<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $academic_year
 * @property string $research_type
 * @property int|null $research_id
 * @property int|null $community_service_id
 * @property string $compliance_status
 * @property string|null $notes
 * @property bool $reminder_sent
 * @property bool $penalty_applied
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read User $user
 * @property-read Research|null $research
 * @property-read CommunityService|null $communityService
 */
class MandatoryResearchTracking extends Model
{
    use HasFactory;

    protected $table = 'mandatory_research_tracking';

    protected $fillable = [
        'user_id',
        'academic_year',
        'research_type',
        'research_id',
        'community_service_id',
        'compliance_status',
        'notes',
        'reminder_sent',
        'penalty_applied',
    ];

    protected $casts = [
        'reminder_sent' => 'boolean',
        'penalty_applied' => 'boolean',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function research(): BelongsTo
    {
        return $this->belongsTo(Research::class);
    }

    public function communityService(): BelongsTo
    {
        return $this->belongsTo(CommunityService::class);
    }

    // Scopes
    public function scopeCompliant($query)
    {
        return $query->where('compliance_status', 'compliant');
    }

    public function scopeNonCompliant($query)
    {
        return $query->where('compliance_status', 'non_compliant');
    }

    public function scopeByAcademicYear($query, $year)
    {
        return $query->where('academic_year', $year);
    }

    // Business Logic Methods
    public function isCompliant(): bool
    {
        return $this->compliance_status === 'compliant';
    }

    public function canSubmitNewProposal(): bool
    {
        return $this->compliance_status !== 'non_compliant';
    }
}
