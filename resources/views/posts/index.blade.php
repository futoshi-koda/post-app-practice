<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ホーム / つぶやき投稿アプリ</title>
    <style>
        @include('posts._styles')
    </style>
</head>
<body>
    <div class="col">
        <header class="chrome">
            <div class="chrome-row">
                <a href="{{ route('posts.index') }}" class="brand"><span class="mark">つ</span>つぶやき投稿アプリ</a>
                <div class="me">
                    <span class="name">{{ auth()->user()->name }}（{{ auth()->user()->email }}）</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="logout-btn">ログアウト</button>
                    </form>
                </div>
            </div>
            <div class="page-title page-title-bar">
                <span>ホーム</span>
                <span class="title-actions">
                    <a href="{{ route('posts.drafts') }}" class="draft-link">下書き</a>
                    <a href="{{ route('posts.create') }}" class="new-post-btn">ポストする</a>
                </span>
            </div>
        </header>

        <main class="feed">
            {{-- 検索フォーム。折りたたまず常に出す。条件は GET のクエリで渡し、入力した値はそのまま残す --}}
            <form method="GET" action="{{ route('posts.index') }}" class="search-form" role="search" aria-label="ポストを検索">
                <label class="search-field">
                    <span class="search-label">キーワード</span>
                    <input type="text" name="keyword" value="{{ $form['keyword'] }}" placeholder="タイトル・本文・投稿者・返信から探す" autocomplete="off">
                </label>
                <div class="search-row">
                    <label class="search-field">
                        <span class="search-label">トピック</span>
                        <select name="category_id">
                            <option value="">指定なし</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($form['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="search-field">
                        <span class="search-label">開始日</span>
                        <input type="date" name="published_from" value="{{ $form['published_from'] }}">
                    </label>
                    <label class="search-field">
                        <span class="search-label">終了日</span>
                        <input type="date" name="published_to" value="{{ $form['published_to'] }}">
                    </label>
                </div>
                <fieldset class="search-tags">
                    <legend class="search-label">タグ</legend>
                    @foreach ($tags as $tag)
                        <label class="search-tag">
                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array((string) $tag->id, $form['tag_ids'], true))>
                            <span>#{{ $tag->name }}</span>
                        </label>
                    @endforeach
                </fieldset>
                @if($searchFailed)
                    <ul class="search-errors" role="alert">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="search-actions">
                    <button type="submit" class="search-btn">検索</button>
                </div>
            </form>

            {{-- タグでの絞り込み。「すべて」+ 用意されたタグ。いま選んでいるものは見た目を変える。
                 「すべて」は、検索条件が 1 つもないときだけ選択中の見た目にする --}}
            <nav class="tag-filter" aria-label="タグで絞り込む">
                <a href="{{ route('posts.index') }}" class="tag-chip{{ ($isSearching || $searchFailed) ? '' : ' active' }}" @unless($isSearching || $searchFailed) aria-current="true" @endunless>すべて</a>
                @foreach ($tags as $tag)
                    <a href="{{ route('posts.index', ['tag' => $tag->id]) }}" class="tag-chip{{ $selectedTag?->id === $tag->id ? ' active' : '' }}" @if($selectedTag?->id === $tag->id) aria-current="true" @endif>#{{ $tag->name }}</a>
                @endforeach
            </nav>

            @if($isSearching)
                <p class="search-count" aria-live="polite">{{ $posts->count() }}件</p>
            @endif

            @if($searchFailed)
                {{-- 入力エラーのときは、一覧も件数も出さない（エラーだけを見せる） --}}
            @elseif($posts->isEmpty())
                @if($isSearching)
                    <p class="empty">該当するポストがありません。</p>
                @else
                    <p class="empty">まだポストがありません。</p>
                @endif
            @else
                @foreach ($posts as $post)
                    @php
                        $grad = config('post_ui.avatar_gradients');
                        [$g1, $g2] = $grad[crc32($post->user->name) % count($grad)];
                        [$tBg, $tFg] = config('post_ui.topic_tones')[$post->category->name] ?? ['#F0F1F3', '#57606A'];
                    @endphp
                    <article class="post">
                        <div class="avatar" style="background: linear-gradient(135deg, {{ $g1 }}, {{ $g2 }});">{{ mb_substr($post->user->name, 0, 1) }}</div>
                        <div class="post-body">
                            <div class="post-head">
                                <span class="name">{{ $post->user->name }}</span>
                                <a href="{{ route('posts.show', $post) }}" class="time">{{ $post->published_at->format('n月j日 H:i') }}</a>
                                @if($post->isEdited())
                                    <span class="edited">編集済み</span>
                                @endif
                                <span class="topic" style="background: {{ $tBg }}; color: {{ $tFg }};">{{ $post->category->name }}</span>
                            </div>
                            <p class="post-title">{{ $post->title }}</p>
                            <a href="{{ route('posts.show', $post) }}" class="post-text-link"><p class="post-text">{{ $post->content }}</p></a>
                            @if($post->tags->isNotEmpty())
                                <div class="post-tags">
                                    @foreach ($post->tags as $tag)
                                        <a href="{{ route('posts.index', ['tag' => $tag->id]) }}" class="post-tag">#{{ $tag->name }}</a>
                                    @endforeach
                                </div>
                            @endif
                            <div class="like-row">
                                <form action="{{ $post->liked_by_me ? route('posts.unlike', $post) : route('posts.like', $post) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="like-btn{{ $post->liked_by_me ? ' liked' : '' }}" aria-pressed="{{ $post->liked_by_me ? 'true' : 'false' }}" aria-label="{{ $post->liked_by_me ? 'いいねを取り消す' : 'いいねする' }}">
                                        <span class="like-icon" aria-hidden="true">{{ $post->liked_by_me ? '♥' : '♡' }}</span>
                                        <span class="like-count">{{ $post->likes_count }}</span>
                                    </button>
                                </form>
                            </div>
                            @canany(['update', 'delete'], $post)
                                <div class="post-actions">
                                    @can('update', $post)
                                        <a href="{{ route('posts.edit', $post) }}">編集</a>
                                    @endcan
                                    @can('delete', $post)
                                        <form action="{{ route('posts.destroy', $post) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">削除</button>
                                        </form>
                                    @endcan
                                </div>
                            @endcanany
                        </div>
                    </article>
                @endforeach
            @endif
        </main>
    </div>
</body>
</html>
