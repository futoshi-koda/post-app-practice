<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesContent;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
    use ValidatesContent;

    public function index(Request $request)
    {
        $tags = Tag::orderBy('id')->get();

        // ?tag={タグの id} があれば、そのタグが付いたポストだけに絞る。空（?tag=）は絞り込みなしと同じ。
        // 存在しないタグのほか、配列（?tag[]=1）や数字だけでない値（?tag=1abc）も 404 にする
        // （DB に渡すと '1abc' が 1 として扱われ、タグ 1 の絞り込みになってしまう）
        $selectedTag = null;
        if ($request->filled('tag')) {
            $tagId = $request->query('tag');
            abort_unless(is_string($tagId) && ctype_digit($tagId), 404);

            $selectedTag = $tags->firstWhere('id', (int) $tagId) ?? abort(404);
        }

        // 公開済みのポスト（下書きは除く）を、投稿者・トピック・タグをまとめて読み込み、
        // 公開した日時の新しい順にタイムラインへ一覧表示する。
        // いいねの数（likes_count）と、ログイン中のユーザーが押しているか（liked_by_me）も一緒に取る
        $userId = auth()->id();
        $posts = Post::published()
            ->with(['user', 'category', 'tags' => fn ($query) => $query->orderBy('tags.id')])
            ->when($selectedTag, fn ($query) => $query->whereHas('tags', fn ($q) => $q->where('tags.id', $selectedTag->id)))
            ->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('users.id', $userId)])
            ->latest('published_at')
            ->get();

        return view('posts.index', compact('posts', 'tags', 'selectedTag'));
    }

    /**
     * ログイン中のユーザー自身の下書き一覧。最後に保存した順に並べる。
     */
    public function drafts(Request $request)
    {
        $posts = $request->user()->posts()
            ->whereNull('published_at')
            ->with(['category', 'tags' => fn ($query) => $query->orderBy('tags.id')])
            ->latest('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('posts.drafts', compact('posts'));
    }

    public function create()
    {
        // 編集画面と兼用。保存されていない空の Post を渡すと、入力欄が空の状態で表示される
        $post = new Post;
        $categories = Category::orderBy('id')->get();
        $tags = Tag::orderBy('id')->get();

        return view('posts.edit', compact('post', 'categories', 'tags'));
    }

    public function store(Request $request)
    {
        $asDraft = $this->isDraftRequest($request);
        [$validated, $tagIds] = $this->validatedPostAndTagIds($request, $asDraft);

        // 下書きは published_at が null のまま。公開するときは今の日時を入れる
        $validated['published_at'] = $asDraft ? null : now();

        // ポストの保存とタグの付与は、片方だけ成功した状態を残さないよう一緒に確定する。
        // 投稿者は常にログイン中のユーザー。リクエストに user_id が混ざっていても使わない
        DB::transaction(function () use ($request, $validated, $tagIds) {
            $post = $request->user()->posts()->create($validated);
            $post->tags()->sync($tagIds);
        });

        return redirect()->route($asDraft ? 'posts.drafts' : 'posts.index');
    }

    public function show(Post $post)
    {
        // 下書きは公開前なので、本人でも詳細画面は開けない
        abort_if($post->isDraft(), 404);

        $post->load([
            'user',
            'category',
            'replies' => fn ($query) => $query->with('user')->oldest()->orderBy('id'),
        ]);

        return view('posts.show', compact('post'));
    }

    public function edit(Post $post)
    {
        $this->abortIfOthersDraft($post);
        $this->authorize('update', $post);

        $categories = Category::orderBy('id')->get();
        $tags = Tag::orderBy('id')->get();

        return view('posts.edit', compact('post', 'categories', 'tags'));
    }

    public function update(Request $request, Post $post)
    {
        $this->abortIfOthersDraft($post);
        $this->authorize('update', $post);

        // 下書き保存にできるのは下書きだけ。公開済みのポストを下書きに戻す指定は無視して、公開のまま更新する
        $wasDraft = $post->isDraft();
        $asDraft = $wasDraft && $this->isDraftRequest($request);

        [$validated, $tagIds] = $this->validatedPostAndTagIds($request, $asDraft);

        // タグだけの付け替えでは posts の列が変わらないので、updated_at は動かない（「編集済み」にならない）。
        // ポストの更新とタグの付け替えは、一緒に確定する
        DB::transaction(function () use ($post, $validated, $tagIds, $wasDraft, $asDraft) {
            $post->fill($validated);

            if ($wasDraft && ! $asDraft) {
                // 公開する。published_at と updated_at を同じ値にして、公開した直後に「編集済み」と出ないようにする
                $now = now();
                $post->published_at = $now;
                $post->updated_at = $now;
            }

            $post->save();
            $post->tags()->sync($tagIds);
        });

        return redirect()->route($asDraft ? 'posts.drafts' : 'posts.index');
    }

    public function destroy(Post $post)
    {
        $this->abortIfOthersDraft($post);
        $this->authorize('delete', $post);

        // 投稿者本人だけが削除できる。削除後は、下書きなら下書き一覧、公開済みならタイムラインへ戻る
        $wasDraft = $post->isDraft();
        $post->delete();

        return redirect()->route($wasDraft ? 'posts.drafts' : 'posts.index');
    }

    /**
     * 「下書き保存」のボタンから送られたか（name="action" value="draft"）。
     * 画面のボタンだけに頼らず、サーバー側で値を見て判定する。
     */
    private function isDraftRequest(Request $request): bool
    {
        return $request->input('action') === 'draft';
    }

    /**
     * 他人の下書きは「無い」ものとして 404 にする（403 だと下書きがあることが分かってしまう）。
     * 他人の公開済みポストは、このあとの authorize で今までどおり 403 になる。
     */
    private function abortIfOthersDraft(Post $post): void
    {
        abort_if($post->isDraft() && $post->user_id !== auth()->id(), 404);
    }

    /**
     * 入力チェックのあと、posts に保存する値とタグの id に分けて返す（posts に tag_ids 列は無い）。
     * タグを 1 つも選ばなかったとき（tag_ids が送られない）は、タグなし（空配列）になる。
     *
     * @return array{0: array, 1: array}
     */
    private function validatedPostAndTagIds(Request $request, bool $asDraft): array
    {
        $validated = $this->validatePost($request, $asDraft);
        $tagIds = Arr::pull($validated, 'tag_ids') ?? [];

        return [$validated, $tagIds];
    }

    /**
     * 新規投稿と編集で共通の入力チェック（タイトル・トピック・本文・タグ）。
     * 下書き保存のときは、タイトル・トピック・本文の「必須」を外す（上限と、存在する値かどうかは守る）。
     */
    private function validatePost(Request $request, bool $asDraft): array
    {
        $required = $asDraft ? 'nullable' : 'required';

        return $this->validateContent($request, [
            'title' => $required.'|string|max:255',
            'category_id' => $required.'|exists:categories,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'integer|exists:tags,id',
        ], [
            'title.required' => 'タイトルを入力してください。',
            'title.string' => 'タイトルは文字で入力してください。',
            'title.max' => 'タイトルは255字以内で入力してください。',
            'category_id.required' => 'トピックを選択してください。',
            'category_id.exists' => '選択したトピックは存在しません。',
            'tag_ids.array' => 'タグの選択が正しくありません。',
            'tag_ids.*.integer' => '選択したタグは存在しません。',
            'tag_ids.*.exists' => '選択したタグは存在しません。',
        ], contentRequired: ! $asDraft);
    }
}
