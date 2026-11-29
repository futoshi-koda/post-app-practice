<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Reply;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ポストの下書き（保存・一覧・公開・削除と、他人からは見えないこと）。設計書は docs/post-draft.md。
 */
class PostDraftTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $other;

    private Category $category;

    private Tag $learn;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => '投稿する人']);
        $this->other = User::factory()->create(['name' => 'ほかの人']);

        $this->category = Category::create(['name' => '技術メモ']);
        $this->learn = Tag::create(['name' => '学び']);
    }

    /**
     * 全項目を入れた送信内容。上書きしたい項目だけ渡す。
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => '新しいタイトル',
            'category_id' => $this->category->id,
            'content' => '新しい本文',
        ], $overrides);
    }

    /**
     * 下書き（published_at が null のポスト）。
     */
    private function draft(User $user, array $attributes = []): Post
    {
        return Post::create(array_merge([
            'user_id' => $user->id,
            'category_id' => $this->category->id,
            'title' => '下書きのタイトル',
            'content' => '下書きの本文',
            'published_at' => null,
        ], $attributes));
    }

    /**
     * 公開済みのポスト。公開日時（並び・表示・「編集済み」の基準）を指定した日時に固定する。
     */
    private function published(User $user, string $title, ?Carbon $at = null): Post
    {
        $at ??= now()->subHour();

        $post = Post::create([
            'user_id' => $user->id,
            'category_id' => $this->category->id,
            'title' => $title,
            'content' => '公開済みの本文',
        ]);
        $post->forceFill(['created_at' => $at, 'updated_at' => $at, 'published_at' => $at])->save();

        return $post;
    }

    // ---- 下書きを作る ----

    public function test_作成画面に下書き保存と更新の2つのボタンが出る(): void
    {
        $this->actingAs($this->user)
            ->get(route('posts.create'))
            ->assertOk()
            ->assertSee('name="action" value="draft"', false)
            ->assertSee('下書き保存')
            ->assertSee('更新');
    }

    public function test_タイトルだけで下書き保存すると下書き一覧に増え_タイムラインには増えない(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['title' => 'タイトルだけの下書き', 'action' => 'draft'])
            ->assertRedirect(route('posts.drafts'));

        $post = Post::firstOrFail();
        $this->assertSame('タイトルだけの下書き', $post->title);
        $this->assertSame($this->user->id, $post->user_id);
        $this->assertNull($post->published_at);
        $this->assertTrue($post->isDraft());

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertSee('タイトルだけの下書き');
        $this->actingAs($this->user)
            ->get(route('posts.index'))
            ->assertDontSee('タイトルだけの下書き')
            ->assertSee('まだポストがありません。');
    }

    public function test_何も入れずに下書き保存しても空の下書きができる(): void
    {
        // ブラウザは空欄を空文字で送る
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['title' => '', 'category_id' => '', 'content' => '', 'action' => 'draft'])
            ->assertRedirect(route('posts.drafts'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('posts', 1);
        $post = Post::firstOrFail();
        $this->assertNull($post->title);
        $this->assertNull($post->category_id);
        $this->assertNull($post->content);
        $this->assertNull($post->published_at);
    }

    public function test_本文が141字だと下書きでも弾かれ_140字ちょうどは保存できる(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), $this->payload(['content' => str_repeat('あ', 141), 'action' => 'draft']))
            ->assertSessionHasErrors(['content' => '本文は140字以内で入力してください。']);
        $this->assertDatabaseCount('posts', 0);

        $this->actingAs($this->user)
            ->post(route('posts.store'), $this->payload(['content' => str_repeat('あ', 140), 'action' => 'draft']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_下書きでも改行は1字として数える(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['content' => str_repeat('あ', 70)."\r\n".str_repeat('い', 70), 'action' => 'draft'])
            ->assertSessionHasErrors(['content' => '本文は140字以内で入力してください。']);

        $this->actingAs($this->user)
            ->post(route('posts.store'), ['content' => str_repeat('あ', 70)."\r\n".str_repeat('い', 69), 'action' => 'draft'])
            ->assertSessionHasNoErrors();

        $this->assertSame(str_repeat('あ', 70)."\n".str_repeat('い', 69), Post::firstOrFail()->content);
    }

    public function test_タイトルが256字だと下書きでも日本語のメッセージで弾かれる(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['title' => str_repeat('あ', 256), 'action' => 'draft'])
            ->assertSessionHasErrors(['title' => 'タイトルは255字以内で入力してください。']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_存在しないトピックやタグは下書きでも弾かれる(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['category_id' => 9999, 'action' => 'draft'])
            ->assertSessionHasErrors(['category_id' => '選択したトピックは存在しません。']);

        $this->actingAs($this->user)
            ->post(route('posts.store'), ['tag_ids' => [9999], 'action' => 'draft'])
            ->assertSessionHasErrors(['tag_ids.0' => '選択したタグは存在しません。']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_タグを選んで下書き保存すると下書きにタグが付く(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['title' => 'タグ付き', 'tag_ids' => [$this->learn->id], 'action' => 'draft'])
            ->assertRedirect(route('posts.drafts'));

        $this->assertSame([$this->learn->id], Post::firstOrFail()->tags()->pluck('tags.id')->all());

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertSee('#学び');
    }

    public function test_actionがdraftでなければ公開として保存される(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), $this->payload(['action' => 'publish']))
            ->assertRedirect(route('posts.index'));

        $this->assertNotNull(Post::firstOrFail()->published_at);
    }

    public function test_作成画面から公開すると公開日時と更新日時が同じ値になる(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), $this->payload())
            ->assertRedirect(route('posts.index'));

        $post = Post::firstOrFail();
        $this->assertNotNull($post->published_at);
        $this->assertFalse($post->isEdited());
    }

    public function test_何も入れずに更新すると公開のチェックで弾かれてポストは増えない(): void
    {
        $this->actingAs($this->user)
            ->post(route('posts.store'), ['title' => '', 'category_id' => '', 'content' => ''])
            ->assertSessionHasErrors([
                'title' => 'タイトルを入力してください。',
                'category_id' => 'トピックを選択してください。',
                'content' => '本文を入力してください。',
            ]);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_未ログインでは下書き保存もできずログイン画面へ移る(): void
    {
        $this->post(route('posts.store'), ['title' => 'x', 'action' => 'draft'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('posts', 0);
    }

    // ---- 下書きを見る ----

    public function test_下書き一覧には自分の下書きだけが出る(): void
    {
        $this->draft($this->user, ['title' => 'わたしの下書き']);
        $this->draft($this->other, ['title' => 'ほかの人の下書き']);
        $this->published($this->user, 'わたしの公開ポスト');

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertOk()
            ->assertSee('わたしの下書き')
            ->assertDontSee('ほかの人の下書き')
            ->assertDontSee('わたしの公開ポスト');
    }

    public function test_下書き一覧は最後に保存した順に並ぶ(): void
    {
        $old = $this->draft($this->user, ['title' => '古い下書き']);
        $new = $this->draft($this->user, ['title' => '新しい下書き']);
        $old->forceFill(['updated_at' => now()->subHours(2)])->save();
        $new->forceFill(['updated_at' => now()->subHour()])->save();

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertSeeInOrder(['新しい下書き', '古い下書き']);
    }

    public function test_タイトルが空の下書きは_タイトルなし_と出る(): void
    {
        $this->draft($this->user, ['title' => null, 'content' => '本文だけの下書き']);

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertSee('(タイトルなし)')
            ->assertSee('本文だけの下書き');
    }

    public function test_完全に空の下書きも下書き一覧に出て_編集と削除ができる(): void
    {
        $post = $this->draft($this->user, ['title' => null, 'content' => null, 'category_id' => null]);

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertOk()
            ->assertSee('(タイトルなし)')
            ->assertSee(route('posts.edit', $post), false)
            ->assertSee('action="'.route('posts.destroy', $post).'"', false);
    }

    public function test_下書きが1件もないときは案内が出る(): void
    {
        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertOk()
            ->assertSee('下書きはありません。');
    }

    public function test_下書きはタイムラインにもタグの絞り込みにも出ない(): void
    {
        $post = $this->draft($this->user, ['title' => '下書きのポスト']);
        $post->tags()->sync([$this->learn->id]);
        $this->published($this->user, '公開のポスト');

        foreach ([$this->user, $this->other] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('posts.index'))
                ->assertOk()
                ->assertSee('公開のポスト')
                ->assertDontSee('下書きのポスト');

            $this->actingAs($viewer)
                ->get(route('posts.index', ['tag' => $this->learn->id]))
                ->assertOk()
                ->assertDontSee('下書きのポスト')
                ->assertSee('該当するポストがありません。');
        }
    }

    public function test_タイムライン上部に下書きへのリンクがある(): void
    {
        $this->actingAs($this->user)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSee('href="'.route('posts.drafts').'"', false)
            ->assertSee('下書き');
    }

    public function test_下書き一覧のurlは詳細画面のidに取られずに開ける(): void
    {
        $this->actingAs($this->user)
            ->get('/posts/drafts')
            ->assertOk();
    }

    public function test_未ログインでは下書き一覧を開けずログイン画面へ移る(): void
    {
        $this->get(route('posts.drafts'))->assertRedirect(route('login'));
    }

    // ---- 直す・公開する ----

    public function test_下書きの編集画面に保存した内容が入っていて_下書き保存と更新が出る(): void
    {
        $post = $this->draft($this->user, ['title' => '保存済みのタイトル', 'content' => '保存済みの本文']);

        $this->actingAs($this->user)
            ->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('保存済みのタイトル')
            ->assertSee('保存済みの本文')
            ->assertSee('name="action" value="draft"', false)
            ->assertSee('action="'.route('posts.update', $post).'"', false);
    }

    public function test_トピック未選択の下書きの編集画面には選択してくださいが出る(): void
    {
        $noCategory = $this->draft($this->user, ['category_id' => null]);
        $withCategory = $this->draft($this->user);

        $this->actingAs($this->user)
            ->get(route('posts.edit', $noCategory))
            ->assertSee('選択してください');

        $this->actingAs($this->user)
            ->get(route('posts.edit', $withCategory))
            ->assertDontSee('選択してください');
    }

    public function test_下書き保存を押すと内容が更新され_下書きのまま下書き一覧に戻る(): void
    {
        $post = $this->draft($this->user);

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), ['title' => '直したタイトル', 'content' => '', 'action' => 'draft'])
            ->assertRedirect(route('posts.drafts'));

        $post->refresh();
        $this->assertSame('直したタイトル', $post->title);
        $this->assertNull($post->content);
        $this->assertNull($post->published_at);
    }

    public function test_全項目を入れて更新すると公開され_タイムラインの先頭に出て_編集済みは付かない(): void
    {
        $this->published($this->user, '前からある公開ポスト');
        $post = $this->draft($this->user);
        // 下書きを作ったのは 2 日前。公開した時点の日時になる
        $twoDaysAgo = now()->subDays(2);
        $post->forceFill(['created_at' => $twoDaysAgo, 'updated_at' => $twoDaysAgo])->save();

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), $this->payload(['title' => '公開するタイトル']))
            ->assertRedirect(route('posts.index'));

        $post->refresh();
        $this->assertNotNull($post->published_at);
        $this->assertLessThan(60, abs(now()->diffInSeconds($post->published_at)));
        $this->assertTrue($post->updated_at->equalTo($post->published_at));
        $this->assertFalse($post->isEdited());

        $this->actingAs($this->user)
            ->get(route('posts.index'))
            ->assertSeeInOrder(['公開するタイトル', '前からある公開ポスト'])
            ->assertDontSee('編集済み');

        $this->actingAs($this->user)
            ->get(route('posts.drafts'))
            ->assertDontSee('公開するタイトル')
            ->assertSee('下書きはありません。');
    }

    public function test_公開しても下書きに付けていたタグはそのまま付いている(): void
    {
        $post = $this->draft($this->user);
        $post->tags()->sync([$this->learn->id]);

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), $this->payload(['tag_ids' => [$this->learn->id]]))
            ->assertRedirect(route('posts.index'));

        $this->assertSame([$this->learn->id], $post->tags()->pluck('tags.id')->all());

        $this->actingAs($this->user)
            ->get(route('posts.index', ['tag' => $this->learn->id]))
            ->assertSee('新しいタイトル');
    }

    public function test_どれかが空のまま更新すると既存のメッセージで弾かれ_下書きのまま残る(): void
    {
        $post = $this->draft($this->user);

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), ['title' => '', 'category_id' => '', 'content' => ''])
            ->assertSessionHasErrors([
                'title' => 'タイトルを入力してください。',
                'category_id' => 'トピックを選択してください。',
                'content' => '本文を入力してください。',
            ]);

        $post->refresh();
        $this->assertNull($post->published_at);
        $this->assertSame('下書きのタイトル', $post->title);
        $this->assertSame('下書きの本文', $post->content);
    }

    public function test_エラーで戻ったとき入力した内容が残る(): void
    {
        $post = $this->draft($this->user);

        $this->actingAs($this->user)
            ->from(route('posts.edit', $post))
            ->followingRedirects()
            ->put(route('posts.update', $post), ['title' => '入力したタイトル', 'category_id' => '', 'content' => ''])
            ->assertSee('入力したタイトル')
            ->assertSee('トピックを選択してください。')
            ->assertSee('本文を入力してください。');
    }

    // ---- 公開したら下書きに戻せない ----

    public function test_公開済みの編集画面には下書き保存が出ない(): void
    {
        $post = $this->published($this->user, '公開済み');

        $this->actingAs($this->user)
            ->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('更新')
            ->assertDontSee('下書き保存')
            ->assertDontSee('value="draft"', false);
    }

    public function test_公開済みに下書き保存の指定を送っても公開のまま更新される(): void
    {
        $post = $this->published($this->user, '公開済み', now()->subDay());
        $publishedAt = $post->fresh()->published_at;

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), $this->payload(['title' => '直した公開済み', 'action' => 'draft']))
            ->assertRedirect(route('posts.index'));

        $post->refresh();
        $this->assertSame('直した公開済み', $post->title);
        $this->assertTrue($post->published_at->equalTo($publishedAt));
        $this->assertTrue($post->isEdited());
    }

    public function test_公開済みに下書き保存の指定を付けても入力チェックは公開と同じ(): void
    {
        $post = $this->published($this->user, '公開済み');

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), ['title' => '公開済み', 'category_id' => $this->category->id, 'content' => '', 'action' => 'draft'])
            ->assertSessionHasErrors(['content' => '本文を入力してください。']);

        $this->assertSame('公開済みの本文', $post->fresh()->content);
        $this->assertNotNull($post->fresh()->published_at);
    }

    // ---- 消す ----

    public function test_自分の下書きを削除すると消えて下書き一覧に戻る(): void
    {
        $post = $this->draft($this->user);
        $post->tags()->sync([$this->learn->id]);

        $this->actingAs($this->user)
            ->delete(route('posts.destroy', $post))
            ->assertRedirect(route('posts.drafts'));

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertDatabaseMissing('post_tag', ['post_id' => $post->id]);
        $this->assertDatabaseCount('tags', 1);
    }

    public function test_公開済みの削除は今までどおりタイムラインへ戻る(): void
    {
        $post = $this->published($this->user, '公開済み');

        $this->actingAs($this->user)
            ->delete(route('posts.destroy', $post))
            ->assertRedirect(route('posts.index'));

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    // ---- 他人・URL 直打ち ----

    public function test_他人の下書きの編集画面は404(): void
    {
        $post = $this->draft($this->other);

        $this->actingAs($this->user)
            ->get(route('posts.edit', $post))
            ->assertNotFound();
    }

    public function test_他人の下書きは更新も削除もできず404でdbは変わらない(): void
    {
        $post = $this->draft($this->other);

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), $this->payload())
            ->assertNotFound();
        $this->actingAs($this->user)
            ->delete(route('posts.destroy', $post))
            ->assertNotFound();

        $post->refresh();
        $this->assertSame('下書きのタイトル', $post->title);
        $this->assertNull($post->published_at);
    }

    public function test_自分の下書きでも詳細画面は404(): void
    {
        $mine = $this->draft($this->user);
        $theirs = $this->draft($this->other);

        $this->actingAs($this->user)->get(route('posts.show', $mine))->assertNotFound();
        $this->actingAs($this->user)->get(route('posts.show', $theirs))->assertNotFound();
    }

    public function test_下書きにはいいねもリプライもできず404で増えない(): void
    {
        $post = $this->draft($this->user);

        foreach ([$this->user, $this->other] as $actor) {
            $this->actingAs($actor)->post(route('posts.like', $post))->assertNotFound();
            $this->actingAs($actor)->post(route('posts.unlike', $post))->assertNotFound();
            $this->actingAs($actor)
                ->post(route('replies.store', $post), ['content' => 'リプライです'])
                ->assertNotFound();
        }

        $this->assertDatabaseCount('likes', 0);
        $this->assertSame(0, Reply::count());
    }

    public function test_他人の公開済みポストの編集は今までどおり403(): void
    {
        $post = $this->published($this->other, '他人の公開ポスト');

        $this->actingAs($this->user)->get(route('posts.edit', $post))->assertForbidden();
        $this->actingAs($this->user)
            ->put(route('posts.update', $post), $this->payload())
            ->assertForbidden();
    }

    // ---- 公開日時の基準 ----

    public function test_タイムラインの並びと表示日時は公開日時が基準(): void
    {
        // 作成日時は A のほうが古いが、公開したのは A のほうが新しい
        $a = $this->published($this->user, 'Aのポスト', Carbon::parse('2026-01-02 03:04:00'));
        $b = $this->published($this->user, 'Bのポスト', Carbon::parse('2026-01-01 00:00:00'));
        $a->forceFill(['created_at' => Carbon::parse('2025-12-31 09:00:00')])->save();
        $b->forceFill(['created_at' => Carbon::parse('2026-01-03 09:00:00')])->save();

        $this->actingAs($this->user)
            ->get(route('posts.index'))
            ->assertSeeInOrder(['Aのポスト', 'Bのポスト'])
            ->assertSee('1月2日 03:04')
            ->assertDontSee('12月31日 09:00');

        $this->actingAs($this->user)
            ->get(route('posts.show', $a))
            ->assertSee('1月2日 03:04');
    }

    public function test_編集済みは更新日時が公開日時より後のときだけ(): void
    {
        $post = $this->published($this->user, '公開済み', now()->subHour());
        $this->assertFalse($post->fresh()->isEdited());

        $post->forceFill(['updated_at' => now()])->save();
        $this->assertTrue($post->fresh()->isEdited());

        // 下書きは公開前なので編集済みにはならない
        $draft = $this->draft($this->user);
        $draft->forceFill(['updated_at' => now()->addMinute()])->save();
        $this->assertFalse($draft->fresh()->isEdited());
    }

    // ---- seeder ----

    public function test_seederの既存ポストは公開済みで_練習用の2アカウントに下書きが3件ずつ入る(): void
    {
        Tag::query()->delete();
        Category::query()->delete();
        User::query()->delete();
        $this->seed(DatabaseSeeder::class);

        // 公開済みのポストは、公開日時が作成日時と同じ（並び・日時が今までどおり）
        $published = Post::whereNotNull('published_at')->get();
        $this->assertGreaterThan(0, $published->count());
        $this->assertTrue($published->every(fn (Post $post) => $post->published_at->equalTo($post->created_at)));

        $drafts = Post::whereNull('published_at')->with('user')->get();
        $this->assertCount(6, $drafts);
        $this->assertSame($published->count() + 6, Post::count()); // ポストは公開済みか下書きのどちらか
        $this->assertSame(
            ['usera@example.com' => 3, 'userb@example.com' => 3],
            $drafts->groupBy(fn (Post $post) => $post->user->email)->map->count()->sortKeys()->all()
        );

        // 全項目入り・タイトルだけ・完全に空、のそれぞれがある
        $this->assertTrue($drafts->contains(fn (Post $post) => $post->title && $post->content && $post->category_id && $post->tags()->exists()));
        $this->assertTrue($drafts->contains(fn (Post $post) => $post->title && $post->content === null));
        $this->assertTrue($drafts->contains(fn (Post $post) => $post->title === null && $post->content === null && $post->category_id === null));
    }

    // ---- 今までどおり ----

    public function test_公開済みの編集と削除は今までどおりタイムラインへ戻る(): void
    {
        $post = $this->published($this->user, '公開済み');

        $this->actingAs($this->user)
            ->put(route('posts.update', $post), $this->payload())
            ->assertRedirect(route('posts.index'));
        $this->assertSame('新しいタイトル', $post->fresh()->title);

        $this->actingAs($this->user)
            ->delete(route('posts.destroy', $post))
            ->assertRedirect(route('posts.index'));
    }

    public function test_公開済みのポストにはいいねもリプライも今までどおりできる(): void
    {
        $post = $this->published($this->user, '公開済み');

        $this->actingAs($this->other)->post(route('posts.like', $post))->assertRedirect(route('posts.index'));
        $this->actingAs($this->other)
            ->post(route('replies.store', $post), ['content' => 'リプライです'])
            ->assertRedirect(route('posts.show', $post));
        $this->actingAs($this->other)->get(route('posts.show', $post))->assertOk()->assertSee('リプライです');

        $this->assertDatabaseCount('likes', 1);
        $this->assertSame(1, Reply::count());
    }

    public function test_タイムラインの編集と削除ボタンの出方は今までどおり(): void
    {
        $mine = $this->published($this->user, '自分のポスト');
        $theirs = $this->published($this->other, '他人のポスト');

        $this->actingAs($this->user)
            ->get(route('posts.index'))
            ->assertSee(route('posts.edit', $mine), false)
            ->assertSee('value="DELETE"', false)
            ->assertDontSee(route('posts.edit', $theirs), false);
    }
}
