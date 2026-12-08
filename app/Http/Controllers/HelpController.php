<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ApplyUiLocale;
use App\Models\HelpArticle;
use App\Models\HelpFeedback;
use App\Models\HelpSearchLog;
use App\Support\HelpCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The help chat: its questions, what people search, and their votes on answers. */
class HelpController extends Controller
{
    public function __construct(private readonly HelpCenter $help) {}

    public function articles(Request $request): JsonResponse
    {
        $page = $request->string('page')->limit(120, '')->toString() ?: null;

        return response()->json($this->help->forUser($request->user(), ApplyUiLocale::current($request), $page));
    }

    public function log(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in([HelpSearchLog::KIND_SEARCH, HelpSearchLog::KIND_OPEN])],
            'query' => ['nullable', 'string', 'max:200', 'required_if:kind,'.HelpSearchLog::KIND_SEARCH],
            'results_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'article_id' => ['nullable', 'integer', 'required_if:kind,'.HelpSearchLog::KIND_OPEN],
            'page' => ['nullable', 'string', 'max:120'],
        ]);

        $articleId = null;
        if (! empty($data['article_id'])) {
            $article = HelpArticle::find($data['article_id']);
            abort_unless($article && $this->help->articleAllowed($request->user(), $article), 404);
            $articleId = $article->id;
        }

        HelpSearchLog::create([
            'user_id' => $request->user()->id,
            'business_id' => $request->user()->business_id,
            'kind' => $data['kind'],
            'query' => isset($data['query']) ? trim($data['query']) : null,
            'locale' => ApplyUiLocale::current($request),
            'results_count' => $data['results_count'] ?? 0,
            'help_article_id' => $articleId,
            'page_route' => $data['page'] ?? null,
        ]);

        return response()->json(['ok' => true]);
    }

    public function feedback(Request $request): JsonResponse
    {
        $data = $request->validate([
            'article_id' => ['required', 'integer'],
            'helpful' => ['required', 'boolean'],
        ]);

        $article = HelpArticle::find($data['article_id']);
        abort_unless($article && $this->help->articleAllowed($request->user(), $article), 404);

        HelpFeedback::updateOrCreate(
            ['help_article_id' => $article->id, 'user_id' => $request->user()->id],
            ['helpful' => (bool) $data['helpful']],
        );

        return response()->json(['ok' => true]);
    }
}
