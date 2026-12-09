<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\HelpArticle;
use App\Models\HelpFeedback;
use App\Models\HelpSearchLog;
use App\Models\HelpTopic;
use App\Models\PlatformSetting;
use App\Models\User;
use Database\Seeders\HelpContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HelpAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_super_admin_can_open_help_management(): void
    {
        $this->actingAs($this->admin())->get(route('administrator.help.index'))
            ->assertOk()
            ->assertSeeText('Help chat')
            ->assertSeeText('How do I add a new supplier?')
            ->assertSeeText('Support WhatsApp');

        [$owner] = $this->shop();
        $this->actingAs($owner)->get(route('administrator.help.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('administrator.help.store'), [])->assertForbidden();
    }

    public function test_a_new_question_reaches_shops_right_away(): void
    {
        [$owner] = $this->shop();
        $topic = HelpTopic::where('slug', 'suppliers')->firstOrFail();
        // Shops load help once so the cached content is warm, as on a live server.
        $this->actingAs($owner)->getJson(route('admin.help.articles'))->assertOk();

        $this->actingAs($this->admin())->post(route('administrator.help.store'), [
            'help_topic_id' => $topic->id,
            'question_ur' => 'سپلائر کیسے حذف کریں؟',
            'answer_ur' => "1. مینو میں «سپلائرز» کھولیں۔\n\n2) سپلائر کے سامنے حذف دبائیں۔",
            'keywords' => 'supplier delete hatana',
            'route_name' => 'admin.suppliers.index',
            'route_params' => 'create=1',
            'page_routes' => "admin.suppliers.*\nadmin.purchases.*",
            'module' => 'clothing',
            'permissions' => ['clothing.suppliers', 'clothing.purchases'],
            'sort_order' => 5,
            'is_active' => 1,
        ])->assertRedirect(route('administrator.help.index', ['topic' => $topic->id]))->assertSessionHasNoErrors();

        $article = HelpArticle::where('question_ur', 'سپلائر کیسے حذف کریں؟')->firstOrFail();
        $this->assertNotEmpty($article->slug);
        $this->assertSame("مینو میں «سپلائرز» کھولیں۔\nسپلائر کے سامنے حذف دبائیں۔", $article->answer_ur);
        $this->assertSame(['create' => '1'], $article->route_params);
        $this->assertSame(['admin.suppliers.*', 'admin.purchases.*'], $article->page_routes);
        $this->assertSame('clothing.suppliers|clothing.purchases', $article->permission);

        // English mode falls back to the Urdu text when no English is written.
        $shared = collect($this->actingAs($owner)->getJson(route('admin.help.articles'))->json('articles'))->firstWhere('id', $article->id);
        $this->assertSame('سپلائر کیسے حذف کریں؟', $shared['q']);
        $this->assertCount(2, $shared['steps']);
        $this->assertSame(route('admin.suppliers.index', ['create' => 1]), $shared['url']);

        // Hiding it takes it out of the chat.
        $this->actingAs($this->admin())->put(route('administrator.help.update', $article), [
            'help_topic_id' => $topic->id,
            'question_ur' => $article->question_ur,
            'answer_ur' => $article->answer_ur,
            'is_active' => 0,
        ])->assertSessionHasNoErrors();
        $ids = collect($this->actingAs($owner)->getJson(route('admin.help.articles'))->json('articles'))->pluck('id');
        $this->assertNotContains($article->id, $ids);
    }

    public function test_a_question_needs_text_and_a_real_page(): void
    {
        $topic = HelpTopic::firstOrFail();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('administrator.help.store'), ['help_topic_id' => $topic->id, 'answer' => 'Step'])
            ->assertSessionHasErrors('question');
        $this->actingAs($admin)->post(route('administrator.help.store'), ['help_topic_id' => $topic->id, 'question' => 'Q?'])
            ->assertSessionHasErrors('answer');
        $this->actingAs($admin)->post(route('administrator.help.store'), [
            'help_topic_id' => $topic->id, 'question' => 'Q?', 'answer' => 'Step', 'route_name' => 'admin.not-a-page',
        ])->assertSessionHasErrors('route_name');
        $this->actingAs($admin)->post(route('administrator.help.store'), [
            'help_topic_id' => $topic->id, 'question' => 'Q?', 'answer' => 'Step', 'route_name' => 'admin.suppliers.index', 'route_params' => 'x=<b>',
        ])->assertSessionHasErrors('route_params');
    }

    public function test_questions_can_be_edited_and_deleted(): void
    {
        $admin = $this->admin();
        $article = HelpArticle::where('slug', 'add-supplier')->firstOrFail();

        $this->actingAs($admin)->get(route('administrator.help.edit', $article))
            ->assertOk()->assertSee('value="How do I add a new supplier?"', false)->assertSee('value="create=1"', false);

        $this->actingAs($admin)->put(route('administrator.help.update', $article), [
            'help_topic_id' => $article->help_topic_id,
            'question' => 'How do I add a supplier?',
            'answer' => "Open Suppliers.\nPress New supplier.",
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $article->refresh();
        $this->assertSame('How do I add a supplier?', $article->question);
        $this->assertSame('add-supplier', $article->slug);
        $this->assertNull($article->route_name);
        $this->assertNull($article->permission);

        // Running the seeder again keeps the edit.
        (new HelpContentSeeder)->run();
        $this->assertSame('How do I add a supplier?', $article->fresh()->question);

        $this->actingAs($admin)->delete(route('administrator.help.destroy', $article))->assertRedirect();
        $this->assertModelMissing($article);
    }

    public function test_topics_can_be_added_changed_and_removed_when_empty(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('administrator.help.topics.store'), ['name' => 'Online shop', 'icon' => 'fa-globe'])
            ->assertSessionHasNoErrors();
        $topic = HelpTopic::where('name', 'Online shop')->firstOrFail();
        $this->assertSame('online-shop', $topic->slug);
        $this->assertTrue($topic->is_active);

        $this->actingAs($admin)->put(route('administrator.help.topics.update', $topic), [
            'name' => 'Online shop', 'name_ur' => 'آن لائن دکان', 'icon' => 'fa-globe', 'module' => 'clothing', 'sort_order' => 3,
        ])->assertSessionHasNoErrors();
        $topic->refresh();
        $this->assertSame('آن لائن دکان', $topic->name_ur);
        $this->assertSame('clothing', $topic->module);
        $this->assertFalse($topic->is_active);

        $this->actingAs($admin)->post(route('administrator.help.topics.store'), ['name' => 'X', 'icon' => 'truck'])
            ->assertSessionHasErrors(['icon'], null, 'createTopic');
        $this->actingAs($admin)->post(route('administrator.help.topics.store'), ['icon' => 'fa-truck'])
            ->assertSessionHasErrors(['name'], null, 'createTopic');

        $used = HelpTopic::where('slug', 'suppliers')->firstOrFail();
        $this->actingAs($admin)->delete(route('administrator.help.topics.destroy', $used))->assertSessionHasErrors('topic');
        $this->assertModelExists($used);

        $this->actingAs($admin)->delete(route('administrator.help.topics.destroy', $topic))->assertSessionHasNoErrors();
        $this->assertModelMissing($topic);
    }

    public function test_support_whatsapp_number_is_saved_and_offered_to_shops(): void
    {
        $admin = $this->admin();
        [$owner] = $this->shop();

        $this->actingAs($admin)->put(route('administrator.help.support.update'), ['support_whatsapp' => '03001234567'])
            ->assertSessionHasNoErrors();
        $this->assertSame('0300-1234567', PlatformSetting::get(PlatformSetting::SUPPORT_WHATSAPP));
        $this->actingAs($owner)->getJson(route('admin.help.articles'))->assertJsonPath('support_whatsapp', '923001234567');

        $this->actingAs($admin)->put(route('administrator.help.support.update'), ['support_whatsapp' => '12345'])
            ->assertSessionHasErrors('support_whatsapp');

        $this->actingAs($admin)->put(route('administrator.help.support.update'), ['support_whatsapp' => ''])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)->getJson(route('admin.help.articles'))->assertJsonPath('support_whatsapp', null);
    }

    public function test_report_groups_unanswered_searches_and_lists_votes(): void
    {
        [$owner, $business] = $this->shop();
        $article = HelpArticle::where('slug', 'add-supplier')->firstOrFail();
        foreach (['Return a sale', ' return a SALE ', 'return a sale'] as $query) {
            HelpSearchLog::create(['user_id' => $owner->id, 'business_id' => $business->id, 'kind' => 'search', 'query' => trim($query), 'results_count' => 0]);
        }
        HelpSearchLog::create(['user_id' => $owner->id, 'business_id' => $business->id, 'kind' => 'search', 'query' => 'supplier', 'results_count' => 2]);
        HelpSearchLog::create(['user_id' => $owner->id, 'business_id' => $business->id, 'kind' => 'open', 'help_article_id' => $article->id]);
        HelpFeedback::create(['help_article_id' => $article->id, 'user_id' => $owner->id, 'helpful' => false]);

        $response = $this->actingAs($this->admin())->get(route('administrator.help.searches'))->assertOk();
        $unanswered = $response->viewData('unanswered');
        $this->assertCount(1, $unanswered);
        $this->assertSame('return a sale', $unanswered->first()->search_text);
        $this->assertEquals(3, $unanswered->first()->times);
        $this->assertSame(4, $response->viewData('searchCount'));
        $this->assertSame(3, $response->viewData('missCount'));
        $this->assertSame([$article->id], $response->viewData('popular')->pluck('id')->all());
        $this->assertSame([$article->id], $response->viewData('unhelpful')->pluck('id')->all());
        $response->assertSee(route('administrator.help.create', ['question' => 'return a sale']), false);

        $this->actingAs($this->admin())->get(route('administrator.help.create', ['question' => 'return a sale']))
            ->assertOk()->assertSee('value="return a sale"', false);

        // The list page counts last week's unanswered searches.
        $this->actingAs($this->admin())->get(route('administrator.help.index'))->assertViewHas('unansweredCount', 3);
    }

    public function test_help_management_source_is_english_only(): void
    {
        $paths = [
            ...glob(resource_path('views/Administrator/help/*.blade.php')),
            app_path('Http/Controllers/HelpAdminController.php'),
        ];

        foreach ($paths as $path) {
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', file_get_contents($path), 'Super-admin source must be English-only: '.$path);
        }
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['name' => 'Help Admin']);
        $admin->assignRole(Role::firstOrCreate(['name' => 'administrative', 'guard_name' => 'web']));

        return $admin;
    }

    private function shop(): array
    {
        $owner = User::factory()->create(['tailoring_access' => false, 'clothing_access' => true, 'is_business_owner' => true]);
        $owner->assignRole(Role::firstOrCreate(['name' => 'shop_owner', 'guard_name' => 'web']));
        $business = Business::create([
            'name' => $owner->name, 'owner_user_id' => $owner->id, 'tailoring_enabled' => false, 'clothing_enabled' => true,
        ]);
        $owner->update(['business_id' => $business->id]);

        return [$owner->fresh(), $business];
    }
}
