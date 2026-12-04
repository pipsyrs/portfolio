<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasRichText;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Specialist extends Model
{
    use FlushesPortfolioCache, HasRichText, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['name', 'description'];

    /** Editor HTML, sanitised on save (HasRichText). */
    public const RICH_TEXT = ['description'];

    protected $fillable = ['name', 'description', 'icon'];
}
