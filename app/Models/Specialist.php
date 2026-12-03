<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Specialist extends Model
{
    use FlushesPortfolioCache, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['name', 'description'];

    protected $fillable = ['name', 'description', 'icon'];
}
