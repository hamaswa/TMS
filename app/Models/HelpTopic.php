<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A topic button in the help chat, such as Customers or Purchases. */
class HelpTopic extends Model
{
    protected $fillable = ['slug', 'name', 'name_ur', 'icon', 'module', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(HelpArticle::class);
    }

    /** The name in the chosen language, falling back to the other one. */
    public function nameFor(string $locale): string
    {
        return (string) ($locale === 'en' ? ($this->name ?: $this->name_ur) : ($this->name_ur ?: $this->name));
    }
}
