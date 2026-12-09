<?php

namespace App\Http\Controllers;

use App\Models\BusinessRole;
use App\Models\HelpArticle;
use App\Models\HelpFeedback;
use App\Models\HelpSearchLog;
use App\Models\HelpTopic;
use App\Models\PlatformSetting;
use App\Support\HelpCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Super admin: the help chat's topics and questions, the support number, and what shops searched. */
class HelpAdminController extends Controller
{
    public const MODULES = ['' => 'Every shop', 'tailoring' => 'Tailoring shops', 'clothing' => 'Clothing shops'];

    public function index(Request $request): View
    {
        $topicId = $request->integer('topic') ?: null;
        $search = trim((string) $request->query('q', ''));

        $articles = HelpArticle::query()
            ->with('topic')
            ->when($topicId, fn ($query) => $query->where('help_topic_id', $topicId))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('question', 'like', "%{$search}%")
                ->orWhere('question_ur', 'like', "%{$search}%")
                ->orWhere('keywords', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->withCount([
                'feedback as helpful_count' => fn ($query) => $query->where('helpful', true),
                'feedback as unhelpful_count' => fn ($query) => $query->where('helpful', false),
                'openLogs as opens_count' => fn ($query) => $query->where('created_at', '>=', now()->subDays(30)),
            ])
            ->join('help_topics', 'help_topics.id', '=', 'help_articles.help_topic_id')
            ->orderBy('help_topics.sort_order')->orderBy('help_articles.sort_order')->orderBy('help_articles.id')
            ->select('help_articles.*')
            ->get();

        return view('Administrator.help.index', [
            'articles' => $articles,
            'topics' => HelpTopic::withCount('articles')->orderBy('sort_order')->orderBy('id')->get(),
            'topicId' => $topicId,
            'search' => $search,
            'modules' => self::MODULES,
            'whatsapp' => PlatformSetting::get(PlatformSetting::SUPPORT_WHATSAPP),
            'unansweredCount' => HelpSearchLog::where('kind', HelpSearchLog::KIND_SEARCH)
                ->where('results_count', 0)->where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $article = new HelpArticle([
            'help_topic_id' => $request->integer('topic') ?: null,
            'is_active' => true,
            // "Add a question for this search" from the searches report.
            'question' => $request->query('question'),
            'keywords' => $request->query('question'),
            'sort_order' => 100,
        ]);

        return $this->form($article);
    }

    public function store(Request $request): RedirectResponse
    {
        $article = HelpArticle::create($this->validatedArticle($request));
        HelpCenter::flush();

        return redirect()->route('administrator.help.index', ['topic' => $article->help_topic_id])
            ->with('success', 'Question added. Shops see it the next time they open help.');
    }

    public function edit(HelpArticle $article): View
    {
        return $this->form($article);
    }

    public function update(Request $request, HelpArticle $article): RedirectResponse
    {
        $article->update($this->validatedArticle($request, $article));
        HelpCenter::flush();

        return redirect()->route('administrator.help.index', ['topic' => $article->help_topic_id])
            ->with('success', 'Question saved.');
    }

    public function destroy(HelpArticle $article): RedirectResponse
    {
        $topicId = $article->help_topic_id;
        $article->delete();
        HelpCenter::flush();

        return redirect()->route('administrator.help.index', ['topic' => $topicId])->with('success', 'Question deleted.');
    }

    public function storeTopic(Request $request): RedirectResponse
    {
        $data = $this->validatedTopic($request, null, 'createTopic');
        HelpTopic::create($data + ['slug' => $this->uniqueSlug(HelpTopic::class, $data['name'] ?: $data['name_ur'], 'topic')]);
        HelpCenter::flush();

        return back()->with('success', 'Topic added.');
    }

    public function updateTopic(Request $request, HelpTopic $topic): RedirectResponse
    {
        $topic->update($this->validatedTopic($request, $topic, 'topic'.$topic->id));
        HelpCenter::flush();

        return back()->with('success', 'Topic saved.');
    }

    public function destroyTopic(HelpTopic $topic): RedirectResponse
    {
        if ($topic->articles()->exists()) {
            return back()->withErrors(['topic' => 'Move or delete this topic\'s questions first.']);
        }
        $topic->delete();
        HelpCenter::flush();

        return back()->with('success', 'Topic deleted.');
    }

    public function updateSupport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'support_whatsapp' => ['nullable', 'string', 'regex:/^(03\d{2}-?\d{7}|\+?923\d{9})$/'],
        ], [
            'support_whatsapp.regex' => 'Enter a Pakistani mobile number like 0300-1234567.',
        ]);

        $digits = preg_replace('/\D/', '', (string) ($validated['support_whatsapp'] ?? ''));
        if (str_starts_with($digits, '92')) {
            $digits = '0'.substr($digits, 2);
        }
        PlatformSetting::put(PlatformSetting::SUPPORT_WHATSAPP, $digits !== '' ? substr($digits, 0, 4).'-'.substr($digits, 4) : null);

        return back()->with('success', $digits !== ''
            ? 'Support number saved. Help offers WhatsApp when no answer matches.'
            : 'Support number removed. Help no longer offers WhatsApp.');
    }

