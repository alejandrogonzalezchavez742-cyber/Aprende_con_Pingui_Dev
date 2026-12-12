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
            // Un emoji (máx. 8 caracteres) o un logo de Devicon existente: "devicon:javascript"
            'icon' => ['nullable', 'string', 'max:60', function (string $attribute, mixed $value, \Closure $fail) {
                if (str_starts_with((string) $value, 'devicon:')) {
                    if (Topic::validDevicon($value) === null) {
                        $fail('Ese logo de Devicon no existe.');
                    }
                } elseif (mb_strlen((string) $value) > 8 || preg_match('/[<>"\'&]/', (string) $value)) {
                    $fail('El icono debe ser un emoji o un logo elegido de la lista.');
                }
            }],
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
