<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property string $location
 * @property string $target_audience
 * @property int $participant_count
 * @property string $implementation_method
 * @property string $expected_impact
 * @property float $budget
 * @property \Carbon\Carbon $start_date
 * @property \Carbon\Carbon $end_date
 * @property string $status
 * @property int $ketua_id
 * @property int $submission_year
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class CommunityService extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'location',
        'target_audience',
        'participant_count',
        'implementation_method',
        'expected_impact',
        'budget',
        'start_date',
        'end_date',
        'status',
        'ketua_id',
        'submission_year',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'budget' => 'decimal:2',
        'participant_count' => 'integer',
    ];

    // Relationships
    public function ketua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ketua_id');
    }

    public function team(): HasMany
    {
        return $this->hasMany(CommunityServiceTeam::class);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(CommunityServiceOutput::class);
    }

    // Scopes
    public function scopeByYear($query, $year)
    {
        return $query->where('submission_year', $year);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Business Logic Methods
    public static function getAnnualQuota(): int
    {
        return 25;
    }

    public static function getRemainingQuota($year = null): int
    {
        $year = $year ?? now()->year;
        $used = self::byYear($year)->count();
        return max(0, self::getAnnualQuota() - $used);
    }
}
