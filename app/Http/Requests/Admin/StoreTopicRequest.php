<?php

namespace App\Http\Requests\Admin;

use App\Models\Topic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTopicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->filled('slug') ? str($this->input('slug'))->slug()->toString() : null,
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $current = $this->route('topic');

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', Rule::unique('topics', 'slug')->ignore($current?->id)],
            'description' => ['nullable', 'string', 'max:280'],
            'icon' => ['nullable', 'string', 'max:8'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            // Un subtema solo puede colgar de un tema raíz (un nivel de profundidad).
            'parent_id' => ['nullable', 'integer', Rule::exists('topics', 'id')->whereNull('parent_id')],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $current = $this->route('topic');
            $parentId = $this->input('parent_id');
            if (! $current instanceof Topic || $parentId === null) {
                return;
            }
            if ((int) $parentId === $current->id) {
                $validator->errors()->add('parent_id', 'Un tema no puede ser subtema de sí mismo.');
            } elseif ($current->children()->exists()) {
                $validator->errors()->add('parent_id', 'Este tema tiene subtemas; no puede convertirse en subtema.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'parent_id' => 'tema padre', 'description' => 'descripción', 'icon' => 'icono'];
    }
}
