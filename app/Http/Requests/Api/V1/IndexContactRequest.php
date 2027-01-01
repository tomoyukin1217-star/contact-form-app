<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\IndexContactRequest as BaseIndexContactRequest;

class IndexContactRequest extends BaseIndexContactRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'gender' => ['nullable', 'integer', 'in:1,2,3'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'page.integer' => 'ページ番号は整数で入力してください',
            'page.min' => 'ページ番号は1以上で入力してください',
            'per_page.integer' => '表示件数は整数で入力してください',
            'per_page.min' => '表示件数は1以上で入力してください',
            'per_page.max' => '表示件数は100以下で入力してください',
        ]);
    }
}
