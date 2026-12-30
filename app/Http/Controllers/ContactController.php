<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tag;
use App\Http\Requests\StoreContactRequest;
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
}