<?php

namespace App\Services\Updates;

use RuntimeException;

/**
 * One published version of Uptimer.
 */
final readonly class Release
{
    public function __construct(
        public string $version,
        public string $notesUrl,
        public ?string $zipUrl = null,
        public ?string $sha256 = null,
    ) {}

    /**
     * @param  array<string, mixed>  $release  as GitHub describes it
     */
    public static function fromGitHub(array $release): self
    {
        $version = ltrim((string) ($release['tag_name'] ?? ''), 'v');

        if (preg_match('/^\d+\.\d+\.\d+[\w.-]*$/', $version) !== 1) {
            throw new RuntimeException('GitHub sent a release without a valid version number.');
        }

        $zip = collect($release['assets'] ?? [])->firstWhere('name', 'uptimer.zip');
        $digest = (string) ($zip['digest'] ?? '');

        return new self(
            version: $version,
            notesUrl: (string) ($release['html_url'] ?? ''),
            zipUrl: $zip['browser_download_url'] ?? null,
            sha256: str_starts_with($digest, 'sha256:') ? substr($digest, 7) : null,
        );
    }

    public function isNewerThan(string $version): bool
    {
        return version_compare($this->version, $version, '>');
    }
}
