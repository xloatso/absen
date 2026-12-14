<?php

namespace Tests\Feature;

use App\Services\EvidenceStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EvidenceStorageTest extends TestCase
{
    public function test_blob_upload_and_download_use_private_authenticated_requests(): void
    {
        config(['services.blob.token' => 'test-token']);
        $url = 'https://teststore.private.blob.vercel-storage.com/bukti-izin/test.pdf';
        Http::fake([
            'https://vercel.com/api/blob/*' => Http::response(['url' => $url]),
            $url => Http::response('pdf-content'),
        ]);
        $storage = new EvidenceStorage;
        $this->assertSame($url, $storage->store(UploadedFile::fake()->create('surat.pdf', 1, 'application/pdf')));
        $download = $storage->download($url);
        $this->assertSame('pdf-content', $download->getContent());
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->hasHeader('x-vercel-blob-access', 'private'));
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_attendance_photo_uses_private_blob_folder_and_is_served_inline(): void
    {
        config(['services.blob.token' => 'test-token']);
        $url = 'https://teststore.private.blob.vercel-storage.com/foto-kehadiran/test.jpg';
        Http::fake([
            'https://vercel.com/api/blob/*' => Http::response(['url' => $url]),
            $url => Http::response('jpeg-bytes'),
        ]);
        $storage = new EvidenceStorage;

        $this->assertSame($url, $storage->storeContents('jpeg-bytes', 'jpg', 'image/jpeg', EvidenceStorage::FOLDER_PHOTO));
        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && str_contains($request->url(), 'pathname=foto-kehadiran%2F')
            && $request->hasHeader('x-vercel-blob-access', 'private')
            && $request->hasHeader('x-content-type', 'image/jpeg')
            && $request->hasHeader('Authorization', 'Bearer test-token'));

        $response = $storage->image($url);
        $this->assertSame('jpeg-bytes', $response->getContent());
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_photo_store_rejects_unknown_folders_and_urls(): void
    {
        config(['services.blob.token' => 'test-token']);
        Http::fake();
        $storage = new EvidenceStorage;

        foreach ([
            fn () => $storage->storeContents('x', 'jpg', 'image/jpeg', 'lainnya'),
            fn () => $storage->image('https://teststore.private.blob.vercel-storage.com/bukti-izin/surat.pdf'),
            fn () => $storage->image('https://teststore.private.blob.vercel-storage.com/lainnya/foto.jpg'),
            fn () => $storage->image('https://attacker.example/foto-kehadiran/foto.jpg'),
            fn () => $storage->image('bukti-izin/surat.pdf'),
            fn () => $storage->image('foto-kehadiran/../../.env'),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Request must be rejected.');
            } catch (HttpException $e) {
                $this->assertContains($e->getStatusCode(), [404, 500, 502]);
            }
        }
        Http::assertNothingSent();
    }

    public function test_download_rejects_arbitrary_urls_before_sending_credentials(): void
    {
        Http::fake();
        try {
            (new EvidenceStorage)->download('https://attacker.example/file.pdf');
            $this->fail('Untrusted URL must be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(502, $e->getStatusCode());
        }
        Http::assertNothingSent();
    }
}
