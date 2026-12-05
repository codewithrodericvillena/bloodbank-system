<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DonorDetailsUpdateRequest extends FormRequest
{
    /**
     * Unchecked checkboxes are not sent at all, so turn "missing" into false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'recent_travel' => $this->boolean('recent_travel'),
            'on_medication' => $this->boolean('on_medication'),
            'recent_tattoo_or_piercing' => $this->boolean('recent_tattoo_or_piercing'),
            'is_pregnant' => $this->boolean('is_pregnant'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(User::GENDERS)],
            'blood_type' => ['required', Rule::in(User::BLOOD_TYPES)],
            'weight_kg' => ['nullable', 'numeric', 'between:30,300'],
            'address' => ['nullable', 'string', 'max:255'],
            'recent_travel' => ['boolean'],
            'travel_details' => ['nullable', 'required_if_accepted:recent_travel', 'string', 'max:255'],
            'on_medication' => ['boolean'],
            'medication_details' => ['nullable', 'required_if_accepted:on_medication', 'string', 'max:255'],
            'recent_tattoo_or_piercing' => ['boolean'],
            'is_pregnant' => ['boolean'],
            'chronic_conditions' => ['nullable', 'string', 'max:255'],
        ];
    }
}
