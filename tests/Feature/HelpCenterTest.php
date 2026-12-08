<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessRole;
use App\Models\HelpArticle;
use App\Models\HelpFeedback;
use App\Models\HelpSearchLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_question_has_both_languages_and_a_real_page(): void
    {
        $articles = HelpArticle::all();
        $this->assertGreaterThanOrEqual(20, $articles->count());

        foreach ($articles as $article) {
            $this->assertNotEmpty($article->question, $article->slug);
            $this->assertNotEmpty($article->question_ur, $article->slug);
            $this->assertCount(count($article->stepsFor('en')), $article->stepsFor('ur'), $article->slug.' steps differ between languages');
            if ($article->route_name) {
                $this->assertTrue(Route::has($article->route_name), $article->slug.' links to a missing route');
            }
        }
    }

    public function test_clothing_owner_sees_clothing_help_but_not_tailoring(): void
    {
        [$owner] = $this->business(false, true);

        $json = $this->actingAs($owner)->getJson(route('admin.help.articles', ['page' => 'admin.suppliers.index']))
            ->assertOk()
            ->json();

        $topics = collect($json['topics'])->pluck('name');
        $this->assertTrue($topics->contains('سپلائرز'));
        $this->assertTrue($topics->contains('خریداریاں'));
        $this->assertFalse($topics->contains('ٹیلرنگ ترتیب'));

        $addSupplier = HelpArticle::where('slug', 'add-supplier')->first();
        $article = collect($json['articles'])->firstWhere('id', $addSupplier->id);
        $this->assertSame('نیا سپلائر کیسے شامل کریں؟', $article['q']);
        $this->assertSame(route('admin.suppliers.index', ['create' => 1]), $article['url']);
        $this->assertSame('مینو میں «سپلائرز» کھولیں۔', $article['steps'][0]);

        // The supplier page's own questions come first.
        $this->assertContains($addSupplier->id, $json['page_articles']);
        $this->assertNotContains(HelpArticle::where('slug', 'new-purchase')->value('id'), $json['page_articles']);

        // Owner-only questions are there for the owner.
        $this->assertContains(HelpArticle::where('slug', 'renew-plan')->value('id'), collect($json['articles'])->pluck('id'));
    }

    public function test_employee_only_sees_questions_for_screens_they_can_open(): void
    {
        [, $business] = $this->business(true, true);
        $role = BusinessRole::create([
            'business_id' => $business->id,
            'name' => 'Tailoring staff',
            'permissions' => [BusinessRole::TAILORING_ACCESS, BusinessRole::TAILORING_ORDERS],
        ]);
        $employee = $this->employee($business, $role);

        $ids = collect($this->actingAs($employee)->getJson(route('admin.help.articles'))->assertOk()->json('articles'))->pluck('id');
        $slugs = HelpArticle::whereIn('id', $ids)->pluck('slug');

        $this->assertTrue($slugs->contains('start-new-order'));
        $this->assertTrue($slugs->contains('see-tailoring-orders'));
        $this->assertTrue($slugs->contains('change-language'));
        // No supplier, purchase, settings or team access, and not the owner.
        $this->assertFalse($slugs->contains('add-supplier'));
        $this->assertFalse($slugs->contains('new-purchase'));
        $this->assertFalse($slugs->contains('measurement-templates'));
        $this->assertFalse($slugs->contains('add-employee'));
        $this->assertFalse($slugs->contains('renew-plan'));
    }

    public function test_help_is_in_english_when_the_app_is_in_english(): void
    {
        [$owner] = $this->business(false, true);
        $this->actingAs($owner)->get(route('ui.locale', 'en'));

        $json = $this->actingAs($owner)->getJson(route('admin.help.articles'))->assertOk()->json();

        $this->assertContains('Suppliers', collect($json['topics'])->pluck('name'));
        $article = collect($json['articles'])->firstWhere('id', HelpArticle::where('slug', 'add-supplier')->value('id'));
        $this->assertSame('How do I add a new supplier?', $article['q']);
        $this->assertSame('Open "Suppliers" in the menu.', $article['steps'][0]);
        // Urdu wording stays searchable in English mode.
        $this->assertStringContainsString('نیا سپلائر', $article['words']);
    }

    public function test_searches_opens_and_votes_are_saved(): void
    {
        [$owner, $business] = $this->business(false, true);
        $article = HelpArticle::where('slug', 'add-supplier')->first();

        $this->actingAs($owner)->postJson(route('admin.help.log'), [
            'kind' => 'search', 'query' => '  return a sale ', 'results_count' => 0, 'page' => 'admin.home',
        ])->assertOk();
        $this->actingAs($owner)->postJson(route('admin.help.log'), [
            'kind' => 'open', 'article_id' => $article->id,
        ])->assertOk();

        $this->assertDatabaseHas('help_search_logs', [
            'user_id' => $owner->id, 'business_id' => $business->id, 'kind' => 'search',
            'query' => 'return a sale', 'results_count' => 0, 'locale' => 'ur', 'page_route' => 'admin.home',
        ]);
        $this->assertDatabaseHas('help_search_logs', ['kind' => 'open', 'help_article_id' => $article->id]);

        $this->actingAs($owner)->postJson(route('admin.help.feedback'), ['article_id' => $article->id, 'helpful' => false])->assertOk();
        $this->actingAs($owner)->postJson(route('admin.help.feedback'), ['article_id' => $article->id, 'helpful' => true])->assertOk();

        $this->assertSame(1, HelpFeedback::where('help_article_id', $article->id)->count());
        $this->assertTrue(HelpFeedback::where('help_article_id', $article->id)->value('helpful'));

        $this->actingAs($owner)->postJson(route('admin.help.log'), ['kind' => 'search'])->assertUnprocessable();
    }

    public function test_questions_a_user_cannot_see_cannot_be_logged_or_voted_on(): void
    {
        [$owner] = $this->business(false, true);
        $tailoringOnly = HelpArticle::where('slug', 'measurement-templates')->first();

        $this->actingAs($owner)->postJson(route('admin.help.feedback'), ['article_id' => $tailoringOnly->id, 'helpful' => true])->assertNotFound();
        $this->actingAs($owner)->postJson(route('admin.help.log'), ['kind' => 'open', 'article_id' => $tailoringOnly->id])->assertNotFound();

        $this->assertSame(0, HelpFeedback::count());
        $this->assertSame(0, HelpSearchLog::count());
    }

    public function test_help_button_shows_on_shop_pages_in_the_chosen_language(): void
    {
        $role = Role::firstOrCreate(['name' => 'shop_owner', 'guard_name' => 'web']);
        $owner = User::factory()->create();
        $owner->assignRole($role);

        $this->actingAs($owner)->get(route('admin.dailyexpense.index'))
            ->assertOk()
            ->assertSee('id="tms-help-chat"', false)
            ->assertSee('data-page="admin.dailyexpense.index"', false)
            ->assertSee('help-chat.js', false)
            ->assertSeeText('مدد');

        $this->actingAs($owner)->get(route('ui.locale', 'en'));
        $this->actingAs($owner)->get(route('admin.dailyexpense.index'))
            ->assertOk()
            ->assertSee('id="tms-help-chat"', false)
            ->assertSee('"greeting":"Assalam o Alaikum!', false);
    }

    public function test_guests_cannot_load_help(): void
    {
        $this->getJson(route('admin.help.articles'))->assertUnauthorized();
    }

    private function business(bool $tailoring, bool $clothing): array
    {
        $ownerRole = Role::firstOrCreate(['name' => 'shop_owner', 'guard_name' => 'web']);
        $owner = User::factory()->create([
            'tailoring_access' => $tailoring,
            'clothing_access' => $clothing,
            'is_business_owner' => true,
        ]);
        $owner->assignRole($ownerRole);
        $business = Business::create([
            'name' => $owner->name,
            'owner_user_id' => $owner->id,
            'tailoring_enabled' => $tailoring,
            'clothing_enabled' => $clothing,
        ]);
        $owner->update(['business_id' => $business->id]);

        return [$owner->fresh(), $business];
    }

    private function employee(Business $business, BusinessRole $role): User
    {
        return User::factory()->create([
            'business_id' => $business->id,
            'business_role_id' => $role->id,
            'is_business_owner' => false,
            'employee_active' => true,
            'tailoring_access' => false,
            'clothing_access' => false,
        ]);
    }
}
