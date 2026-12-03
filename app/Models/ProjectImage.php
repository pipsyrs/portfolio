<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectImage extends Model
{
    use FlushesPortfolioCache;

    protected $fillable = ['project_id', 'path', 'sort_order'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
