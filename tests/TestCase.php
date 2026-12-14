<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.fonnte.token' => null, 'services.fonnte.group_id' => null, 'services.fonnte.enabled' => false]);
        Http::preventStrayRequests();
        // Uploaded evidence and attendance photos must never touch the real storage directory.
        Storage::fake('local');
    }

    protected function photo(int $width = 640, int $height = 480): UploadedFile
    {
        return UploadedFile::fake()->image('foto.jpg', $width, $height);
    }
}
