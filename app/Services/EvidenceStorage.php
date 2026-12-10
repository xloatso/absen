<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvidenceStorage
{
    public function store(UploadedFile $file): string
    {
        if (! config('services.blob.token')) {
            return $file->store('bukti-izin', config('filesystems.evidence_disk'));
        }

        $path = 'bukti-izin/'.Str::uuid().'.'.$file->extension();
        $response = Http::withToken(config('services.blob.token'))->timeout(30)
            ->withHeaders([
                'x-api-version' => '13',
                'x-vercel-blob-access' => 'private',
                'x-add-random-suffix' => '0',
                'x-content-type' => $file->getMimeType(),
            ])
            ->withBody($file->getContent(), $file->getMimeType())
            ->put('https://vercel.com/api/blob/?'.http_build_query(['pathname' => $path]))
            ->throw();

        $url = $response->json('url');
        $this->validateUrl($url);

        return $url;
    }

    public function download(string $path)
    {
        if (! str_starts_with($path, 'https://')) {
            if (Storage::disk(config('filesystems.evidence_disk'))->exists($path)) {
                return Storage::disk(config('filesystems.evidence_disk'))->download($path);
            }

            // Legacy uploads remain accessible only through this authorized controller.
            return Storage::disk('public')->download($path);
        }

        $this->validateUrl($path);
        $response = Http::withToken(config('services.blob.token'))->withoutRedirecting()->timeout(30)->get($path);
        abort_if($response->status() === 404, 404);
        $response->throw();

        return response($response->body(), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.basename(parse_url($path, PHP_URL_PATH)).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(string $path): void
    {
        if (! str_starts_with($path, 'https://')) {
            Storage::disk(config('filesystems.evidence_disk'))->delete($path);
            Storage::disk('public')->delete($path);

            return;
        }
        $this->validateUrl($path);
        Http::withToken(config('services.blob.token'))->timeout(30)
            ->withHeaders(['x-api-version' => '13'])
            ->post('https://vercel.com/api/blob/delete', ['urls' => [$path]])->throw();
    }

    private function validateUrl(?string $url): void
    {
        abort_unless($url && preg_match('#^https://[a-z0-9]+\.private\.blob\.vercel-storage\.com/bukti-izin/[a-zA-Z0-9.-]+$#', $url), 502, 'Alamat penyimpanan bukti tidak valid.');
    }
}
