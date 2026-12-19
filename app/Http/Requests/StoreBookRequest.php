<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Clean ISBN input (remove dashes/spaces, empty => null) before validating. */
    protected function prepareForValidation(): void
    {
        $isbn = strtoupper(preg_replace('/[\s-]+/', '', (string) $this->input('isbn')));

        $this->merge(['isbn' => $isbn === '' ? null : $isbn]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $book = $this->route('book');

        return [
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'isbn' => [
                'nullable', 'regex:/^(\d{9}[\dX]|\d{13})$/',
                Rule::unique('books', 'isbn')->ignore($book?->id),
            ],
            'publisher' => 'nullable|string|max:255',
            'year' => ['nullable', 'integer', 'min:1000', 'max:' . date('Y')],
            'description' => 'nullable|string|max:5000',
            'category_id' => 'nullable|exists:categories,id',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'total_copies' => 'required|integer|min:1|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'isbn.regex' => 'The ISBN must be 10 or 13 digits (dashes are fine).',
            'isbn.unique' => 'Another book already uses this ISBN.',
            'year.max' => 'The publication year cannot be in the future.',
        ];
    }

    /** A book cannot have fewer total copies than are currently on loan. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $book = $this->route('book');

                if (! $book || $validator->errors()->has('total_copies')) {
                    return;
                }

                $onLoan = $book->borrowings()->active()->count();

                if ((int) $this->input('total_copies') < $onLoan) {
                    $validator->errors()->add(
                        'total_copies',
                        "{$onLoan} " . ($onLoan === 1 ? 'copy is' : 'copies are') . ' currently on loan, so total copies cannot be lower than that.'
                    );
                }
            },
        ];
    }
}
