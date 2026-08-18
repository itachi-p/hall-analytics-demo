<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReplayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'requested_balls' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'member_id' => '会員',
            'store_id' => '店舗',
            'requested_balls' => '要求玉数',
        ];
    }
}
