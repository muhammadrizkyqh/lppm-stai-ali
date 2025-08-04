<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $proposal_id
 * @property string $type
 * @property string $contract_number
 * @property \Carbon\Carbon $start_date
 * @property \Carbon\Carbon $end_date
 * @property string $status
 * @property int $progress_percentage
 * @property float $fund_disbursement_1
 * @property float $fund_disbursement_2
 * @property float $fund_disbursement_3
 * @property \Carbon\Carbon|null $disbursement_1_date
 * @property \Carbon\Carbon|null $disbursement_2_date
 * @property \Carbon\Carbon|null $disbursement_3_date
 * @property \Carbon\Carbon $output_deadline
 * @property bool $output_submitted
 * @property bool $seminar_completed
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read Proposal $proposal
 * @property-read User $ketua
 * @property-read \Illuminate\Database\Eloquent\Collection $seminars
 * @property-read \Illuminate\Database\Eloquent\Collection $publications
 */
class Research extends Model
{
    use HasFactory;

    protected $table = 'researches';

    protected $fillable = [
        'proposal_id',
        'type',
        'contract_number',
        'start_date',
        'end_date',
        'status',
        'progress_percentage',
        'fund_disbursement_1',
        'fund_disbursement_2',
        'fund_disbursement_3',
        'disbursement_1_date',
        'disbursement_2_date',
        'disbursement_3_date',
        'output_deadline',
        'output_submitted',
        'seminar_completed',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'disbursement_1_date' => 'date',
        'disbursement_2_date' => 'date',
        'disbursement_3_date' => 'date',
        'output_deadline' => 'date',
        'fund_disbursement_1' => 'decimal:2',
        'fund_disbursement_2' => 'decimal:2',
        'fund_disbursement_3' => 'decimal:2',
        'output_submitted' => 'boolean',
        'seminar_completed' => 'boolean',
    ];

    // Relationships
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(ResearchProgress::class);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(ResearchOutput::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function seminar(): HasOne
    {
        return $this->hasOne(Seminar::class);
    }

    public function monitoringSchedules(): HasMany
    {
        return $this->hasMany(MonitoringSchedule::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }

    public function scopeHibahInternal($query)
    {
        return $query->where('type', 'hibah_internal');
    }

    public function scopeMandiri($query)
    {
        return $query->where('type', 'mandiri');
    }

    // Business Logic Methods
    public function getTotalBudget(): float
    {
        return $this->fund_disbursement_1 + $this->fund_disbursement_2 + $this->fund_disbursement_3;
    }

    public function getDisbursedAmount(): float
    {
        $disbursed = 0;
        if ($this->disbursement_1_date) $disbursed += $this->fund_disbursement_1;
        if ($this->disbursement_2_date) $disbursed += $this->fund_disbursement_2;
        if ($this->disbursement_3_date) $disbursed += $this->fund_disbursement_3;
        return $disbursed;
    }

    public function isOverdue(): bool
    {
        return $this->output_deadline < now() && !$this->output_submitted;
    }

    public function canDisburseNext(): bool
    {
        if (!$this->disbursement_1_date) {
            return true; // First disbursement (50%)
        }

        if (!$this->disbursement_2_date && $this->progress_percentage >= 50) {
            return true; // Second disbursement (25%)
        }

        if (!$this->disbursement_3_date && $this->output_submitted && $this->seminar_completed) {
            return true; // Final disbursement (25%)
        }

        return false;
    }
}
