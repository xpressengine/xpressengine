<?php

namespace Xpressengine\Tests\Tag;

use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xpressengine\Tag\TagRepository;

class TagSearchTest extends TestCase
{
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testAutocompleteTreatsPercentUnderscoreAndEscapeAsLiteral(): void
    {
        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection->statement('CREATE TABLE tags (word TEXT, decomposed TEXT, count INTEGER, instance_id TEXT)');
        $connection->table('tags')->insert([
            ['word' => 'literal', 'decomposed' => 'a%_!tail', 'count' => 1, 'instance_id' => 'board'],
            ['word' => 'wildcard', 'decomposed' => 'anything', 'count' => 100, 'instance_id' => 'board'],
            ['word' => 'other board', 'decomposed' => 'a%_!tail', 'count' => 200, 'instance_id' => 'other'],
        ]);
        $repo = new class($connection) extends TagRepository {
            public function __construct(private readonly SQLiteConnection $connection)
            {
            }

            public function query()
            {
                return $this->connection->table('tags');
            }
        };

        self::assertSame(['literal'], $repo->fetchSimilar('a%_!', 15, 'board')->pluck('word')->all());
    }
}
