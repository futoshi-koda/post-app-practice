<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>下書き / つぶやき投稿アプリ</title>
    <style>
        @include('posts._styles')
    </style>
</head>
<body>
    @php
        $grad = config('post_ui.avatar_gradients');
        [$g1, $g2] = $grad[crc32(auth()->user()->name) % count($grad)];
    @endphp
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
                <span>下書き</span>
                <span class="title-actions">
                    <a href="{{ route('posts.index') }}" class="draft-link">ホーム</a>
                    <a href="{{ route('posts.create') }}" class="new-post-btn">ポストする</a>
                </span>
            </div>
        </header>

        <main class="feed">
            @if($posts->isEmpty())
                <p class="empty">下書きはありません。</p>
            @else
                @foreach ($posts as $post)
                    <article class="post">
                        <div class="avatar" style="background: linear-gradient(135deg, {{ $g1 }}, {{ $g2 }});">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
                        <div class="post-body">
                            <div class="post-head">
                                <span class="name">{{ auth()->user()->name }}</span>
                                <span class="draft-badge">下書き</span>
                                <span class="time">{{ $post->updated_at->format('n月j日 H:i') }} 保存</span>
                                @if($post->category)
                                    @php
                                        [$tBg, $tFg] = config('post_ui.topic_tones')[$post->category->name] ?? ['#F0F1F3', '#57606A'];
                                    @endphp
                                    <span class="topic" style="background: {{ $tBg }}; color: {{ $tFg }};">{{ $post->category->name }}</span>
                                @endif
                            </div>
                            <p class="post-title">{{ $post->title ?? '(タイトルなし)' }}</p>
                            @if($post->content !== null && $post->content !== '')
                                <p class="post-text">{{ $post->content }}</p>
                            @endif
                            @if($post->tags->isNotEmpty())
                                <div class="post-tags">
                                    @foreach ($post->tags as $tag)
                                        <span class="post-tag">#{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            @endif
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
                        </div>
                    </article>
                @endforeach
            @endif
        </main>
    </div>
</body>
</html>
