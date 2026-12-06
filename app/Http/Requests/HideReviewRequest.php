<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class HideReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof Review
            && ($this->user()?->can('hide', $review) ?? false);
    }

    public function rules(): array
    {
        return [
            'moderation_note' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'moderation_note.required' => 'Un motif est obligatoire pour masquer un avis.',
            'moderation_note.min' => 'Le motif doit contenir au moins 10 caractères.',
        ];
    }
}
