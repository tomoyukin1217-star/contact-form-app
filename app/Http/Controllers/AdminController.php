<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexContactRequest;
use App\Models\Contact;
use App\Models\Category;
use App\Models\Tag;

class AdminController extends Controller
{
    public function index(IndexContactRequest $request)
    {
        // バリデーション済みの検索条件を取得
        $validated = $request->validated();

        // お問い合わせの検索クエリを作成
        $query = Contact::with(['category', 'tags']);

        // 名前・メールアドレスで検索
        if (isset($validated['keyword']) && $validated['keyword'] !== '') {
            $keyword = $validated['keyword'];

            $query->where(function ($q) use ($keyword) {
                $q->where('first_name', 'like', "%{$keyword}%")
                    ->orWhere('last_name', 'like', "%{$keyword}%")
                    ->orWhereRaw(
                        "CONCAT(first_name, last_name) LIKE ?",
                        ["%{$keyword}%"]
                    )
                    ->orWhereRaw(
                        "CONCAT(first_name, ' ', last_name) LIKE ?",
                        ["%{$keyword}%"]
                    )
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        // 性別で絞り込み（0は絞り込みなし）
        if (!empty($validated['gender'])) {
            $query->where('gender', $validated['gender']);
        }

        // カテゴリーで絞り込み
        if (!empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        // 登録日で絞り込み
        if (!empty($validated['date'])) {
            $query->whereDate('created_at', $validated['date']);
        }

        // 検索結果を取得（1ページ7件）
        $contacts = $query
            ->latest()
            ->orderByDesc('id')
            ->paginate(7)
            ->withQueryString();

        // カテゴリー一覧を取得
        $categories = Category::all();

        // タグ一覧を取得
        $tags = Tag::all();

        // 管理画面にデータを渡す
        return view('admin.index', compact(
            'contacts',
            'categories',
            'tags'
        ));
    }
    // お問い合わせ詳細表示
    public function show(Contact $contact)
    {
        $contact->load(['category', 'tags']);

        return view('admin.show', compact('contact'));
    }

    // お問い合わせ削除
    public function destroy(Contact $contact)
    {
        $contact->delete();

        return redirect()->route('admin');
    }
}