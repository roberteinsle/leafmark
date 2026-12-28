<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCover;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CoverImageService
{
    /** Accepted image types. The file extension always follows from the content, never from a file name. */
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const MAX_DOWNLOAD_BYTES = 25 * 1024 * 1024;

    private const MAX_REDIRECTS = 5;

    /**
     * Store an uploaded cover image.
     *
     * @return string|null The path on the public disk, or null if the content is not an accepted image
     */
    public function storeUpload(UploadedFile $file, string $identifier): ?string
    {
        $extension = self::EXTENSIONS[$file->getMimeType()] ?? null;

        if ($extension === null) {
            return null;
        }

        $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $identifier);
        $filename = $sanitized . '_' . time() . '_' . uniqid() . '.' . $extension;

        return $file->storeAs('covers', $filename, 'public') ?: null;
    }

    /**
     * Download and store a cover image from a URL
     *
     * @param string $url The URL of the cover image
     * @param string|null $bookIdentifier Optional identifier for the filename (ISBN, ID, etc.)
     * @return string|null The local path to the stored image, or null on failure
     */
    public function downloadAndStore(string $url, ?string $bookIdentifier = null): ?string
    {
        try {
            $response = $this->fetch($url);

            if (!$response) {
                Log::warning('Cover URL not allowed', ['url' => $url]);
                return null;
            }

            if (!$response->successful()) {
                Log::warning('Failed to download cover image', [
                    'url' => $url,
                    'status' => $response->status(),
                ]);
                return null;
            }

            // Get the image content
            $imageContent = $response->body();

            // Validate that it's actually an image
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($imageContent);

            $extension = self::EXTENSIONS[$mimeType] ?? null;

            if ($extension === null) {
                Log::warning('Downloaded file is not an accepted image', [
                    'url' => $url,
                    'mime_type' => $mimeType,
                ]);
                return null;
            }

            // Generate filename
            $filename = $this->generateFilename($bookIdentifier, $extension);

            // Ensure the covers directory exists
            Storage::disk('public')->makeDirectory('covers');

            // Store the image
            $path = 'covers/' . $filename;
            Storage::disk('public')->put($path, $imageContent);

            Log::info('Cover image stored successfully', [
                'url' => $url,
                'path' => $path,
            ]);

            return $path;

        } catch (\Exception $e) {
            Log::error('Error downloading and storing cover image', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Fetch a URL from the public internet. Every redirect target is checked like the first URL.
     *
     * @return Response|null null if a URL is not allowed or there are too many redirects
     */
    private function fetch(string $url): ?Response
    {
        $uri = new Uri($url);

        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            $ip = $this->publicIpFor($uri);

            if ($ip === null) {
                return null;
            }

            $port = $uri->getScheme() === 'https' ? 443 : 80;

            $response = Http::timeout(30)
                ->connectTimeout(3) // an unreachable server must not block the page
                ->withoutRedirecting()
                ->withOptions([
                    // Connect to exactly the address that was checked, without a second DNS lookup
                    'curl' => [CURLOPT_RESOLVE => ["{$uri->getHost()}:{$port}:{$ip}"]],
                    'progress' => function ($total, $downloaded) {
                        if (max($total, $downloaded) > self::MAX_DOWNLOAD_BYTES) {
                            throw new \RuntimeException('Cover image is too large');
                        }
                    },
                ])
                ->get((string) $uri);

            if (!$response->redirect()) {
                return $response;
            }

            $uri = UriResolver::resolve($uri, new Uri($response->header('Location')));
        }

        return null;
    }

    /**
     * Resolve the host of a URL. Returns null unless every address is a public one.
     */
    private function publicIpFor(Uri $uri): ?string
    {
        $host = $uri->getHost();

        if (!in_array($uri->getScheme(), ['http', 'https'], true)
            || $uri->getPort() !== null // only the default ports
            || $uri->getUserInfo() !== ''
            || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $host)) {
            return null;
        }

        $ips = $this->resolveHost($host);

        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                return null;
            }
        }

        return $ips[0] ?? null;
    }

    /**
     * @return string[] IPv4 addresses
     */
    protected function resolveHost(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }

    /**
     * Generate a unique filename for the cover image
     *
     * @param string|null $identifier Optional identifier (ISBN, book ID, etc.)
     * @param string $extension File extension
     * @return string The generated filename
     */
    protected function generateFilename(?string $identifier, string $extension): string
    {
        if ($identifier) {
            // Sanitize the identifier for use in filename
            $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $identifier);
            return $sanitized . '_' . time() . '.' . $extension;
        }

        // Generate a random filename if no identifier provided
        return uniqid('cover_', true) . '.' . $extension;
    }

    /**
     * Delete a cover image from storage
     *
     * @param string $path The path to the image file
     * @return bool True if deleted successfully, false otherwise
     */
    public function delete(string $path): bool
    {
        try {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                Log::info('Cover image deleted', ['path' => $path]);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Error deleting cover image', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Collect the stored cover files of the given books. Call this before deleting the books:
     * the database rows cascade, the files do not.
     *
     * @param iterable<int> $bookIds
     * @return string[]
     */
    public function pathsForBooks(iterable $bookIds): array
    {
        return BookCover::whereIn('book_id', $bookIds)->pluck('path')
            ->merge(Book::whereIn('id', $bookIds)->pluck('local_cover_path'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Delete cover files that no remaining book uses.
     *
     * @param string[] $paths
     */
    public function deleteUnused(array $paths): void
    {
        $used = BookCover::whereIn('path', $paths)->pluck('path')
            ->merge(Book::whereIn('local_cover_path', $paths)->pluck('local_cover_path'))
            ->all();

        foreach (array_diff($paths, $used) as $path) {
            $this->delete($path);
        }
    }

    /**
     * Get the public URL for a stored cover image
     *
     * @param string $path The storage path
     * @return string The public URL
     */
    public function getPublicUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}
