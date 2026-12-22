<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringSectionImage extends Model
{
    protected $fillable = [
        'image_path',
    ];

    /**
     * @return BelongsTo<MonitoringSection, MonitoringSectionImage>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(MonitoringSection::class, 'monitoring_section_id');
    }
}