    /** What shops typed with no answer, the most opened questions and the least helpful ones. */
    public function searches(Request $request): View
    {
        $days = in_array($request->integer('days'), [7, 30, 90], true) ? $request->integer('days') : 30;
        $since = now()->subDays($days);

        $unanswered = HelpSearchLog::query()
            ->where('kind', HelpSearchLog::KIND_SEARCH)
            ->where('results_count', 0)
            ->where('created_at', '>=', $since)
            ->whereNotNull('query')
            ->selectRaw('LOWER(TRIM(`query`)) as search_text, COUNT(*) as times, COUNT(DISTINCT business_id) as shops, MAX(created_at) as last_at')
            ->groupBy('search_text')
            ->orderByDesc('times')->orderByDesc('last_at')
            ->limit(100)
            ->get();

        // A few hundred questions at most, so these lists are sorted here rather than in SQL.
        $articles = HelpArticle::query()
            ->withCount([
                'openLogs as opens_count' => fn ($query) => $query->where('created_at', '>=', $since),
                'feedback as helpful_count' => fn ($query) => $query->where('helpful', true),
                'feedback as unhelpful_count' => fn ($query) => $query->where('helpful', false),
            ])
            ->get();
        $popular = $articles->where('opens_count', '>', 0)->sortByDesc('opens_count')->take(15)->values();
        $unhelpful = $articles->where('unhelpful_count', '>', 0)
            ->sortBy([['unhelpful_count', 'desc'], ['helpful_count', 'asc']])->take(15)->values();

        return view('Administrator.help.searches', [
            'days' => $days,
            'unanswered' => $unanswered,
            'popular' => $popular,
            'unhelpful' => $unhelpful,
            'searchCount' => HelpSearchLog::where('kind', HelpSearchLog::KIND_SEARCH)->where('created_at', '>=', $since)->count(),
            'missCount' => HelpSearchLog::where('kind', HelpSearchLog::KIND_SEARCH)->where('results_count', 0)->where('created_at', '>=', $since)->count(),
            'voteCount' => HelpFeedback::where('created_at', '>=', $since)->count(),
        ]);
    }

    private function form(HelpArticle $article): View
    {
        return view('Administrator.help.form', [
            'article' => $article,
            'topics' => HelpTopic::orderBy('sort_order')->orderBy('id')->get(),
            'modules' => self::MODULES,
            'permissions' => BusinessRole::ENGLISH_PERMISSIONS,
            'pages' => $this->pageRoutes(),
        ]);
    }

