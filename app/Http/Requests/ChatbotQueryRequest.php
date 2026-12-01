<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatbotQueryRequest extends FormRequest
{
    /**
     * Public & authenticated users can submit chatbot queries (rate-limited at route middleware).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message'        => 'nullable|string|max:1000',
            'conversationId' => 'nullable|string|max:100|regex:/^[a-zA-Z0-9_\-]*$/',
        ];
    }

    /**
     * Custom messages for validation failures.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.max'          => 'Please shorten your message to 1,000 characters or fewer.',
            'conversationId.regex' => 'Invalid conversation identifier format.',
        ];
    }
}

