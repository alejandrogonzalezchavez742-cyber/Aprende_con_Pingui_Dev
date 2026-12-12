<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class UploadImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Solo imágenes rasterizadas (sin SVG: puede llevar scripts), comprobadas por contenido.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp', 'gif'])->max(4 * 1024), 'image', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }
}
