<?php

declare(strict_types=1);

namespace TwigStan\Processing;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

final class GeneratedFilesTest extends TestCase
{
    public function testRemoveAllExceptOnlyRemovesStaleFiles(): void
    {
        $filesystem = new Filesystem();
        $generatedFiles = new GeneratedFiles($filesystem);
        $directory = Path::join(sys_get_temp_dir(), 'twigstan-generated-files-' . bin2hex(random_bytes(8)));
        $current = Path::join($directory, 'current.php');
        $stale = Path::join($directory, 'stale.php');

        try {
            $generatedFiles->write($current, '<?php');
            $generatedFiles->write($stale, '<?php');

            // On Windows, Finder inserts a backslash before the filename, while Path::join() uses a forward slash.
            $generatedFiles->removeAllExcept($directory, [$current]);

            self::assertFileDoesNotExist($stale);
            self::assertFileExists($current);
        } finally {
            $filesystem->remove($directory);
        }
    }
}
