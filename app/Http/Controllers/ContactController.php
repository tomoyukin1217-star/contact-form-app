<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tag;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\ExportContactRequest;
use Illuminate\Http\Request;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class ContactController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('contact.index', compact('categories', 'tags'));
    }

    public function confirm(StoreContactRequest $request)
    {
        $validated = $request->validated();

        $category = Category::findOrFail($validated['category_id']);
        $tags = Tag::whereIn('id', $validated['tag_ids'] ?? [])->get();

        return view('contact.confirm', compact(
            'validated',
            'category',
            'tags'
        ));
    }

    public function edit(Request $request)
    {
        $input = $request->except('_token');

        $tel = $input['tel'] ?? '';

        $input['tel1'] = substr($tel, 0, -8);
        $input['tel2'] = substr($tel, -8, 4);
        $input['tel3'] = substr($tel, -4);

        return redirect('/')->withInput($input);
    }

    public function store(StoreContactRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $contact = Contact::create(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->attach(
                $validated['tag_ids'] ?? []
            );
        });

        return redirect('/thanks');
    }

    public function thanks()
    {
        return view('contact.thanks');
    }

    // CSVエクスポート
    public function export(ExportContactRequest $request)
    {
        // バリデーション済みの検索条件を取得
        $validated = $request->validated();

        // 検索条件に一致する全件を取得
        $contacts = Contact::with('category')
            ->search($validated)
            ->latest()
            ->orderByDesc('id')
            ->get();

        // 性別の表示名
        $genders = [
            1 => '男性',
            2 => '女性',
            3 => 'その他',
        ];

        // ダウンロードするファイル名
        $filename = 'contacts_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(
            function () use ($contacts, $genders) {
                $handle = fopen('php://output', 'w');

                // UTF-8 BOMを追加
                fwrite($handle, "\xEF\xBB\xBF");

                // ヘッダー行
                fputcsv($handle, [
                    'ID',
                    '氏名',
                    '性別',
                    'メール',
                    '電話',
                    '住所',
                    '建物',
                    'カテゴリ',
                    '内容',
                    '作成日時',
                ], ',', '"', '');

                // お問い合わせデータを1件ずつ出力
                foreach ($contacts as $contact) {
                    $row = [
                        $contact->id,
                        $contact->first_name . ' ' . $contact->last_name,
                        $genders[$contact->gender] ?? '',
                        $contact->email,
                        $contact->tel,
                        $contact->address,
                        $contact->building ?? '',
                        $contact->category->content ?? '',
                        $contact->detail,
                        $contact->created_at->format('Y-m-d H:i:s'),
                    ];

                    // CSVインジェクション対策
                    $row = array_map(function ($value) {
                        if (
                            is_string($value) &&
                            preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u', $value)
                        ) {
                            return "'" . $value;
                        }

                        return $value;
                    }, $row);

                    fputcsv($handle, $row, ',', '"', '');
                }

                fclose($handle);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store',
            ]
        );
    }
}
