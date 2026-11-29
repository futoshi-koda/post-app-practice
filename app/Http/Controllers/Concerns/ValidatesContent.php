<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * ポストとリプライで共通の「本文」の入力チェック（必須・140字以内）。
 * 文字数の数え方・メッセージを変えるときは、ここだけを直す。
 */
trait ValidatesContent
{
    /**
     * 本文をチェックし、検証済みの値を返す。本文以外の項目は $rules で足し、
     * そのメッセージは $messages で足す（lang/ja は使わず、ルールごとに日本語を指定する）。
     *
     * $contentRequired を false にすると本文の「必須」だけを外す（ポストの下書き保存用。
     * 文字数の上限は下書きでも守る）。空の本文は null で受け取る。
     */
    protected function validateContent(Request $request, array $rules = [], array $messages = [], bool $contentRequired = true): array
    {
        // ブラウザは textarea の改行を \r\n で送るため、1 改行を 1 字として数えるよう \n に揃える
        $content = $request->input('content');
        $request->merge([
            'content' => $content === null ? null : str_replace("\r\n", "\n", (string) $content),
        ]);

        return $request->validate($rules + [
            'content' => ($contentRequired ? 'required' : 'nullable').'|string|max:140',
        ], $messages + [
            'content.required' => '本文を入力してください。',
            'content.max' => '本文は140字以内で入力してください。',
        ]);
    }
}
