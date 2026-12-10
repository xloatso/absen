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
