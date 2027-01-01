<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\StoreContactRequest as BaseStoreContactRequest;

class StoreContactRequest extends BaseStoreContactRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'gender' => ['required', 'integer', 'in:1,2,3'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'tel' => ['required', 'string', 'regex:/^[0-9]{10,11}$/'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'gender.integer' => '性別の値が不正です',
            'email.string' => 'メールアドレスは文字列で入力してください',
            'tel.string' => '電話番号は文字列で入力してください',
            'category_id.integer' => 'カテゴリーの値が不正です',
        ]);
    }
}
