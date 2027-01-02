<?php

/**
 * Class DocumentHandler
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Document;

use App\Facades\XeSite;
use Illuminate\Http\Request;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\VirtualConnectionInterface as VirtualConnection;
use Xpressengine\Document\Exceptions\DocumentNotFoundException;
use Xpressengine\Document\Models\Document;
use Xpressengine\Document\Models\Revision;

/**
 * Class DocumentHandler
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DocumentHandler
{
    protected $model = Document::class;

    protected $revisionModel = Revision::class;

    protected $conn;

    protected $configHandler;

    protected $instanceManager;

    protected $request;

    public function __construct(
        VirtualConnection $conn,
        ConfigHandler $configHandler,
        InstanceManager $instanceManager,
        Request $request,
    ) {
        $this->conn = $conn;
        $this->configHandler = $configHandler;
        $this->instanceManager = $instanceManager;
        $this->request = $request;
    }

    public function getConfigHandler()
    {
        return $this->configHandler;
    }

    public function getInstanceManager()
    {
        return $this->instanceManager;
    }

    public function createInstance($instanceId, $params = [])
    {
        $config = $this->configHandler->make($instanceId, $params);
        $this->instanceManager->add($config);

        return $config;
    }

    public function destroyInstance($instanceId, $chunk = 100)
    {
        $config = $this->configHandler->get($instanceId);
        $this->instanceManager->remove($config);
        $documentHandler = $this;
        Document::where(
            'instance_id',
            $config->get('instanceId'),
        )->chunk($chunk, function ($documents) use ($documentHandler) {
            foreach ($documents as $document) {
                $documentHandler->remove($document);
            }
        });
    }

    public function proxyOption(?ConfigEntity $config = null)
    {
        $options = [];

        if ($config != null) {
            $options['table'] = Document::TABLE_NAME;
            $options['id'] = $config->get('instanceId');
        }

        return $options;
    }

    public function add(array $attributes)
    {
        $document = $this->newModel();
        $document->getConnection()->beginTransaction();
        $attributes = $document->fixedAttributes($attributes);

        if (empty($attributes['ipaddress']) === true) {
            $attributes['ipaddress'] = $this->request->ip();
        }
        $document->checkRequired($attributes);
        $document->fill($attributes);

        // Preserve the creating module's type without making it mass-assignable on edits.
        if (isset($attributes['type']) && is_string($attributes['type'])) {
            $document->type = $attributes['type'];
        }

        $document->setProxyOptions($this->proxyOption($this->getConfig($attributes['instance_id'])));
        $document->save();
        $this->addRevision($document);
        $document->getConnection()->commit();

        return $document;
    }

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

        $table = $this->pivotDivisionTable($doc, $config);
        /** @var VirtualConnection $connection */
        $connection = $doc->getConnection();
        $divisionAttributes = $doc->filter($doc->getAttributes(), $connection->getSchema($table));
        $divisionAttributes['certify_key'] ??= '';
        $connection->table($table)->insert($divisionAttributes);

        return true;
    }

    public function putDivision(Document $doc)
    {
        $instanceId = $doc->instance_id;
        $original = $doc->getRawOriginal('instance_id');

        if ($instanceId != $original) {
            $originConfig = $this->configHandler->getOrDefault($original);

            if ($originConfig->get('division') === true) {
                $origin = $this->instanceManager->getDivisionTableName($originConfig);
                /** @var VirtualConnection $connection */
                $connection = $doc->getConnection();

                if ($doc->getTable() === $origin) {
                    $doc->setTable(Document::TABLE_NAME);
                    $dirty = $doc->filter(
                        $doc->getDirty(),
                        $connection->getSchema(Document::TABLE_NAME),
                    );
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

        if ($instanceId != $original) {
            $this->addDivision($doc);
        } else {
            /** @var \Xpressengine\Database\DynamicQuery $query */
            $query = $doc->newQuery()->getQuery();
            $clone = clone $query;
            $clone->useProxy(false);
            $clone->from($this->pivotDivisionTable($doc, $config));
            $dirty = $doc->getDirty();

            if (filled($dirty)) {
                $clone->where('id', '=', $doc->id)->update($dirty);
            }
        }

        return true;
    }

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

        $query = $this->newModel()->getQuery();
        $query->from($this->pivotDivisionTable($doc, $config));
        $query->delete($doc->id);

        return true;
    }

    public function remove(Document $doc)
    {
        $this->conn->beginTransaction();
        $doc->setProxyOptions($this->proxyOption($this->getConfig($doc->instance_id)));
        $deleted = $doc->delete();
        $this->conn->commit();

        return $deleted;
    }

    public function getConfig($instanceId, $site_key = null)
    {
        $site_key = $site_key == null ? XeSite::getCurrentSiteKey() : $site_key;

        return $this->configHandler->getOrDefault($instanceId, $site_key);
    }

    public function get($id, $instanceId = null)
    {
        $query = $this->newModel()->where('id', '=', $id);

        if ($instanceId !== null) {
            $query->where('instance_id', '=', $instanceId);
        }

        $document = $query->first();

        if ($document == null) {
            throw new DocumentNotFoundException;
        }

        return $document;
    }

    protected function pivotDivisionTable(Document $doc, ConfigEntity $config)
    {
        return $doc->table == Document::TABLE_NAME ? $this->instanceManager->getDivisionTableName($config) : Document::TABLE_NAME;
    }

    protected function newModel()
    {
        return new $this->model;
    }

    protected function newRevisionModel(array $attributes = [])
    {
        return new $this->revisionModel($attributes);
    }
}
