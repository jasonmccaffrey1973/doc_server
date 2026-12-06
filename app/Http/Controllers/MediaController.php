<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function show(Media $media): StreamedResponse
    {
        Gate::authorize('view', $media);
        $location = $media->storageLocation;
        abort_if($location === null, 404);

        $disk = match ($location->type) {
            'local' => Storage::disk('local'),
            's3' => Storage::disk('s3'),
            'gcs' => Storage::disk('gcs'),
            default => abort(404),
        };
        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
