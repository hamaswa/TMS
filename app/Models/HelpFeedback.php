<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A person's thumbs up or down on a help answer. */
class HelpFeedback extends Model
{
    protected $table = 'help_feedback';

    protected $fillable = ['help_article_id', 'user_id', 'helpful'];

    protected function casts(): array
    {
        return ['helpful' => 'boolean'];
    }
}
