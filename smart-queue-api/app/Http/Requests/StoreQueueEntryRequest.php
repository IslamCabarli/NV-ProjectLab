<?php

    namespace App\Http\Requests;

    use Illuminate\Foundation\Http\FormRequest;

    class StoreQueueEntryRequest extends FormRequest
    {
        public function authorize(): bool
        {
            return true;
        }

        public function rules(): array
        {
            return [
                'name' => ['required', 'string', 'min:1', 'max:100'],
            ];
        }

        protected function prepareForValidation(): void
        {
            if (is_string($this->name)) {
                $this->merge(['name' => trim($this->name)]);
            }
        }
    }
