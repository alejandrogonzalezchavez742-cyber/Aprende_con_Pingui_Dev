<?php

/*
| Solo las reglas que usa Pingui Dev; el resto cae al inglés (fallback_locale).
*/
return [
    'after' => 'La :attribute debe ser posterior a :date.',
    'alpha_dash' => 'El campo :attribute solo puede tener letras, números, guiones y guiones bajos.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'dimensions' => 'La imagen es demasiado grande (máximo 6000 × 6000 px).',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'exists' => 'El :attribute seleccionado no es válido.',
    'file' => 'El campo :attribute debe ser un archivo.',
    'image' => 'El archivo debe ser una imagen.',
    'in' => 'El :attribute seleccionado no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'file' => 'El archivo no puede pesar más de :max KB.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'mimes' => 'El archivo debe ser de tipo: :values.',
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'required_if' => 'El campo :attribute es obligatorio cuando :other es :value.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ese :attribute ya está en uso.',

    'attributes' => [
        'email' => 'correo',
        'password' => 'contraseña',
        'image' => 'imagen',
        'slug' => 'dirección (slug)',
        'position' => 'orden',
        'status' => 'estado',
        'q' => 'búsqueda',
    ],
];
