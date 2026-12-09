<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One help question with its answer steps and the page it points to. */
class HelpArticle extends Model
{
    protected $fillable = [
        'help_topic_id', 'slug', 'question', 'question_ur', 'answer', 'answer_ur', 'keywords',
        'route_name', 'route_params', 'page_routes', 'module', 'permission', 'owner_only',
        'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'route_params' => 'array',
            'page_routes' => 'array',
            'owner_only' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(HelpTopic::class, 'help_topic_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(HelpFeedback::class);
    }

    /** Times the question was opened in the help chat. */
    public function openLogs(): HasMany
    {
        return $this->hasMany(HelpSearchLog::class)->where('kind', HelpSearchLog::KIND_OPEN);
    }

    public function questionFor(string $locale): string
    {
        return (string) ($locale === 'en' ? ($this->question ?: $this->question_ur) : ($this->question_ur ?: $this->question));
    }

    /** The answer split into its steps, one per non-empty line. */
    public function stepsFor(string $locale): array
    {
        $answer = (string) ($locale === 'en' ? ($this->answer ?: $this->answer_ur) : ($this->answer_ur ?: $this->answer));

        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $answer)), fn ($line) => $line !== ''));
    }
}
