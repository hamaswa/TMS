<?php

namespace App\Support;

use App\Models\HelpArticle;
use App\Models\HelpTopic;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The help chat's questions, limited to what one user may open.
 * The content is cached once; each request only filters it for the user.
 */
class HelpCenter
{
    private const CACHE_KEY = 'help-center-content';

    /** Call after any help topic or question is added, changed or removed. */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Everything the chat needs for this user, in their language.
     * $page is the current route name, used to put that page's questions first.
     */
    public function forUser(User $user, string $locale, ?string $page = null): array
    {
        $topics = [];
        $articles = [];
        $pageArticles = [];

        foreach ($this->content() as $topic) {
            if (! $this->moduleAllowed($user, $topic->module)) {
                continue;
            }

            $ids = [];
            foreach ($topic->articles as $article) {
                if (! $this->articleAllowed($user, $article)) {
                    continue;
                }

                $ids[] = $article->id;
                $articles[] = [
                    'id' => $article->id,
                    'topic' => $topic->id,
                    'q' => $article->questionFor($locale),
                    'steps' => $article->stepsFor($locale),
                    // Both languages' wording is searchable, so Urdu, English and Roman Urdu all match.
                    'words' => trim(implode(' ', array_filter([
                        $article->question, $article->question_ur, $article->keywords,
                    ]))),
                    'url' => $this->url($article),
                ];

                if ($page && $this->matchesPage($article, $page)) {
                    $pageArticles[] = $article->id;
                }
            }

            if ($ids) {
                $topics[] = [
                    'id' => $topic->id,
                    'name' => $topic->nameFor($locale),
                    'icon' => $topic->icon,
                    'articles' => $ids,
                ];
            }
        }

        $whatsapp = preg_replace('/\D+/', '', (string) PlatformSetting::get(PlatformSetting::SUPPORT_WHATSAPP));
        if ($whatsapp !== '' && str_starts_with($whatsapp, '0')) {
            $whatsapp = '92'.substr($whatsapp, 1);
        }

        return [
            'topics' => $topics,
            'articles' => $articles,
            'page_articles' => array_slice($pageArticles, 0, 5),
            'support_whatsapp' => $whatsapp !== '' ? $whatsapp : null,
        ];
    }

    /** Whether this user may see the question; used when logging and voting too. */
    public function articleAllowed(User $user, HelpArticle $article): bool
    {
        if (! $article->is_active || ! $this->moduleAllowed($user, $article->module)) {
            return false;
        }

        if ($article->owner_only && ! $user->isBusinessOwner()) {
            return false;
        }

        if (filled($article->permission)) {
            $allowed = collect(explode('|', $article->permission))
                ->contains(fn ($permission) => $user->hasBusinessPermission(trim($permission)));
            if (! $allowed) {
                return false;
            }
        }

        return true;
    }

    /** @return \Illuminate\Support\Collection<int, HelpTopic> */
    private function content()
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => HelpTopic::query()
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->with(['articles' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->get());
    }

    private function moduleAllowed(User $user, ?string $module): bool
    {
        return blank($module) || $user->hasModule($module);
    }

    private function url(HelpArticle $article): ?string
    {
        if (blank($article->route_name) || ! Route::has($article->route_name)) {
            return null;
        }

        try {
            return route($article->route_name, $article->route_params ?? []);
        } catch (\Throwable) {
            // A route that needs parameters the question does not give.
            return null;
        }
    }

    private function matchesPage(HelpArticle $article, string $page): bool
    {
        foreach ($article->page_routes ?? [] as $pattern) {
            if (Str::is($pattern, $page)) {
                return true;
            }
        }

        return false;
    }
}
