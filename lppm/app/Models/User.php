<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'nidn',
        'jabatan_fungsional',
        'bidang_keilmuan',
        'status',
        'is_dosen_tetap',
        'annual_research_completed',
        'last_research_year',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_dosen_tetap' => 'boolean',
            'annual_research_completed' => 'boolean',
            'last_research_year' => 'integer',
        ];
    }

    /**
     * Relationship: User has many proposals as ketua
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'ketua_id');
    }

    /**
     * Relationship: User has many community services as ketua
     */
    public function communityServices(): HasMany
    {
        return $this->hasMany(CommunityService::class, 'ketua_id');
    }

    /**
     * Relationship: User has many mandatory research tracking records
     */
    public function mandatoryResearchTracking(): HasMany
    {
        return $this->hasMany(MandatoryResearchTracking::class);
    }

    /**
     * Check if user is eligible to be ketua proposal
     */
    public function canBeKetua(): bool
    {
        return $this->is_dosen_tetap && $this->status === 'aktif';
    }

    /**
     * Check if user has completed annual research requirement
     */
    public function hasCompletedAnnualResearch(int $year = null): bool
    {
        $year = $year ?? date('Y');
        return $this->annual_research_completed && $this->last_research_year == $year;
    }
}
