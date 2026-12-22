<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringSection extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'environment',
        'sub_environment',
        'name',
        'description',
        'image_path',
        'sort_order',
        'is_active',
    ];

    /**
     * @return HasMany<SamplingPoint>
     */
    public function samplingPoints(): HasMany
    {
        return $this->hasMany(SamplingPoint::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<MonitoringDepartment>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(MonitoringDepartment::class)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * @return HasMany<MonitoringSectionImage>
     */
    public function images(): HasMany
    {
        return $this->hasMany(MonitoringSectionImage::class)->orderBy('id');
    }

    /**
     * @return HasMany<MicrobiologicalCheck>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(MicrobiologicalCheck::class);
    }
}
