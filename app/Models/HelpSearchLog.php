<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A search typed in the help chat, or a question opened there. */
class HelpSearchLog extends Model
{
    public const KIND_SEARCH = 'search';

    public const KIND_OPEN = 'open';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'business_id', 'kind', 'query', 'locale', 'results_count', 'help_article_id', 'page_route'];

    protected function casts(): array
    {
        return ['results_count' => 'integer'];
    }
}
