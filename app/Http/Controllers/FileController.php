<?php

namespace App\Http\Controllers;

use App\Models\Helper;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Uploads live on the private disk and are handed out here, to the right people only.
 */
class FileController extends Controller
{
    public function photo(Helper $helper, string $slot = 'face'): BinaryFileResponse
    {
        abort_unless($helper->hasPhoto($slot) && ($helper->isListed() || $this->canSeePrivate($helper)), 404);

        return $this->send($helper->photos[$slot], 'public, max-age=86400');
    }

    /**
     * The letter shows the helper's home and identity: only she and the admin may open it.
     */
    public function letter(Helper $helper): BinaryFileResponse
    {
        abort_unless($this->canSeePrivate($helper), 404);

        return $this->send($helper->letter, 'private, no-store');
    }

    private function canSeePrivate(Helper $helper): bool
    {
        $viewer = auth()->user();

        return $viewer !== null && ($viewer->is_admin || $viewer->id === $helper->user_id);
    }

    private function send(string $path, string $cache): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), ['Cache-Control' => $cache, 'X-Content-Type-Options' => 'nosniff']);
    }
}
