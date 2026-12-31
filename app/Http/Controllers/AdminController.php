<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Category;
use App\Models\Tag;

class AdminController extends Controller
{
    public function index()
    {
        // お問い合わせ一覧を取得（1ページ7件）
        $contacts = Contact::with(['category', 'tags'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(7);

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
}