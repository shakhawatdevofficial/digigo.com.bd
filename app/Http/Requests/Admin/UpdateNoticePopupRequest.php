<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateNoticePopupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'popup_enabled' => ['nullable', 'boolean'],
            'popup_type' => ['required', 'string', 'in:text,image'],
            'popup_frequency' => ['required', 'string', 'in:session,daily,once'],
            'popup_title' => ['nullable', 'string', 'max:150'],
            'popup_content' => ['nullable', 'string', 'max:20000'],
            'popup_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:4096'],
            'popup_link' => ['nullable', 'string', 'max:500', 'regex:~^(https?://|/(?!/))~i'],
        ];
    }

    /**
     * A popup can only be switched on when it has something to show.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('popup_enabled')) {
                    return;
                }

                $text = html_entity_decode(strip_tags((string) $this->input('popup_content')));
                if ($this->input('popup_type') === 'text' && preg_replace('/[\s\x{00A0}\x{FEFF}]+/u', '', $text) === '') {
                    $validator->errors()->add('popup_content', 'Write the notice text before turning the popup on.');
                }

                if ($this->input('popup_type') === 'image' && ! $this->hasFile('popup_image') && ! Setting::url('popup_image')) {
                    $validator->errors()->add('popup_image', 'Upload an image before turning the popup on.');
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'popup_link.regex' => 'The link must start with https://, http:// or /.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'popup_type' => 'Popup Type',
            'popup_frequency' => 'Display Frequency',
            'popup_title' => 'Title',
            'popup_content' => 'Notice Text',
            'popup_image' => 'Popup Image',
            'popup_link' => 'Image Link',
        ];
    }
}
