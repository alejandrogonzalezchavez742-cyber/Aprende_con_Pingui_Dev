<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ImageUploadController extends Controller
{
    public function __invoke(UploadImageRequest $request): JsonResponse
    {
        // Nombre aleatorio + extensión deducida del contenido real (no del nombre que envía el cliente).
        $path = $request->file('image')->store('posts/'.now()->format('Y/m'), 'public');

        // Ruta relativa: funciona con cualquier host y cumple la CSP img-src 'self'.
        $url = parse_url(Storage::disk('public')->url($path), PHP_URL_PATH);

        return response()->json(['url' => $url], 201);
    }
}
