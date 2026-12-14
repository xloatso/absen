<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvidenceStorage
{
    public const FOLDER_EVIDENCE = 'bukti-izin';

    public const FOLDER_PHOTO = 'foto-kehadiran';

    public const FOLDER_TASK = 'tugas';

    public const FOLDER_MATERIAL = 'materi';

    private const FOLDERS = [self::FOLDER_EVIDENCE, self::FOLDER_PHOTO, self::FOLDER_TASK, self::FOLDER_MATERIAL];

    public function store(UploadedFile $file, string $folder = self::FOLDER_EVIDENCE): string
    {
        $this->assertFolder($folder);

        if (! config('services.blob.token')) {
            return $file->store($folder, config('filesystems.evidence_disk'));
        }

        return $this->putToBlob($folder.'/'.Str::uuid().'.'.$file->extension(), $file->getContent(), $file->getMimeType());
    }

    /**
     * Store already-processed binary content (for example a re-encoded JPEG).
     */
    public function storeContents(string $contents, string $extension, string $mime, string $folder): string
    {
        $this->assertFolder($folder);
        $name = $folder.'/'.Str::uuid().'.'.$extension;

        if (! config('services.blob.token')) {
            Storage::disk(config('filesystems.evidence_disk'))->put($name, $contents);

            return $name;
        }

        return $this->putToBlob($name, $contents, $mime);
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

    /**
     * Serve an attendance photo inline. Only valid for the photo folder.
     */
    public function image(string $path)
    {
        if (! str_starts_with($path, 'https://')) {
            abort_unless(str_starts_with($path, self::FOLDER_PHOTO.'/') && ! str_contains($path, '..'), 404);
            $disk = Storage::disk(config('filesystems.evidence_disk'));
            abort_unless($disk->exists($path), 404);
            $body = $disk->get($path);
        } else {
            $this->validateUrl($path, [self::FOLDER_PHOTO]);
            $response = Http::withToken(config('services.blob.token'))->withoutRedirecting()->timeout(30)->get($path);
            abort_if($response->status() === 404, 404);
            $response->throw();
            $body = $response->body();
        }

        return response($body, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="foto-kehadiran.jpg"',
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

    /**
     * Best-effort deletion for cleanup paths where a failure must not break the request.
     */
    public function deleteQuietly(?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            $this->delete($path);
        } catch (\Throwable) {
            logger()->warning('Stored file cleanup failed');
        }
    }

    private function putToBlob(string $pathname, string $contents, ?string $mime): string
    {
        $response = Http::withToken(config('services.blob.token'))->timeout(30)
            ->withHeaders([
                'x-api-version' => '13',
                'x-vercel-blob-access' => 'private',
                'x-add-random-suffix' => '0',
                'x-content-type' => $mime,
            ])
            ->withBody($contents, $mime)
            ->put('https://vercel.com/api/blob/?'.http_build_query(['pathname' => $pathname]))
            ->throw();

        $url = $response->json('url');
        $this->validateUrl($url);

        return $url;
    }

    private function assertFolder(string $folder): void
    {
        abort_unless(in_array($folder, self::FOLDERS, true), 500, 'Folder penyimpanan tidak valid.');
    }

    private function validateUrl(?string $url, ?array $folders = null): void
    {
        $group = implode('|', array_map('preg_quote', $folders ?? self::FOLDERS));
        abort_unless($url && preg_match('#^https://[a-z0-9]+\.private\.blob\.vercel-storage\.com/('.$group.')/[a-zA-Z0-9.-]+$#', $url), 502, 'Alamat penyimpanan bukti tidak valid.');
    }
}
