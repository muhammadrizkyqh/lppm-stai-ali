<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $title
 * @property string $scheme
 * @property string $background
 * @property string $problem_formulation
 * @property string $methodology
 * @property float $budget
 * @property array $timeline
 * @property string $status
 * @property int $submission_year
 * @property bool $registration_period_valid
 * @property int $ketua_id
 * @property \Carbon\Carbon|null $submitted_at
 * @property \Carbon\Carbon|null $approved_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read User $ketua
 * @property-read Research|null $research
 * @property-read CommunityService|null $communityService
 */
class Proposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'scheme',
        'background',
        'problem_formulation',
        'methodology',
        'budget',
        'timeline',
        'status',
        'submission_year',
        'registration_period_valid',
        'ketua_id',
        'submitted_at',
        'approved_at',
    ];

    protected $casts = [
        'timeline' => 'array',
        'budget' => 'decimal:2',
        'registration_period_valid' => 'boolean',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    // Relationships
    public function ketua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ketua_id');
    }

    public function team(): HasMany
    {
        return $this->hasMany(ProposalTeam::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProposalDocument::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function research(): HasOne
    {
        return $this->hasOne(Research::class);
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeByYear($query, $year)
    {
        return $query->where('submission_year', $year);
    }

    // Business Logic Methods
    public static function getAnnualQuota(): int
    {
        return 25;
    }

    public static function getRemainingQuota($year = null): int
    {
        $year = $year ?? now()->year;
        $used = self::approved()->byYear($year)->count();
        return max(0, self::getAnnualQuota() - $used);
    }

    public function canSubmit(): bool
    {
        // Only allow submission in February
        return now()->month === 2 && $this->registration_period_valid;
    }

    public function isEligibleForSubmission(): bool
    {
        // Ketua must be dosen tetap
        return $this->ketua && $this->ketua->is_dosen_tetap;
    }
}
