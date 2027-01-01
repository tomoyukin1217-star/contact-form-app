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

        // 共通検索処理を使用して一覧を取得
        $contacts = Contact::with(['category', 'tags'])
            ->search($validated)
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