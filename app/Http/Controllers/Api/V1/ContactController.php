<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class ContactController extends Controller
{
    // お問い合わせ一覧取得
    public function index(
        IndexContactRequest $request
    ): AnonymousResourceCollection {
        $validated = $request->validated();

        $perPage = $validated['per_page'] ?? 20;

        $contacts = Contact::with(['category', 'tags'])
            ->search($validated)
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return ContactResource::collection($contacts);
    }

    // お問い合わせ詳細取得
    public function show(Contact $contact): ContactResource
    {
        $contact->load(['category', 'tags']);

        return new ContactResource($contact);
    }

    // お問い合わせ新規登録
    public function store(
        StoreContactRequest $request
    ): JsonResponse {
        $validated = $request->validated();

        $contact = DB::transaction(function () use ($validated) {
            $contact = Contact::create(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->attach(
                $validated['tag_ids'] ?? []
            );

            return $contact;
        });

        $contact->load(['category', 'tags']);

        return (new ContactResource($contact))
            ->response()
            ->setStatusCode(201);
    }

    // お問い合わせ更新
    public function update(
        UpdateContactRequest $request,
        Contact $contact
    ): ContactResource {
        $validated = $request->validated();

        DB::transaction(function () use ($contact, $validated) {
            $contact->update(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->sync(
                $validated['tag_ids'] ?? []
            );
        });

        $contact->load(['category', 'tags']);

        return new ContactResource($contact);
    }

    // お問い合わせ削除
    public function destroy(Contact $contact): Response
    {
        $contact->delete();

        return response()->noContent();
    }
}
