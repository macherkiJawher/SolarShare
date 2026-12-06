<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class PublishReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof Review
            && ($this->user()?->can('publish', $review) ?? false);
    }

    public function rules(): array
    {
        return [
            'moderation_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
