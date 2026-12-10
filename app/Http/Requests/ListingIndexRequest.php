<?php

namespace App\Http\Requests;

use App\Enums\Condition;
use App\Enums\Technology;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingIndexRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'technology' => ['nullable', Rule::enum(Technology::class)],
            'condition' => ['nullable', Rule::enum(Condition::class)],
            'source' => ['nullable', 'string', Rule::exists('sources', 'slug')->where('is_enabled', true)],
            'min_tb' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'max_tb' => ['nullable', 'numeric', 'min:0', 'max:1000', Rule::when(is_numeric($this->input('min_tb')), 'gte:min_tb')],
        ];
    }
}