    private function validatedArticle(Request $request, ?HelpArticle $article = null): array
    {
        $validated = $request->validate([
            'help_topic_id' => ['required', 'integer', Rule::exists('help_topics', 'id')],
            'question' => ['nullable', 'string', 'max:200'],
            'question_ur' => ['nullable', 'string', 'max:200'],
            'answer' => ['nullable', 'string', 'max:5000'],
            'answer_ur' => ['nullable', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'route_name' => ['nullable', 'string', Rule::in($this->pageRoutes())],
            'route_params' => ['nullable', 'string', 'max:200', 'regex:/^[\w\-]+=[\w\-]*(&[\w\-]+=[\w\-]*)*$/'],
            'page_routes' => ['nullable', 'string', 'max:1000'],
            'module' => ['nullable', Rule::in(['tailoring', 'clothing'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(BusinessRole::PERMISSIONS))],
            'owner_only' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'route_params.regex' => 'Write link options like create=1 or filter=overdue&page=2.',
        ]);

        // Like categories: one language is enough, the chat falls back to the other.
        if (blank($validated['question'] ?? null) && blank($validated['question_ur'] ?? null)) {
            throw ValidationException::withMessages(['question' => 'Write the question in English, Urdu or both.']);
        }
        if (blank($validated['answer'] ?? null) && blank($validated['answer_ur'] ?? null)) {
            throw ValidationException::withMessages(['answer' => 'Write the answer steps in English, Urdu or both.']);
        }

        parse_str((string) ($validated['route_params'] ?? ''), $params);
        $pages = collect(preg_split('/[\r\n,]+/', (string) ($validated['page_routes'] ?? '')))
            ->map(fn ($pattern) => trim($pattern))->filter()->unique()->values()->all();

        $data = [
            'help_topic_id' => $validated['help_topic_id'],
            'question' => $this->clean($validated['question'] ?? null),
            'question_ur' => $this->clean($validated['question_ur'] ?? null),
            'answer' => $this->steps($validated['answer'] ?? null),
            'answer_ur' => $this->steps($validated['answer_ur'] ?? null),
            'keywords' => $this->clean($validated['keywords'] ?? null),
            'route_name' => $validated['route_name'] ?? null,
            'route_params' => filled($validated['route_name'] ?? null) && $params ? $params : null,
            'page_routes' => $pages ?: null,
            'module' => $validated['module'] ?? null,
            'permission' => ($validated['permissions'] ?? []) ? implode('|', $validated['permissions']) : null,
            'owner_only' => $request->boolean('owner_only'),
            'sort_order' => $validated['sort_order'] ?? 100,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! $article) {
            $data['slug'] = $this->uniqueSlug(HelpArticle::class, $data['question'] ?: $data['question_ur'], 'question');
        }

        return $data;
    }

    private function validatedTopic(Request $request, ?HelpTopic $topic, string $bag): array
    {
        $validated = $request->validateWithBag($bag, [
            'name' => ['nullable', 'string', 'max:100'],
            'name_ur' => ['nullable', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:40', 'regex:/^fa-[a-z0-9-]+$/'],
            'module' => ['nullable', Rule::in(['tailoring', 'clothing'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'icon.regex' => 'Use a Font Awesome icon name like fa-truck.',
        ]);

        if (blank($validated['name'] ?? null) && blank($validated['name_ur'] ?? null)) {
            throw ValidationException::withMessages(['name' => 'Write the topic name in English, Urdu or both.'])->errorBag($bag);
        }

        return [
            'name' => $this->clean($validated['name'] ?? null),
            'name_ur' => $this->clean($validated['name_ur'] ?? null),
            'icon' => $validated['icon'] ?? null,
            'module' => $validated['module'] ?? null,
            'sort_order' => $validated['sort_order'] ?? ($topic?->sort_order ?? (int) HelpTopic::max('sort_order') + 10),
            'is_active' => $topic ? $request->boolean('is_active') : true,
        ];
    }

    /** Shop pages a question can link to: GET pages under admin/ that need no id. */
    private function pageRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => Str::startsWith((string) $route->getName(), 'admin.')
                && in_array('GET', $route->methods(), true)
                && ! preg_match('/\{\w+\}/', $route->uri()))
            ->map(fn (RoutingRoute $route) => $route->getName())
            ->unique()->sort()->values()->all();
    }

    /** One step per line, without the numbers people tend to type. */
    private function steps(?string $text): ?string
    {
        $lines = collect(preg_split('/\R/u', (string) $text))
            ->map(fn ($line) => trim(preg_replace('/^\s*(\d+|[\x{06F0}-\x{06F9}]+)[\.\)\-:]\s*/u', '', $line)))
            ->filter(fn ($line) => $line !== '')
            ->values();

        return $lines->isEmpty() ? null : $lines->implode("\n");
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }

    private function uniqueSlug(string $model, ?string $source, string $fallback): string
    {
        $base = Str::limit(Str::slug((string) $source), 80, '') ?: $fallback.'-'.Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
