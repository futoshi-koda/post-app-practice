<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Reply;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // トピック（カテゴリ）
        $notice = Category::create(['name' => 'お知らせ']);
        $tech = Category::create(['name' => '技術メモ']);
        $etc = Category::create(['name' => '雑記']);

        // タグ（ポストの性格。トピックとは別。名前は「#」なしで保存する）
        $tags = collect(['学び', 'つまずき', '質問', '発見', 'おすすめ'])
            ->mapWithKeys(fn ($name) => [$name => Tag::create(['name' => $name])]);

        // 検証用アカウント（メールとパスワードは変更しない）
        $haruka = User::create([
            'name' => 'はるか',
            'email' => 'usera@example.com',
            'password' => Hash::make('password'),
        ]);

        $daichi = User::create([
            'name' => 'だいち',
            'email' => 'userb@example.com',
            'password' => Hash::make('password'),
        ]);

        $mio = User::create(['name' => 'みお', 'email' => 'mio@example.com', 'password' => Hash::make('password')]);
        $sota = User::create(['name' => 'そうた', 'email' => 'sota@example.com', 'password' => Hash::make('password')]);
        $yui = User::create(['name' => 'ゆい', 'email' => 'yui@example.com', 'password' => Hash::make('password')]);
        $kento = User::create(['name' => 'けんと', 'email' => 'kento@example.com', 'password' => Hash::make('password')]);
        $akari = User::create(['name' => 'あかり', 'email' => 'akari@example.com', 'password' => Hash::make('password')]);

        // ポスト（古い順に定義し、created_at は現在からの経過時間で固定する）
        $posts = [
            [$haruka, $notice, 'はじめまして', 'つぶやき投稿、はじめました。思ったことをぽつぽつ置いていきます。よろしくお願いします。', 200],
            [$daichi, $tech, 'マイグレーションの向き', 'up と down を書く意味がやっと腹落ちした。戻せる変更として書くと安心感が全然違う。', 187],
            [$mio, $etc, '朝のルーティン', 'コーヒーを淹れてから机に座るまでが一番気持ちいい時間かもしれない。', 170],
            [$sota, $tech, 'N+1にはまった', '一覧画面が急に重くなって調べたら N+1 だった。with() を1個足すだけで直るの、拍子抜けする。', 166],
            [$yui, $etc, '散歩日和', '午後から近所を1時間歩いた。歩いてる間に詰まってたバグの原因を思いついたのはなぜ。', 150],
            [$haruka, $tech, 'バリデーションの置き場所', 'コントローラーに書くかFormRequestに分けるか迷い中。画面が増えてきたら分ける、でいいのかな。', 141],
            [$kento, $etc, '今日の失敗', 'seeder を直したのに migrate だけ実行して「変わらない！」と10分悩んだ。fresh --seed でした。', 133],
            [$akari, $notice, '読書メモはじめます', '読んだ本の要点をトピック「お知らせ」じゃなくて雑記に置くべきだった気もする。まあいいか。', 120],
            [$daichi, $etc, '深夜のラーメン', '我慢できずに食べてしまった。後悔はしていない。明日の自分がなんとかする。', 111],
            [$mio, $tech, 'ルートの命名', 'route(\'posts.index\') みたいに名前で呼べるようにしておくと、URLを変えてもリンクが壊れないの偉い。', 100],
            [$sota, $etc, '観葉植物を買った', 'デスクに緑があるだけで作業のやる気が2割増える気がする。枯らさないように頑張る。', 92],
            [$yui, $tech, 'ミドルウェアのイメージ', '駅の改札みたいなものだと理解した。ホームに入る前に切符を確認する場所。auth はまさにそれ。', 85],
            [$haruka, $etc, '雨の日の勉強', '外が雨だと集中できる説、自分にはけっこう当てはまる。今日は進んだ。', 74],
            [$kento, $tech, 'ポリシーを書いた', '「自分のポストだけ編集できる」を if 文の散らばりじゃなくて Policy に集めるの、読みやすくて良い。', 66],
            [$akari, $etc, '週末の予定', '土曜は友だちとカフェ巡り。日曜は溜まった課題を消化する日にする。宣言することで自分を縛る。', 58],
            [$daichi, $notice, '勉強会やります', '来週の金曜、オンラインでLaravelのもくもく会をやります。初心者歓迎です。気軽にどうぞ。', 49],
            [$mio, $etc, '猫が邪魔をする', 'キーボードの上に乗ってくるのでペアプロの相手だと思うことにした。無言のレビュアー。', 41],
            [$sota, $notice, 'プロフィール画像の話', 'アイコンの色が名前で決まるの、地味に気に入っている。私はずっとこの色でいたい。', 36],
            [$yui, $etc, '早起きチャレンジ3日目', '3日続いた。えらい。ご褒美に少しいいパンを買った。明日も起きられるかは別の話。', 26],
            [$haruka, $tech, 'テストを先に書いてみた', '先にテストを書くと「何ができたら完成か」を先に決めることになるんだな。設計の練習にもなる気がする。', 20],
            [$kento, $etc, '夕焼けがすごかった', 'ベランダから見えた空が完全に優勝していた。写真では伝わらないやつ。', 13],
            [$akari, $tech, 'コミットの粒度', '「あとで読む人が困らない大きさ」って言われて納得した。未来の自分も他人。', 9],
            [$daichi, $tech, 'ログの読み方が変わった', 'エラー画面を上から全部読むのをやめて、最初の1行と自分のコードの行だけ探すようにしたら速くなった。', 5],
            [$mio, $notice, '今週の振り返り', '進んだこと: 認可の仕組みが分かった。来週: 一覧画面の使い勝手をもう少し良くしたい。', 3],
            [$sota, $etc, '休憩宣言', '2時間集中したのでアイス食べます。溶ける前に食べ切るまでが休憩です。', 1],
        ];

        // タグを付けるポスト（$posts の何番目か => タグ名）。半分ほどに付け、タグなしのポストも残す。
        // 5 つのタグがすべてどこかのポストに付くようにしている
        $postTags = [
            1 => ['学び'],
            3 => ['つまずき', '学び'],
            5 => ['質問'],
            6 => ['つまずき'],
            9 => ['発見', '学び'],
            10 => ['おすすめ'],
            11 => ['発見'],
            13 => ['学び', 'おすすめ'],
            15 => ['おすすめ'],
            19 => ['学び'],
            21 => ['質問'],
            22 => ['発見', 'おすすめ'],
        ];

        $postsByTitle = [];

        foreach ($posts as $index => [$user, $category, $title, $content, $hoursAgo]) {
            $post = Post::create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'title' => $title,
                'content' => $content,
                'created_at' => now()->subHours($hoursAgo),
                'updated_at' => now()->subHours($hoursAgo),
                // 公開した日時。ここに入れたポストは公開済み（null なら下書き）
                'published_at' => now()->subHours($hoursAgo),
            ]);

            $post->tags()->attach(
                collect($postTags[$index] ?? [])->map(fn ($name) => $tags[$name]->id)->all()
            );

            $postsByTitle[$title] = $post;
        }

        // リプライ（検索で返信の本文・返信者名を試せるように 6 件。docs/post-search.md）。
        // [返信先のポストのタイトル, 返信した人, 本文, 返信先の公開から何分後か]
        $replies = [
            ['N+1にはまった', $daichi, 'with() は本当に助かる。うちも Eager Loading で直したよ', 30],
            ['N+1にはまった', $mio, 'Eager Loading、最初は呪文に見えたな', 90],
            ['バリデーションの置き場所', $kento, '画面が増える前に切り出す派です。あとから直すのは大変だったよ', 45],
            ['今日の失敗', $akari, '私は .env を直し忘れて 30 分悩んだことあるよ…', 20],
            ['深夜のラーメン', $yui, '明日の自分に任せる派です', 15],
            ['ポリシーを書いた', $haruka, 'Policy にまとめると読みやすいよね', 60],
        ];

        foreach ($replies as [$postTitle, $user, $content, $minutesAfter]) {
            $post = $postsByTitle[$postTitle];
            $at = $post->published_at->copy()->addMinutes($minutesAfter);

            // created_at は fillable ではないので、forceFill で入れる
            (new Reply([
                'user_id' => $user->id,
                'post_id' => $post->id,
                'content' => $content,
            ]))->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }

        // 下書き（書いた本人だけが見られる）。練習用の 2 アカウントに 3 件ずつ:
        // ①全項目入り（タグ付き） ②タイトルだけ ③完全に空。[トピック, タイトル, 本文, タグ名, 何分前に保存したか]
        $drafts = [
            [$haruka, [
                [$tech, 'バリデーションの整理メモ', 'FormRequest に分けるかどうか、画面が増えたら決める。まだ迷っている。', ['学び', 'つまずき'], 120],
                [null, '書きかけのタイトル', null, [], 60],
                [null, null, null, [], 30],
            ]],
            [$daichi, [
                [$etc, 'ラーメン屋めぐり', '次の週末に行きたいお店を書き出しておく。', ['おすすめ'], 150],
                [null, '今週の振り返り（仮）', null, [], 90],
                [null, null, null, [], 45],
            ]],
        ];

        foreach ($drafts as [$user, $items]) {
            foreach ($items as [$category, $title, $content, $tagNames, $minutesAgo]) {
                $draft = Post::create([
                    'user_id' => $user->id,
                    'category_id' => $category?->id,
                    'title' => $title,
                    'content' => $content,
                    'published_at' => null,
                    'created_at' => now()->subMinutes($minutesAgo),
                    'updated_at' => now()->subMinutes($minutesAgo),
                ]);

                $draft->tags()->attach(collect($tagNames)->map(fn ($name) => $tags[$name]->id)->all());
            }
        }
    }
}
