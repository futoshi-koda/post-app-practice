<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 下書き機能のための変更（docs/post-draft.md）。
     * - published_at: 公開した日時。null のポストは下書き
     * - title / category_id / content: 下書きでは空でもよいので nullable にする
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->after('content');
        });

        // 今あるポストはすべて公開済み。並びと表示日時が変わらないよう、作成日時と同じ値にする
        DB::table('posts')->update(['published_at' => DB::raw('created_at')]);

        // Laravel 10 の ->change() には doctrine/dbal が要るので、生 SQL で NOT NULL を外す
        // （外部キー posts_category_id_foreign はそのまま残る）
        DB::statement('ALTER TABLE posts MODIFY title VARCHAR(255) NULL, MODIFY content TEXT NULL, MODIFY category_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // 空の下書きがあると NOT NULL に戻せないので、先に下書きを消す
        DB::table('posts')->whereNull('published_at')->delete();

        DB::statement('ALTER TABLE posts MODIFY title VARCHAR(255) NOT NULL, MODIFY content TEXT NOT NULL, MODIFY category_id BIGINT UNSIGNED NOT NULL');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('published_at');
        });
    }
};
