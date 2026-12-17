<?php
/**
 * DocumentHandler
 *
 * PHP version 7
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Document;

use Illuminate\Http\Request;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\VirtualConnectionInterface as VirtualConnection;
use Xpressengine\Document\Exceptions\DocumentNotFoundException;
use Xpressengine\Document\Models\Document;
use Xpressengine\Document\Models\Revision;

/**
 * DocumentHandler
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DocumentHandler
{

    /**
     * @var document model class
     */
    protected $model = Document::class;

    /**
     * @var revision model class
     */
    protected $revisionModel = Revision::class;

    /**
     * @var VirtualConnection
     */
    protected $conn;

    /**
     * @var ConfigHandler
     */
    protected $configHandler;

    /**
     * @var InstanceManager
     */
    protected $instanceManager;

    /**
     * @var Request
     */
    protected $request;

    /**
     * @param VirtualConnection $conn            database connection
     * @param ConfigHandler     $configHandler   config handler
     * @param InstanceManager   $instanceManager instance manager
     * @param Request           $request         Request
     */
    public function __construct(
        VirtualConnection $conn,
        ConfigHandler $configHandler,
        InstanceManager $instanceManager,
        Request $request
    ) {
        $this->conn = $conn;
        $this->configHandler = $configHandler;
        $this->instanceManager = $instanceManager;
        $this->request = $request;
    }

    /**
     * get config handler
     *
     * @return ConfigHandler
     */
    public function getConfigHandler()
    {
        return $this->configHandler;
    }

    /**
     * get repository
     *
     * @return InstanceManager
     */
    public function getInstanceManager()
    {
        return $this->instanceManager;
    }

    /**
     * create document instance
     *
     * @param string $instanceId instance id
     * @param array  $params     parameters
     * @return ConfigEntity
     */
    public function createInstance($instanceId, $params = [])
    {
        $config = $this->configHandler->make($instanceId, $params);
        $this->instanceManager->add($config);

        return $config;
    }

    /**
     * destroy document instance
     *
     * @param string $instanceId instance id
     * @param int    $chunk      chunk count
     * @return void
     */
    public function destroyInstance($instanceId, $chunk = 100)
    {
        $config = $this->configHandler->get($instanceId);
        $this->instanceManager->remove($config);

        $documentHandler = $this;
        Document::where('instance_id', $config->get('instanceId'))->chunk(
            $chunk,
            function ($docs) use ($documentHandler) {
                foreach ($docs as $doc) {
                    $documentHandler->remove($doc);
                }
            }
        );
    }

    /**
     * get database proxy options
     *
     * @param ConfigEntity $config config entity
     * @return array
     */
    public function proxyOption(?ConfigEntity $config = null)
    {
        $options = [];
        if ($config != null) {
            $options['table'] = Document::TABLE_NAME;
            $options['id'] = $config->get('instanceId');
        }

        return $options;
    }

    /**
     * add document
     *
     * @param array $attributes document attributes
     * @return Document
     */
    public function add(array $attributes)
    {
        $doc = $this->newModel();

        $doc->getConnection()->beginTransaction();

        $attributes = $doc->fixedAttributes($attributes);

        if (empty($attributes['ipaddress']) === true) {
            $attributes['ipaddress'] = $this->request->ip();
        }

        $doc->checkRequired($attributes);
        $doc->fill($attributes);
        $doc->setProxyOptions($this->proxyOption($this->getConfig($attributes['instance_id'])));
        $doc->save();

        $this->addRevision($doc);

        $doc->getConnection()->commit();

        return $doc;
    }

    /**
     * update document
     *
     * @param Document $doc document model
     * @return Document
     */
    public function put(Document $doc)
    {
        $doc->getConnection()->beginTransaction();

        $doc->pure_content = $doc->getPureContent($doc->content);
        if ($doc->ipaddress == '') {
            $doc->ipaddress = $this->request->ip();
        }
        $doc->checkRequired($doc->getAttributes());
        $doc->setProxyOptions($this->proxyOption($this->getConfig($doc->instance_id)));
        $doc->save();

        $this->addRevision($doc);

        $doc->getConnection()->commit();

        return $doc;
    }

    /**
     * add revision
     *
     * @param Document $doc document model
     * @return bool
     */
    public function addRevision(Document $doc)
    {
        $instanceId = $doc->instance_id;
        if ($instanceId === null || $instanceId == '') {
            return false;
        }
        $config = $this->getConfig($instanceId);
        if ($config === null) {
            return false;
        }
        if ($config->get('revision') !== true) {
            return false;
        }

        $revisionNo = 0;
        $lastRevision = $this->newRevisionModel()->where('id', $doc->id)->max('revision_no');
        if ($lastRevision !== null) {
            $revisionNo = $lastRevision + 1;
        }

        // insert to revision database table
        $revisionDoc = $this->newRevisionModel();
        $revisionDoc->fill(array_merge($doc->getDynamicAttributes(), $doc->getAttributes()));
        $revisionDoc->setProxyOptions([
            'id' => $config->get('instanceId'),
            'group' => $config->get('group'),
            'revision' => true,
        ]);
        $revisionDoc->revision_no = $revisionNo;
        $revisionDoc->save();

        return true;
    }

    /**
     * pivot Division Table
     *
     * @param Document     $doc    document entity
     * @param ConfigEntity $config config entity
     *
     * @return string
     */
    protected function pivotDivisionTable(Document $doc, ConfigEntity $config)
    {
        return $doc->table == Document::TABLE_NAME ?
            $this->instanceManager->getDivisionTableName($config) :
            Document::TABLE_NAME;
    }

    /**
     * add division
     *
     * @param Document $doc document model
     * @return bool
     */
    public function addDivision(Document $doc)
    {
        $instanceId = $doc->instance_id;
        if ($instanceId === null || $instanceId == '') {
            return false;
        }
        $config = $this->getConfig($instanceId);
        if ($config === null) {
            return false;
        }
        if ($config->get('division') !== true) {
            return false;
        }

        // 응답용 날짜 변환을 거치지 않고 숨김 속성을 포함한 실제 열만 복사한다.
        $table = $this->pivotDivisionTable($doc, $config);
        $connection = $doc->getConnection();
        $params = $doc->filter($doc->getAttributes(), $connection->getSchema($table));
        $params['certify_key'] ??= '';
        $connection->table($table)->insert($params);

        return true;
    }

    /**
     * put division
     *
     * @param Document $doc document model
     * @return bool
     */
    public function putDivision(Document $doc)
    {
        $instanceId = $doc->instance_id;

        $original = $doc->getRawOriginal('instance_id');
        if ($instanceId != $original) {
            $originConfig = $this->configHandler->getOrDefault($original);
            if ($originConfig->get('division') === true) {
                $origin = $this->instanceManager->getDivisionTableName($originConfig);
                $connection = $doc->getConnection();

                // 분할 테이블에서 읽은 문서도 원본을 갱신한 뒤 새 분할본을 만든다.
                if ($doc->getTable() === $origin) {
                    $doc->setTable(Document::TABLE_NAME);
                    $dirty = $doc->filter($doc->getDirty(), $connection->getSchema(Document::TABLE_NAME));
                    $connection->table(Document::TABLE_NAME)->where('id', $doc->id)->update($dirty);
                }
                $connection->table($origin)->delete($doc->id);
            }
        }

        if ($instanceId === null || $instanceId == '') {
            return false;
        }
        $config = $this->getConfig($instanceId);
        if ($config === null) {
            return false;
        }
        if ($config->get('division') !== true) {
            return false;
        }

        // 인스턴스가 변경되었다면 insert, 그렇지 않으면 update
        if ($instanceId != $original) {
            $this->addDivision($doc);
        } else {
            $query = $doc->newQuery()->getQuery();
            /** @var DynamicQuery $clone */
            $clone = clone $query;
            $clone->useProxy(false);
            $clone->from($this->pivotDivisionTable($doc, $config));
            $dirty = $doc->getDirty();
            if (count($dirty) > 0) {
                $clone->where('id', '=', $doc->id)->update($dirty);
            }
        }

        return true;
    }

    /**
     * remove division
     *
     * @param Document $doc document model
     * @return bool
     */
    public function removeDivision(Document $doc)
    {
        $instanceId = $doc->instance_id;
        if ($instanceId === null || $instanceId == '') {
            return false;
        }
        $config = $this->getConfig($instanceId);
        if ($config === null) {
            return false;
        }
        if ($config->get('division') !== true) {
            return false;
        }

        /** @var DynamicQuery $query */
        $query = $this->newModel()->getQuery();
        $query->from($this->pivotDivisionTable($doc, $config));
        $query->delete($doc->id);
        return true;
    }

    /**
     * delete document
     *
     * @param Document $doc document model
     * @return bool
     */
    public function remove(Document $doc)
    {
        $this->conn->beginTransaction();
        $doc->setProxyOptions($this->proxyOption($this->getConfig($doc->instance_id)));
        $result = $doc->delete();

        $this->conn->commit();

        return $result;
    }

    /**
     * get document config
     *
     * @param string $instanceId instance id
     * @return ConfigEntity
     */
    public function getConfig($instanceId,$site_key = null)
    {
        $site_key = $site_key == null ? \XeSite::getCurrentSiteKey() : $site_key;
        return $this->configHandler->getOrDefault($instanceId, $site_key);
    }

    /**
     * create document model
     *
     * @return Document
     */
    protected function newModel()
    {
        return new $this->model;
    }

    /**
     * get revision model
     *
     * @return Revision
     */
    protected function getRevisionModel()
    {
        return $this->revisionModel;
    }

    /**
     * create revision model
     *
     * @param array $attributes attributes
     * @return Revision
     */
    protected function newRevisionModel(array $attributes = [])
    {
        return new $this->revisionModel($attributes);
    }

    /**
     * get document
     *
     * @param string $id         document id
     * @param string $instanceId instance id
     * @return Document
     */
    public function get($id, $instanceId = null)
    {
        $model = $this->newModel();
        if ($instanceId !== null) {
            $model->where('instance_id', '=', $instanceId);
        }
        $doc = $model->where('id', '=', $id)->first();
        if ($doc == null) {
            throw new DocumentNotFoundException;
        }
        return $doc;
    }
}
