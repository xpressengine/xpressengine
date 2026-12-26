<?php

/**
 * Class DocumentHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Document;

use App\Facades\XeSite;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PDO;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Document\DocumentHandler;
use Xpressengine\Document\Exceptions\DocumentNotFoundException;
use Xpressengine\Document\Models\Document;
use Xpressengine\Document\Models\Revision;

/**
 * Class DocumentHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class DocumentHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected $conn;

    protected $configHandler;

    protected $instanceManager;

    protected $request;

    /**
     * set up
     */
    public function setUp(): void
    {
        m::mock('alias:'.XeSite::class)
            ->shouldReceive('getCurrentSiteKey')
            ->andReturn('site-a');

        /** @var VirtualConnectionInterface&m\MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $conn->shouldReceive('beginTransaction');
        $conn->shouldReceive('commit');

        $configHandler = m::mock('Xpressengine\Document\ConfigHandler');
        $instanceManager = m::mock('Xpressengine\Document\InstanceManager');
        $request = m::mock('\Illuminate\Http\Request');

        $this->conn = $conn;
        $this->configHandler = $configHandler;
        $this->instanceManager = $instanceManager;
        $this->request = $request;
    }

    /**
     * test get property
     */
    public function test_get_property(): void
    {
        $handler = $this->getHandler();

        $this->assertSame($this->configHandler, $handler->getConfigHandler());
        $this->assertSame($this->instanceManager, $handler->getInstanceManager());
    }

    /**
     * test add document
     */
    public function test_add_document(): void
    {
        $docId = 'document-id';
        $instanceId = 'instance-id';
        $group = 'document-group';
        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('revision')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn($group);

        $this->configHandler->shouldReceive('getOrDefault')
            ->with($instanceId, 'site-a')
            ->andReturn($config);

        $this->request->shouldReceive('ip')
            ->once()
            ->andReturn('127.0.0.1');

        $attributes = [
            'id' => $docId,
            'instance_id' => $instanceId,
        ];

        $filled = $attributes + ['ipaddress' => '127.0.0.1'];
        $docModel = $this->getDocModel();
        $docModel->shouldReceive('hasMacro')->andReturn(false);
        $docModel->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn($docId);
        $docModel->shouldReceive('getAttribute')
            ->with('instance_id')
            ->andReturn($instanceId);
        $docModel->shouldReceive('fixedAttributes')
            ->once()
            ->with($attributes)
            ->andReturn($attributes);
        $docModel->shouldReceive('checkRequired')
            ->once()
            ->with($filled);
        $docModel->shouldReceive('fill')
            ->once()
            ->with($filled);

        $docModel->shouldReceive('setProxyOptions')
            ->once()
            ->with([
                'table' => Document::TABLE_NAME,
                'id' => $instanceId,
            ]);

        $docModel->shouldReceive('save')
            ->once()
            ->globally()
            ->ordered();
        $docModel->shouldReceive('getDynamicAttributes')
            ->andReturn(['custom' => 'value']);
        $docModel->shouldReceive('getAttributes')->andReturn($filled);

        $revisionModel = $this->getRevisionModel();
        $revisionModel->shouldReceive('where')
            ->once()
            ->with('id', $docId)
            ->andReturnSelf();
        $revisionModel->shouldReceive('max')
            ->once()
            ->with('revision_no')
            ->andReturn(1);
        $revisionModel->shouldReceive('fill')
            ->once()
            ->with(['custom' => 'value'] + $filled);

        $revisionModel->shouldReceive('setProxyOptions')
            ->once()
            ->with([
                'id' => $instanceId,
                'group' => $group,
                'revision' => true,
            ]);

        $revisionModel->shouldReceive('setAttribute')
            ->once()
            ->with('revision_no', 2);
        $revisionModel->shouldReceive('save')
            ->once()
            ->globally()
            ->ordered();

        $handler = $this->getHandler();
        $handler->shouldReceive('newModel')
            ->once()
            ->andReturn($docModel);
        $handler->shouldReceive('newRevisionModel')
            ->twice()
            ->andReturn($revisionModel);

        $this->assertSame($docModel, $handler->add($attributes));
    }

    /**
     * test add document
     */
    public function test_put_document(): void
    {
        $docId = 'document-id';
        $instanceId = 'instance-id';
        $group = 'document-group';
        $content = '<p>content</p>';
        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('revision')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn($group);

        $this->configHandler->shouldReceive('getOrDefault')
            ->with($instanceId, 'site-a')
            ->andReturn($config);

        $this->request->shouldNotReceive('ip');

        $attributes = [
            'id' => $docId,
            'instance_id' => $instanceId,
            'content' => $content,
            'pure_content' => 'content',
            'ipaddress' => '127.0.0.1',
        ];

        $docModel = $this->getDocModel();
        $docModel->shouldReceive('hasMacro')->andReturn(false);
        $docModel->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn($docId);
        $docModel->shouldReceive('getAttribute')
            ->with('instance_id')
            ->andReturn($instanceId);
        $docModel->shouldReceive('getAttribute')
            ->with('content')
            ->andReturn($content);
        $docModel->shouldReceive('getAttribute')
            ->with('ipaddress')
            ->andReturn('127.0.0.1');
        $docModel->shouldReceive('getPureContent')
            ->once()
            ->with($content)
            ->andReturn('content');
        $docModel->shouldReceive('setAttribute')
            ->once()
            ->with('pure_content', 'content');
        $docModel->shouldReceive('getAttributes')->andReturn($attributes);
        $docModel->shouldReceive('getDynamicAttributes')
            ->andReturn(['custom' => 'updated']);
        $docModel->shouldReceive('checkRequired')
            ->once()
            ->with($attributes);

        $docModel->shouldReceive('setProxyOptions')
            ->once()
            ->with([
                'table' => Document::TABLE_NAME,
                'id' => $instanceId,
            ]);

        $docModel->shouldReceive('save')
            ->once()
            ->globally()
            ->ordered();

        $revisionModel = $this->getRevisionModel();
        $revisionModel->shouldReceive('where')
            ->once()
            ->with('id', $docId)
            ->andReturnSelf();
        $revisionModel->shouldReceive('max')
            ->once()
            ->with('revision_no')
            ->andReturn(1);
        $revisionModel->shouldReceive('fill')
            ->once()
            ->with(['custom' => 'updated'] + $attributes);

        $revisionModel->shouldReceive('setProxyOptions')
            ->once()
            ->with([
                'id' => $instanceId,
                'group' => $group,
                'revision' => true,
            ]);

        $revisionModel->shouldReceive('setAttribute')
            ->once()
            ->with('revision_no', 2);
        $revisionModel->shouldReceive('save')
            ->once()
            ->globally()
            ->ordered();

        $handler = $this->getHandler();
        $handler->shouldReceive('newRevisionModel')
            ->twice()
            ->andReturn($revisionModel);

        $this->assertSame($docModel, $handler->put($docModel));
    }

    public function test_refill_preserves_move_and_dynamic_edits(): void
    {
        $this->conn->shouldReceive('getSchema')
            ->with('documents')
            ->andReturn([
                'instance_id',
                'title',
                'id',
            ]);

        $doc = $this->getDocModel();
        $doc->makePartial();

        $doc->fill([
            'instance_id' => 'old',
            'id' => 'not-assignable',
            'title' => 'title',
            'more_text' => 'original',
        ]);

        $doc->instance_id = 'new';
        $doc->more_text = 'edited';

        $this->assertSame('new', $doc->getAttributes()['instance_id']);
        $this->assertArrayNotHasKey('id', $doc->getDynamicAttributes());
        $this->assertArrayNotHasKey('id', $doc->getAttributes());
        $this->assertSame('edited', $doc->getDynamicAttributes()['more_text']);
    }

    public function test_document_defaults_preserve_explicit_zero_flags(): void
    {
        $doc = $this->getDocModel()->makePartial();
        $doc->shouldReceive('getPureContent')->andReturn('text');
        $flags = array_fill_keys(['approved', 'published', 'status', 'display'], 0);
        $attributes = $doc->fixedAttributes(['content' => 'text'] + $flags);
        self::assertSame($flags, array_intersect_key($attributes, $flags));
    }

    public function test_document_edit_preserves_independent_publication_flags(): void
    {
        $doc = $this->getDocModel()->makePartial();
        $doc->shouldReceive('getPureContent')->andReturn('revised');
        $flags = ['approved' => 1, 'published' => 0, 'display' => 1];
        $attributes = $doc->fixedAttributes(['content' => 'revised'] + $flags);

        foreach ($flags as $key => $value) {
            self::assertSame($value, $attributes[$key], $key);
        }
    }

    public function test_division_copies_dates_and_hidden_columns(): void
    {
        $stored = [
            'id' => 'doc',
            'instance_id' => 'target',
            'created_at' => '2025-09-08 02:03:04',
            'updated_at' => '2025-09-08 02:03:05',
            'published_at' => '2025-09-08 02:03:06',
            'certify_key' => 'key',
            'email' => 'guest@example.com',
            'ipaddress' => '127.0.0.1',
        ];

        $doc = $this->getDocModel();
        $doc->makePartial();
        $doc->shouldReceive('getAttribute')
            ->with('instance_id')
            ->andReturn('target');
        $doc->shouldReceive('getAttributes')
            ->andReturn($stored + ['extra_text' => 'dynamic']);
        $doc->shouldNotReceive('toArray');

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('division')
            ->andReturn(true);

        $this->configHandler->shouldReceive('getOrDefault')
            ->with('target', 'site-a')
            ->andReturn($config);

        $this->instanceManager->shouldReceive('getDivisionTableName')
            ->with($config)
            ->andReturn('documents_target');

        $this->conn->shouldReceive('getSchema')
            ->with('documents_target')
            ->andReturn(array_keys($stored));

        $query = m::mock('Xpressengine\Database\DynamicQuery');

        $this->conn->shouldReceive('table')
            ->with('documents_target')
            ->andReturn($query);

        $query->shouldReceive('insert')
            ->once()
            ->with($stored);

        $this->assertTrue($this->getHandler()->addDivision($doc));
    }

    /**
     * instance id 를 변경해서 수정하는 경우
     */
    public function test_put_with_different_instance_id(): void
    {
        $originInstanceId = 'origin-instance-id';
        $originDivisionTableName = 'origin-division-table-name';

        $docId = 'document-id';
        $instanceId = 'instance-id';
        $revision = true;
        $division = true;
        $group = 'document-group';
        $content = 'content';

        $attributes = [
            'id' => $docId,
            'instance_id' => $instanceId,
        ];

        $configEntity = $this->getConfigEntity();
        $configEntity->shouldReceive('get')
            ->with('revision')
            ->andReturn($revision);
        $configEntity->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);
        $configEntity->shouldReceive('get')
            ->with('group')
            ->andReturn($group);

        $this->configHandler->shouldReceive('get')
            ->with($instanceId)
            ->andReturn($configEntity);
        $this->configHandler->shouldReceive('getOrDefault')
            ->with($instanceId, 'site-a')
            ->andReturn($configEntity);

        $originConfigEntity = $this->getConfigEntity();
        $originConfigEntity->shouldReceive('get')
            ->with('revision')
            ->andReturn($revision);
        $originConfigEntity->shouldReceive('get')
            ->with('division')
            ->andReturn($division);
        $originConfigEntity->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($originInstanceId);
        $originConfigEntity->shouldReceive('get')
            ->with('group')
            ->andReturn($group);

        $this->configHandler->shouldReceive('get')
            ->with($originInstanceId)
            ->andReturn($originConfigEntity);
        $this->configHandler->shouldReceive('getOrDefault')
            ->with(
                $originInstanceId,
                'site-a',
            )
            ->andReturn(
                $originConfigEntity,
            );
        $this->configHandler->shouldReceive('getOrDefault')
            ->with(null, 'site-a')
            ->andReturn($originConfigEntity);

        $this->request->shouldReceive('ip')->andReturn('127.0.0.1');

        $this->instanceManager->shouldReceive('getDivisionTableName')
            ->with($originConfigEntity)
            ->andReturn($originDivisionTableName);

        $handler = $this->getHandler();

        $docModel = $this->getDocModel();
        $docModel->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn($docId);
        $docModel->shouldReceive('getAttribute')
            ->with('instance_id')
            ->andReturn($instanceId);
        $docModel->shouldReceive('getAttribute')
            ->with('content')
            ->andReturn($content);
        $docModel->shouldReceive('setAttribute')
            ->with('pure_content', $content);
        $docModel->shouldReceive('getAttribute')
            ->with('ipaddress')
            ->andReturn('127.0.0.1');
        $docModel->shouldReceive('getPureContent')->andReturn($content);
        $docModel->shouldReceive('checkRequired');
        $docModel->shouldReceive('setProxyOptions');
        $docModel->shouldReceive('save');
        $docModel->shouldReceive('getDynamicAttributes')->andReturn([]);
        $docModel->shouldReceive('hasMacro')->andReturn(false);
        $docModel->shouldReceive('getAttributes')->andReturn($attributes);

        $orgModel = $this->getDocModel();
        $orgModel->shouldReceive('hasMacro')->andReturn(false);
        $orgModel->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn($docId);
        $orgModel->shouldReceive('getAttribute')
            ->with('instance_id')
            ->andReturn($originInstanceId);

        $newModel = $this->getDocModel();
        $newModel->shouldReceive('setConfig');
        $newModel->shouldReceive('find')
            ->with($docId)
            ->andReturn($orgModel);
        $newModel->shouldReceive('setTable');
        $newModel->shouldReceive('delete');

        $revisionModel = $this->getRevisionModel();
        $revisionModel->shouldReceive('where')->andReturnSelf();
        $revisionModel->shouldReceive('max')->andReturn(1);
        $revisionModel->shouldReceive('fill');
        $revisionModel->shouldReceive('setProxyOptions');
        $revisionModel->shouldReceive('setAttribute');
        $revisionModel->shouldReceive('save');

        $handler->shouldReceive('newModel')->andReturn($newModel);
        $handler->shouldReceive('newRevisionModel')
            ->andReturn($revisionModel);

        $result = $handler->put($docModel);

        $this->assertInstanceOf('Xpressengine\Document\Models\Document', $result);
    }

    /**
     * test remove
     */
    public function test_remove_document(): void
    {
        $handler = $this->getHandler();

        $instanceId = 'instance-id';

        $configEntity = $this->getConfigEntity();
        $configEntity->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);

        $this->configHandler->shouldReceive('get')
            ->with($instanceId)
            ->andReturn($configEntity);
        $this->configHandler->shouldReceive('getOrDefault')
            ->with($instanceId, 'site-a')
            ->andReturn($configEntity);

        $docModel = $this->getDocModel();
        $docModel->shouldReceive('hasMacro')->andReturn(false);
        $docModel->shouldReceive('getAttribute')
            ->with('instance_id')
            ->andReturn($instanceId);
        $docModel->shouldReceive('setProxyOptions');
        $docModel->shouldReceive('delete')->andReturn(1);

        $this->assertSame(1, $handler->remove($docModel));
    }

    /**
     * test get
     */
    public function test_lookup_keeps_the_instance_scope_on_a_real_builder(): void
    {
        $db = new \Illuminate\Database\SQLiteConnection(new PDO('sqlite::memory:'));
        $db->statement('create table documents (id text, instance_id text)');
        $db->table('documents')->insert(['id' => 'item', 'instance_id' => 'a']);
        $model = new class extends \Illuminate\Database\Eloquent\Model
        {
            protected $table = 'documents';

            protected $keyType = 'string';

            public $database;

            public function getConnection()
            {
                return $this->database;
            }
        };
        $model->database = $db;
        $handler = $this->getHandler();
        $handler->shouldReceive('newModel')->andReturn($model);
        self::assertSame('item', $handler->get('item', 'a')->id);
        $this->expectException(DocumentNotFoundException::class);
        $handler->get('item', 'b');
    }

    public function test_get_document(): void
    {
        $docId = 'document-id';
        $instanceId = 'instance-id';

        $handler = $this->getHandler();

        $docModel = $this->getDocModel();
        $docModel->shouldReceive('where')
            ->once()
            ->with('instance_id', '=', $instanceId)
            ->andReturnSelf();
        $docModel->shouldReceive('where')
            ->once()
            ->with('id', '=', $docId)
            ->andReturnSelf();
        $docModel->shouldReceive('first')
            ->once()
            ->andReturn($docModel);

        $handler->shouldReceive('newModel')
            ->once()
            ->andReturn($docModel);

        $doc = $handler->get($docId, $instanceId);

        $this->assertSame($docModel, $doc);
    }

    /**
     * test get
     */
    public function test_get_rejects_missing_document(): void
    {
        $this->expectException(DocumentNotFoundException::class);

        $docId = 'document-id';
        $instanceId = 'instance-id';

        $handler = $this->getHandler();

        $docModel = $this->getDocModel();
        $docModel->shouldReceive('where')->andReturn($docModel);
        $docModel->shouldReceive('first')->andReturn(null);
        $handler->shouldReceive('newModel')->andReturn($docModel);

        $handler->get($docId, $instanceId);
    }

    /**
     * @return Document&m\MockInterface
     */
    private function getDocModel()
    {
        $doc = m::mock('Xpressengine\Document\Models\Document');
        $doc->shouldReceive('getConnection')->andReturn($this->conn);

        return $doc;
    }

    /**
     * @return Revision&m\MockInterface
     */
    private function getRevisionModel()
    {
        $revision = m::mock('Xpressengine\Document\Models\Revision');
        $revision->shouldReceive('getConnection')->andReturn($this->conn);

        return $revision;
    }

    /**
     * get config entity
     *
     * @return ConfigEntity&m\MockInterface
     */
    private function getConfigEntity()
    {
        return m::mock('Xpressengine\Config\ConfigEntity');
    }

    /**
     * get document handler instance
     *
     * @return DocumentHandler&m\MockInterface
     */
    private function getHandler()
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $instanceManager = $this->instanceManager;
        $request = $this->request;

        /** @var DocumentHandler&m\MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\Document\DocumentHandler',
            [
                $conn,
                $configHandler,
                $instanceManager,
                $request,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        return $handler;
    }
}
