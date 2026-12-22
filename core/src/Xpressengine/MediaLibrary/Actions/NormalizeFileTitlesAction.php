<?php

namespace Xpressengine\MediaLibrary\Actions;

use Normalizer;
use RuntimeException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;

final class NormalizeFileTitlesAction
{
    public function execute(bool $dryRun = false): array
    {
        if (! class_exists(Normalizer::class)) {
            throw new RuntimeException('ext-intl or symfony/polyfill-intl-normalizer is required.');
        }

        $scanned = $updated = 0;
        MediaLibraryFile::query()->whereNotNull('title')->where('title', '<>', '')
            ->chunkById(100, function ($files) use ($dryRun, &$scanned, &$updated) {
                foreach ($files as $file) {
                    $scanned++;
                    $title = (string) $file->getRawOriginal('title');
                    if (Normalizer::isNormalized($title, Normalizer::FORM_C)) {
                        continue;
                    }
                    $normalized = Normalizer::normalize($title, Normalizer::FORM_C);
                    if ($normalized === false || $normalized === $title) {
                        continue;
                    }
                    $updated++;
                    if (! $dryRun) {
                        $file->forceFill(['title' => $normalized])->save();
                    }
                }
            });

        return ['scanned' => $scanned, 'updated' => $updated];
    }
}
