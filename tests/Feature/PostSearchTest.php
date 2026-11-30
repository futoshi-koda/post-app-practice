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
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * ポストの検索（トピック・タグ・投稿日・キーワードの絞り込み、件数、入力エラー）。設計書は docs/post-search.md。
 */
class PostSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $author;

    private Category $tech;

    private Category $etc;

    private Tag $learn;

    private Tag $stumble;

    private Tag $question;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = User::factory()->create(['name' => 'ログインする人']);
        $this->author = User::factory()->create(['name' => '投稿者さん']);

        $this->tech = Category::create(['name' => '技術メモ']);
        $this->etc = Category::create(['name' => '雑記']);

        // tags.id の昇順が画面の並び順になる
        $this->learn = Tag::create(['name' => '学び']);
        $this->stumble = Tag::create(['name' => 'つまずき']);
        $this->question = Tag::create(['name' => '質問']);
    }

    /**
     * 公開済みのポストを作る。投稿者・トピック・本文は、指定がなければ共通の値。
     *
     * @param  array<int, Tag>  $tags
     */
    private function publish(string $title, array $attributes = [], array $tags = []): Post
    {
        $post = Post::create(array_merge([
            'user_id' => $this->author->id,
            'category_id' => $this->tech->id,
            'title' => $title,
            'content' => '共通の本文',
            'published_at' => now()->subHour(),
        ], $attributes));

        $post->tags()->sync(array_map(fn (Tag $tag) => $tag->id, $tags));

        return $post;
    }

    private function reply(Post $post, User $user, string $content): Reply
    {
        return Reply::create(['post_id' => $post->id, 'user_id' => $user->id, 'content' => $content]);
    }

    /**
     * 検索結果のタイムラインを開いて、HTML を返す。
     */
    private function search(array $query = []): string
    {
        return $this->actingAs($this->me)->get(route('posts.index', $query))->assertOk()->getContent();
    }

    private function articleCount(string $html): int
    {
        return substr_count($html, '<article class="post">');
    }

    /**
     * タイムラインの HTML から、指定したタイトルのポスト 1 件分（<article> の中）を取り出す。
     */
    private function articleOf(string $html, string $title): string
    {
        foreach (explode('<article class="post">', $html) as $chunk) {
            if (str_contains($chunk, '<p class="post-title">'.$title.'</p>')) {
                return explode('</article>', $chunk)[0];
            }
        }

        $this->fail("タイムラインに「{$title}」のポストが出ていない");
    }

    /**
     * 入力エラーのとき: リダイレクトではなく同じ画面の描画（200）で、エラーのメッセージが出て、
     * 一覧も件数も出ない。ビューの errors に項目ごとのメッセージが入る。
     */
    private function assertSearchError(array $query, string $key, string $message): void
    {
        $response = $this->actingAs($this->me)
            ->get(route('posts.index', $query))
            ->assertOk()
            ->assertSee($message)
            ->assertViewHas('errors', fn (ViewErrorBag $errors) => $errors->first($key) === $message)
            ->assertDontSee('class="search-count"', false)
            ->assertDontSee('該当するポストがありません。')
            ->assertDontSee('まだポストがありません。');

        $this->assertSame(0, $this->articleCount($response->getContent()));
    }

    // ---- フォーム ----

    public function test_タイムラインに検索フォームが出る(): void
    {
        $html = $this->search();

        $this->assertStringContainsString('<form method="GET" action="'.route('posts.index').'"', $html);
        $this->assertStringContainsString('name="keyword"', $html);
        $this->assertStringContainsString('name="category_id"', $html);
        $this->assertStringContainsString('name="published_from"', $html);
        $this->assertStringContainsString('name="published_to"', $html);
        $this->assertStringContainsString('type="date"', $html);
        $this->assertStringContainsString('type="submit" class="search-btn">検索</button>', $html);
    }

    public function test_トピックの先頭は指定なしで_続けてトピックが並ぶ(): void
    {
        $this->actingAs($this->me)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSeeInOrder(['<option value="">指定なし</option>', '技術メモ', '雑記'], false);
    }

    public function test_タグのチェックボックスがタグの順に_名前で出る(): void
    {
        $html = $this->search();

        $this->assertMatchesRegularExpression(
            '/name="tag_ids\[\]" value="'.$this->learn->id.'".*#学び.*name="tag_ids\[\]" value="'.$this->stumble->id.'".*#つまずき.*name="tag_ids\[\]" value="'.$this->question->id.'".*#質問/s',
            $html
        );
        // タグのチップ（<a>）とは別の部品で、チップのクラスは使わない
        $this->assertDoesNotMatchRegularExpression('/<label class="search-tag"[^>]*tag-chip/', $html);
    }

    public function test_検索したあとも_入力した条件がフォームに残る(): void
    {
        $html = $this->search([
            'keyword' => '探す語',
            'category_id' => $this->etc->id,
            'tag_ids' => [$this->learn->id, $this->question->id],
            'published_from' => '2026-11-01',
            'published_to' => '2026-11-15',
        ]);

        $this->assertStringContainsString('name="keyword" value="探す語"', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$this->etc->id.'"\s+selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="'.$this->tech->id.'"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/value="'.$this->learn->id.'"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="'.$this->stumble->id.'"\s+checked/', $html);
        $this->assertMatchesRegularExpression('/value="'.$this->question->id.'"\s+checked/', $html);
        $this->assertStringContainsString('name="published_from" value="2026-11-01"', $html);
        $this->assertStringContainsString('name="published_to" value="2026-11-15"', $html);
    }

    public function test_キーワードの特殊文字は画面に出すときエスケープされる(): void
    {
        $html = $this->search(['keyword' => '"><script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_条件を何も入れずに検索すると_今までどおり全ポストが新しい順に並び_件数は出ない(): void
    {
        $this->publish('古いポスト', ['published_at' => now()->subDays(2)]);
        $this->publish('新しいポスト', ['published_at' => now()->subHour()]);

        $html = $this->search([
            'keyword' => '',
            'category_id' => '',
            'published_from' => '',
            'published_to' => '',
        ]);

        $this->assertSame(2, $this->articleCount($html));
        $this->assertStringNotContainsString('class="search-count"', $html);
        $this->assertLessThan(strpos($html, '古いポスト'), strpos($html, '新しいポスト'));
    }

    // ---- トピック・タグ ----

    public function test_トピックで絞ると_そのトピックのポストだけが出る(): void
    {
        $this->publish('技術のポスト', ['category_id' => $this->tech->id]);
        $this->publish('雑記のポスト', ['category_id' => $this->etc->id]);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['category_id' => $this->etc->id]))
            ->assertOk()
            ->assertSee('雑記のポスト')
            ->assertDontSee('技術のポスト');
    }

    public function test_タグを1つ選ぶと_そのタグのポストだけが出る(): void
    {
        $this->publish('学びのポスト', [], [$this->learn]);
        $this->publish('質問のポスト', [], [$this->question]);
        $this->publish('タグなしのポスト');

        $this->actingAs($this->me)
            ->get(route('posts.index', ['tag_ids' => [$this->learn->id]]))
            ->assertOk()
            ->assertSee('学びのポスト')
            ->assertDontSee('質問のポスト')
            ->assertDontSee('タグなしのポスト');
    }

    public function test_タグを複数選ぶと_全部持つポストだけが出て_片方しか持たないポストは出ない(): void
    {
        $this->publish('両方のポスト', [], [$this->learn, $this->question, $this->stumble]);
        $this->publish('学びだけのポスト', [], [$this->learn]);
        $this->publish('質問だけのポスト', [], [$this->question]);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['tag_ids' => [$this->learn->id, $this->question->id]]))
            ->assertOk()
            ->assertSee('両方のポスト')
            ->assertDontSee('学びだけのポスト')
            ->assertDontSee('質問だけのポスト');
    }

    public function test_tagとtag_idsを一緒に指定すると_両方のタグで絞る(): void
    {
        $this->publish('両方のポスト', [], [$this->learn, $this->question]);
        $this->publish('学びだけのポスト', [], [$this->learn]);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['tag' => $this->question->id, 'tag_ids' => [$this->learn->id]]))
            ->assertOk()
            ->assertSee('両方のポスト')
            ->assertDontSee('学びだけのポスト');
    }

    public function test_絞ったあとも_各ポストには付いているタグすべてが出る(): void
    {
        $this->publish('三つ付いたポスト', [], [$this->learn, $this->stumble, $this->question]);

        $html = $this->search(['tag_ids' => [$this->learn->id]]);

        $this->assertMatchesRegularExpression(
            '/#学び.*#つまずき.*#質問/s',
            $this->articleOf($html, '三つ付いたポスト')
        );
    }

    // ---- 投稿日 ----

    /**
     * 日付の境目をまたぐポスト 5 件（アプリのタイムゾーンは UTC）。
     */
    private function publishAroundNov10(): void
    {
        $this->publish('前日の終わり', ['published_at' => Carbon::parse('2026-11-09 23:59:59')]);
        $this->publish('当日の始まり', ['published_at' => Carbon::parse('2026-11-10 00:00:00')]);
        $this->publish('当日の昼', ['published_at' => Carbon::parse('2026-11-10 12:00:00')]);
        $this->publish('当日の終わり', ['published_at' => Carbon::parse('2026-11-10 23:59:59')]);
        $this->publish('翌日の始まり', ['published_at' => Carbon::parse('2026-11-11 00:00:00')]);
    }

    public function test_開始日だけ入れると_その日の0時以降のポストだけが出る(): void
    {
        $this->publishAroundNov10();

        $this->actingAs($this->me)
            ->get(route('posts.index', ['published_from' => '2026-11-10']))
            ->assertOk()
            ->assertDontSee('前日の終わり')
            ->assertSee('当日の始まり')
            ->assertSee('当日の昼')
            ->assertSee('当日の終わり')
            ->assertSee('翌日の始まり');
    }

    public function test_終了日だけ入れると_その日の23時59分までのポストだけが出る(): void
    {
        $this->publishAroundNov10();

        $this->actingAs($this->me)
            ->get(route('posts.index', ['published_to' => '2026-11-10']))
            ->assertOk()
            ->assertSee('前日の終わり')
            ->assertSee('当日の始まり')
            ->assertSee('当日の昼')
            ->assertSee('当日の終わり') // 終了日当日のポストも出る
            ->assertDontSee('翌日の始まり');
    }

    public function test_開始日と終了日を入れると_両端の日を含む期間のポストだけが出る(): void
    {
        $this->publishAroundNov10();
        $this->publish('二日後のポスト', ['published_at' => Carbon::parse('2026-11-12 12:00:00')]);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['published_from' => '2026-11-10', 'published_to' => '2026-11-11']))
            ->assertOk()
            ->assertDontSee('前日の終わり')
            ->assertSee('当日の始まり')
            ->assertSee('当日の終わり')
            ->assertSee('翌日の始まり')
            ->assertDontSee('二日後のポスト');
    }

    public function test_開始日と終了日が同じ日なら_その日のポストだけが出る(): void
    {
        $this->publishAroundNov10();

        $html = $this->search(['published_from' => '2026-11-10', 'published_to' => '2026-11-10']);

        $this->assertSame(3, $this->articleCount($html));
        $this->assertStringNotContainsString('前日の終わり', $html);
        $this->assertStringNotContainsString('翌日の始まり', $html);
    }

    // ---- キーワード ----

    public function test_タイトルの一部でヒットする(): void
    {
        $this->publish('マイグレーションの話');
        $this->publish('散歩の話');

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => 'グレーション']))
            ->assertOk()
            ->assertSee('マイグレーションの話')
            ->assertDontSee('散歩の話');
    }

    public function test_本文の一部でヒットする(): void
    {
        $this->publish('本文ヒットのポスト', ['content' => '今日はベランダで夕焼けを見た']);
        $this->publish('本文ヒットしないポスト', ['content' => '雨の一日だった']);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => '夕焼け']))
            ->assertOk()
            ->assertSee('本文ヒットのポスト')
            ->assertDontSee('本文ヒットしないポスト');
    }

    public function test_投稿者名の一部でヒットする(): void
    {
        $tanaka = User::factory()->create(['name' => '田中たろう']);
        $this->publish('田中さんのポスト', ['user_id' => $tanaka->id]);
        $this->publish('別の人のポスト');

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => '中たろ']))
            ->assertOk()
            ->assertSee('田中さんのポスト')
            ->assertDontSee('別の人のポスト');
    }

    public function test_返信の本文の一部でヒットする(): void
    {
        $hit = $this->publish('返信本文でヒットするポスト');
        $this->publish('返信のないポスト');
        $this->publish('別の返信のポスト');
        $this->reply($hit, $this->me, 'ありがとう、助かりました');
        $this->reply(Post::where('title', '別の返信のポスト')->first(), $this->me, '関係のない返信');

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => '助かり']))
            ->assertOk()
            ->assertSee('返信本文でヒットするポスト')
            ->assertDontSee('返信のないポスト')
            ->assertDontSee('別の返信のポスト')
            ->assertDontSee('ありがとう、助かりました'); // ヒットした返信は出さない（ポストだけ）
    }

    public function test_返信者名の一部でヒットする(): void
    {
        $sato = User::factory()->create(['name' => '佐藤はなこ']);
        $hit = $this->publish('佐藤さんが返信したポスト');
        $this->publish('誰も返信していないポスト');
        $this->reply($hit, $sato, 'よろしくお願いします');

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => '藤はな']))
            ->assertOk()
            ->assertSee('佐藤さんが返信したポスト')
            ->assertDontSee('誰も返信していないポスト');
    }

    public function test_メールアドレスだけが一致するポストは出ない(): void
    {
        $yamada = User::factory()->create(['name' => '山田', 'email' => 'secret-mail@example.com']);
        $this->publish('山田さんのポスト', ['user_id' => $yamada->id]);
        $replied = $this->publish('山田さんが返信したポスト');
        $this->reply($replied, $yamada, '返信です');

        $html = $this->search(['keyword' => 'secret-mail']);

        $this->assertSame(0, $this->articleCount($html));
        $this->assertStringContainsString('該当するポストがありません。', $html);
    }

    public function test_返信が複数ヒットしても_ポストは1回だけ出る(): void
    {
        $post = $this->publish('返信が二つあるポスト');
        $this->reply($post, $this->me, 'Eager Loading で直した');
        $this->reply($post, $this->author, 'Eager Loading、便利だよね');

        $html = $this->search(['keyword' => 'Eager Loading']);

        $this->assertSame(1, $this->articleCount($html));
        $this->assertStringContainsString('1件', $html);
    }

    public function test_スペース入りのキーワードは_1つの文字列として探す(): void
    {
        $this->publish('続いているポスト', ['content' => 'laravel test を書いた']);
        $this->publish('離れているポスト', ['content' => 'laravel を使って、あとで test を書いた']);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => 'laravel test']))
            ->assertOk()
            ->assertSee('続いているポスト')
            ->assertDontSee('離れているポスト');
    }

    public function test_英字の大文字小文字を区別せずにヒットする(): void
    {
        $this->publish('英字のポスト', ['content' => 'Laravel の話']);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => 'lARAVEL']))
            ->assertOk()
            ->assertSee('英字のポスト');
    }

    public function test_パーセントとアンダースコアはワイルドカードにならず_その文字そのものを探す(): void
    {
        $this->publish('パーセントのポスト', ['content' => '達成率は100%だった']);
        $this->publish('アンダースコアのポスト', ['content' => 'snake_case と書く']);
        $this->publish('普通のポスト', ['content' => 'snakeXcase と書く']);

        $percent = $this->search(['keyword' => '%']);
        $this->assertSame(1, $this->articleCount($percent));
        $this->assertStringContainsString('パーセントのポスト', $percent);

        $underscore = $this->search(['keyword' => '_']);
        $this->assertSame(1, $this->articleCount($underscore));
        $this->assertStringContainsString('アンダースコアのポスト', $underscore);

        $snake = $this->search(['keyword' => 'snake_case']);
        $this->assertSame(1, $this->articleCount($snake));
        $this->assertStringNotContainsString('普通のポスト', $snake);
    }

    public function test_バックスラッシュも文字として探す(): void
    {
        $this->publish('パスのポスト', ['content' => 'C:\\Users に置いた']);
        $this->publish('別のポスト', ['content' => 'C:Users と書いた']);

        $html = $this->search(['keyword' => 'C:\\Users']);

        $this->assertSame(1, $this->articleCount($html));
        $this->assertStringContainsString('パスのポスト', $html);
    }

    public function test_空のキーワードとスペースだけのキーワードは_条件なしと同じ(): void
    {
        $this->publish('ひとつ目');
        $this->publish('ふたつ目');

        foreach (['', '   '] as $keyword) {
            $html = $this->search(['keyword' => $keyword]);

            $this->assertSame(2, $this->articleCount($html));
            $this->assertStringNotContainsString('class="search-count"', $html);
        }
    }

    // ---- 組み合わせ・下書き ----

    public function test_複数の条件を入れると_すべて満たすポストだけが出る(): void
    {
        $this->publish('全部満たすポスト', [
            'category_id' => $this->tech->id,
            'content' => '検索語を含む',
            'published_at' => Carbon::parse('2026-11-10 12:00:00'),
        ], [$this->learn, $this->question]);
        $this->publish('トピックが違うポスト', [
            'category_id' => $this->etc->id,
            'content' => '検索語を含む',
            'published_at' => Carbon::parse('2026-11-10 12:00:00'),
        ], [$this->learn, $this->question]);
        $this->publish('タグが足りないポスト', [
            'content' => '検索語を含む',
            'published_at' => Carbon::parse('2026-11-10 12:00:00'),
        ], [$this->learn]);
        $this->publish('期間が違うポスト', [
            'content' => '検索語を含む',
            'published_at' => Carbon::parse('2026-10-01 12:00:00'),
        ], [$this->learn, $this->question]);
        $this->publish('キーワードが違うポスト', [
            'content' => '別の本文',
            'published_at' => Carbon::parse('2026-11-10 12:00:00'),
        ], [$this->learn, $this->question]);

        $html = $this->search([
            'keyword' => '検索語',
            'category_id' => $this->tech->id,
            'tag_ids' => [$this->learn->id, $this->question->id],
            'published_from' => '2026-11-01',
            'published_to' => '2026-11-30',
        ]);

        $this->assertSame(1, $this->articleCount($html));
        $this->assertStringContainsString('全部満たすポスト', $html);
    }

    public function test_キーワードの条件は_ほかの条件を巻き込まない(): void
    {
        // タイトルにも本文にも返信にも語が入っていて、どの OR にも当たるが、トピックが違うので出ない
        $other = $this->publish('語を含むポスト', ['category_id' => $this->etc->id, 'content' => '語を含む']);
        $this->reply($other, $this->me, '語を含む返信');

        $html = $this->search(['keyword' => '語を含む', 'category_id' => $this->tech->id]);

        $this->assertSame(0, $this->articleCount($html));
    }

    public function test_下書きは_ヒットしても本人にも他人にも出ない(): void
    {
        $draft = $this->publish('下書きのタイトル語', [
            'user_id' => $this->me->id,
            'content' => '下書きの本文語',
            'published_at' => null,
        ], [$this->learn]);
        $this->publish('公開のポスト', ['content' => '下書きの本文語を含む公開']);
        $this->reply($draft, $this->author, '下書きへの返信語');

        // 本人（$this->me）も他人（$this->author）も、下書きは検索結果に出ない
        foreach ([$this->me, $this->author] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('posts.index', ['keyword' => '下書きのタイトル語']))
                ->assertOk()
                ->assertDontSee('下書きのタイトル語</p>', false)
                ->assertSee('該当するポストがありません。');

            $this->actingAs($viewer)
                ->get(route('posts.index', ['keyword' => '下書きへの返信語']))
                ->assertOk()
                ->assertSee('該当するポストがありません。');

            $this->actingAs($viewer)
                ->get(route('posts.index', ['tag_ids' => [$this->learn->id]]))
                ->assertOk()
                ->assertSee('該当するポストがありません。');

            $this->actingAs($viewer)
                ->get(route('posts.index', ['keyword' => '下書きの本文語']))
                ->assertOk()
                ->assertSee('公開のポスト')
                ->assertDontSee('<p class="post-title">下書きのタイトル語</p>', false);
        }
    }

    // ---- 件数・案内・並び ----

    public function test_検索すると件数が出る(): void
    {
        $this->publish('ひとつ目のポスト', ['content' => '共通語']);
        $this->publish('ふたつ目のポスト', ['content' => '共通語']);
        $this->publish('関係ないポスト', ['content' => '別の本文']);

        $html = $this->search(['keyword' => '共通語']);

        $this->assertMatchesRegularExpression('/<p class="search-count"[^>]*>2件<\/p>/', $html);
    }

    public function test_条件を入れずに開くと_件数は出ない(): void
    {
        $this->publish('ひとつ目のポスト');

        $this->actingAs($this->me)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertDontSee('class="search-count"', false);
    }

    public function test_該当がないと_0件と専用の案内が出る(): void
    {
        $this->publish('あるポスト');

        $html = $this->search(['keyword' => '存在しない語']);

        $this->assertMatchesRegularExpression('/<p class="search-count"[^>]*>0件<\/p>/', $html);
        $this->assertStringContainsString('該当するポストがありません。', $html);
        $this->assertStringNotContainsString('まだポストがありません。', $html);
    }

    public function test_ポストが1件もないときは_今までどおりまだポストがありませんが出る(): void
    {
        $this->actingAs($this->me)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSee('まだポストがありません。')
            ->assertDontSee('該当するポストがありません。');
    }

    public function test_検索結果は公開した日時の新しい順に並ぶ(): void
    {
        $this->publish('一番古い', ['content' => '共通語', 'published_at' => now()->subDays(3)]);
        $this->publish('真ん中', ['content' => '共通語', 'published_at' => now()->subDays(2)]);
        $this->publish('一番新しい', ['content' => '共通語', 'published_at' => now()->subDay()]);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => '共通語']))
            ->assertOk()
            ->assertSeeInOrder(['一番新しい', '真ん中', '一番古い']);
    }

    // ---- 入力エラー ----

    public function test_キーワードは100字までで_101字はエラーになる(): void
    {
        $this->publish('あるポスト');

        // 100 字ちょうどは通る
        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => str_repeat('あ', 100)]))
            ->assertOk()
            ->assertSee('該当するポストがありません。');

        $this->assertSearchError(['keyword' => str_repeat('あ', 101)], 'keyword', 'キーワードは100字以内で入力してください。');
    }

    public function test_キーワードが文字列でないとエラーになる(): void
    {
        $this->assertSearchError(['keyword' => ['a']], 'keyword', 'キーワードは文字で入力してください。');
    }

    public function test_エラーのとき_入力した値がフォームに残る(): void
    {
        $this->publish('あるポスト');

        $html = $this->actingAs($this->me)
            ->get(route('posts.index', [
                'keyword' => '残る語',
                'category_id' => $this->etc->id,
                'tag_ids' => [$this->question->id],
                'published_from' => '2026-11-20',
                'published_to' => '2026-11-10',
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="keyword" value="残る語"', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$this->etc->id.'"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/value="'.$this->question->id.'"\s+checked/', $html);
        $this->assertStringContainsString('name="published_from" value="2026-11-20"', $html);
        $this->assertStringContainsString('name="published_to" value="2026-11-10"', $html);
    }

    public function test_存在しないトピックはエラーになる(): void
    {
        $this->publish('あるポスト');

        $this->assertSearchError(['category_id' => 9999], 'category_id', '選択したトピックは存在しません。');
        $this->assertSearchError(['category_id' => 'abc'], 'category_id', '選択したトピックは存在しません。');
    }

    public function test_存在しないタグはエラーになる(): void
    {
        $this->publish('あるポスト');

        $this->assertSearchError(['tag_ids' => [9999]], 'tag_ids.0', '選択したタグは存在しません。');
        $this->assertSearchError(['tag_ids' => ['abc']], 'tag_ids.0', '選択したタグは存在しません。');
    }

    public function test_tag_idsが配列でない形だとエラーになる(): void
    {
        $this->assertSearchError(['tag_ids' => '1'], 'tag_ids', 'タグの選択が正しくありません。');
    }

    public function test_日付でない値はエラーになる(): void
    {
        $this->publish('あるポスト');

        $this->assertSearchError(['published_from' => 'abc'], 'published_from', '投稿日は日付で入力してください。');
        $this->assertSearchError(['published_to' => 'abc'], 'published_to', '投稿日は日付で入力してください。');
        $this->assertSearchError(['published_from' => '2026-11-1'], 'published_from', '投稿日は日付で入力してください。');
        $this->assertSearchError(['published_to' => '2026-02-30'], 'published_to', '投稿日は日付で入力してください。');
        $this->assertSearchError(['published_from' => ['2026-11-01']], 'published_from', '投稿日は日付で入力してください。');
    }

    public function test_開始日が終了日より後だとエラーになる(): void
    {
        $this->publish('あるポスト');

        $this->assertSearchError(
            ['published_from' => '2026-11-20', 'published_to' => '2026-11-10'],
            'published_from',
            '開始日は終了日以前の日付にしてください。'
        );
    }

    public function test_開始日と終了日が同じ日_または片方だけなら_エラーにならない(): void
    {
        foreach ([
            ['published_from' => '2026-11-10', 'published_to' => '2026-11-10'],
            ['published_from' => '2026-11-10'],
            ['published_to' => '2026-11-10'],
        ] as $query) {
            $this->actingAs($this->me)
                ->get(route('posts.index', $query))
                ->assertOk()
                ->assertViewHas('errors', fn (ViewErrorBag $errors) => $errors->isEmpty());
        }
    }

    public function test_片方の日付が不正なとき_前後のエラーは重ねて出ない(): void
    {
        $this->actingAs($this->me)
            ->get(route('posts.index', ['published_from' => '2026-11-10', 'published_to' => 'abc']))
            ->assertOk()
            ->assertViewHas('errors', fn (ViewErrorBag $errors) => $errors->first('published_to') === '投稿日は日付で入力してください。'
                && ! $errors->has('published_from'))
            ->assertDontSee('開始日は終了日以前の日付にしてください。');

        $this->actingAs($this->me)
            ->get(route('posts.index', ['published_from' => 'abc', 'published_to' => '2026-11-10']))
            ->assertOk()
            ->assertViewHas('errors', fn (ViewErrorBag $errors) => $errors->get('published_from') === ['投稿日は日付で入力してください。'])
            ->assertDontSee('開始日は終了日以前の日付にしてください。');
    }

    public function test_複数の項目が不正なら_メッセージがまとめて出る(): void
    {
        $this->actingAs($this->me)
            ->get(route('posts.index', ['category_id' => 9999, 'published_from' => 'abc']))
            ->assertOk()
            ->assertSee('選択したトピックは存在しません。')
            ->assertSee('投稿日は日付で入力してください。');
    }

    public function test_tagの不正な値は今までどおり404(): void
    {
        $this->actingAs($this->me)->get('/posts?tag=9999')->assertNotFound();
        $this->actingAs($this->me)->get('/posts?tag=1abc')->assertNotFound();
        $this->actingAs($this->me)->get('/posts?tag[]=1')->assertNotFound();
    }

    // ---- 認証・認可 ----

    public function test_ログアウトしたまま検索のページを開くと_ログイン画面に飛ばされる(): void
    {
        $this->get(route('posts.index', ['keyword' => '何か']))->assertRedirect(route('login'));
    }

    public function test_検索結果でも_編集と削除は本人のポストにだけ出る(): void
    {
        $mine = $this->publish('自分のポスト', ['user_id' => $this->me->id, 'content' => '共通語']);
        $theirs = $this->publish('他人のポスト', ['content' => '共通語']);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['keyword' => '共通語']))
            ->assertOk()
            ->assertSee(route('posts.edit', $mine), false)
            ->assertSee('action="'.route('posts.destroy', $mine).'"', false)
            ->assertDontSee(route('posts.edit', $theirs))
            ->assertDontSee('action="'.route('posts.destroy', $theirs).'"', false);
    }

    public function test_検索結果でも_いいねとタグと編集済みの表示は今までどおり(): void
    {
        $post = $this->publish('表示確認のポスト', ['content' => '共通語'], [$this->learn]);
        $post->likes()->attach($this->me->id);
        $at = now()->subDay();
        $post->forceFill(['published_at' => $at, 'created_at' => $at, 'updated_at' => now()])->save();

        $article = $this->articleOf($this->search(['keyword' => '共通語']), '表示確認のポスト');

        $this->assertStringContainsString('#学び', $article);
        $this->assertStringContainsString('編集済み', $article);
        $this->assertStringContainsString('action="'.route('posts.unlike', $post).'"', $article);
        $this->assertStringContainsString('<span class="like-count">1</span>', $article);
    }

    // ---- タグのチップ（今までどおり） ----

    public function test_条件がないときだけ_チップのすべてが選択中になる(): void
    {
        $this->publish('あるポスト');

        $this->assertMatchesRegularExpression('/tag-chip active"[^>]*>すべて</', $this->search());
        $this->assertDoesNotMatchRegularExpression('/tag-chip active"[^>]*>すべて</', $this->search(['keyword' => 'あ']));
        $this->assertDoesNotMatchRegularExpression('/tag-chip active"[^>]*>すべて</', $this->search(['category_id' => $this->tech->id]));
        $this->assertDoesNotMatchRegularExpression('/tag-chip active"[^>]*>すべて</', $this->search(['tag' => $this->learn->id]));
        // 空欄だけの検索は、条件なしと同じ
        $this->assertMatchesRegularExpression('/tag-chip active"[^>]*>すべて</', $this->search(['keyword' => '', 'category_id' => '']));
    }

    public function test_チップのリンクは今までどおり_そのタグ1つだけで絞る(): void
    {
        $this->publish('学びのポスト', ['content' => '共通語'], [$this->learn]);
        $this->publish('質問のポスト', ['content' => '共通語'], [$this->question]);

        $html = $this->search(['keyword' => '共通語']);

        // チップのリンクは検索条件を引き継がず、?tag={id} だけ
        $this->assertStringContainsString('href="'.route('posts.index', ['tag' => $this->learn->id]).'" class="tag-chip"', $html);

        $this->actingAs($this->me)
            ->get(route('posts.index', ['tag' => $this->learn->id]))
            ->assertOk()
            ->assertSee('学びのポスト')
            ->assertDontSee('質問のポスト');
    }

    public function test_tagだけで絞ったときも_件数と案内が出る(): void
    {
        $this->publish('学びのポスト', [], [$this->learn]);

        $this->assertMatchesRegularExpression(
            '/<p class="search-count"[^>]*>1件<\/p>/',
            $this->search(['tag' => $this->learn->id])
        );

        $html = $this->search(['tag' => $this->question->id]);
        $this->assertStringContainsString('該当するポストがありません。', $html);
        $this->assertStringNotContainsString('まだポストがありません。', $html);
    }

    // ---- seeder ----

    public function test_seederで返信が6件入り_返信本文と返信者名で検索できる(): void
    {
        // setUp で作ったテスト用のデータを消してから、本物の seeder を流す
        Tag::query()->delete();
        Category::query()->delete();
        User::query()->delete();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, Reply::count());

        $haruka = User::where('email', 'usera@example.com')->first();
        $at = fn (string $keyword) => $this->actingAs($haruka)
            ->get(route('posts.index', ['keyword' => $keyword]))
            ->assertOk()
            ->getContent();

        // 返信本文だけにある語。同じ語の返信が 2 件あっても、ポストは 1 回だけ
        $eager = $at('Eager Loading');
        $this->assertSame(1, $this->articleCount($eager));
        $this->assertStringContainsString('N+1にはまった', $eager);

        $cut = $at('切り出す');
        $this->assertSame(1, $this->articleCount($cut));
        $this->assertStringContainsString('バリデーションの置き場所', $cut);

        $forgot = $at('直し忘れ');
        $this->assertSame(1, $this->articleCount($forgot));
        $this->assertStringContainsString('今日の失敗', $forgot);

        // 返信者名: ゆいが返信したポストが、ゆい自身のポストと一緒に出る
        $yui = $at('ゆい');
        $this->assertStringContainsString('深夜のラーメン', $yui);
        $this->assertStringContainsString('散歩日和', $yui); // ゆいの投稿
    }

    // ---- 回帰（今までどおり） ----

    public function test_検索を使わない一覧は今までどおり_新しい順に全件が並ぶ(): void
    {
        $this->publish('古いポスト', ['published_at' => now()->subDays(2)]);
        $this->publish('新しいポスト', ['published_at' => now()->subDay()]);
        $this->publish('下書きのポスト', ['published_at' => null]);

        $this->actingAs($this->me)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSeeInOrder(['新しいポスト', '古いポスト'])
            ->assertDontSee('下書きのポスト');
    }
}
