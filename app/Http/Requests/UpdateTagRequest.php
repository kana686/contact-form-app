<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tagId = $this->route('tag')->id;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                // 自分自身のID(tagId)のレコードだけは、ユニークチェックの対象外にする
                'unique:tags,name,'.$tagId,
            ],
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'タグ名を入力してください',
            'name.max' => 'タグ名は50文字以内で入力してください',
            'name.unique' => 'そのタグ名は既に使用されています',
        ];
    }
}
