<?php

/**
 * Class NormalizeFileTitlesCommand
 *
 * @category    Console
 * @package     App\Console\Commands\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\MediaLibrary;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Xpressengine\MediaLibrary\Services\NormalizeFileTitlesService;

/**
 * Class NormalizeFileTitlesCommand
 *
 * @category    Console
 * @package     App\Console\Commands\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('media-library:normalize-file-titles {--dry-run : Report changes without saving them}')]
#[Description('Normalize existing media-library file titles to Unicode NFC.')]
final class NormalizeFileTitlesCommand extends Command
{
    public function __construct(
        private readonly NormalizeFileTitlesService $normalizeFileTitlesService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $normalizationResult = $this->normalizeFileTitlesService->normalize($dryRun);

        $this->components->twoColumnDetail('Dry run', $dryRun ? 'yes' : 'no');
        $this->components->twoColumnDetail('Scanned', (string) $normalizationResult['scanned']);
        $this->components->twoColumnDetail('Updated', (string) $normalizationResult['updated']);

        if ($dryRun) {
            $this->components->info('No database rows were updated.');
        } else {
            $this->components->info('Media library file title normalization completed.');
        }

        return self::SUCCESS;
    }
}
