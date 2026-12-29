<?php

/**
 * Class DocumentServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\Facades\XeDocument;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Document\ConfigHandler;
use Xpressengine\Document\DocumentHandler;
use Xpressengine\Document\InstanceManager;
use Xpressengine\Document\Models\Document;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class DocumentServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DocumentServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        // reply 설정을 위해 create event listener 등록
        Document::creating(function (Document $model) {
            $model->setReply();
        });

        Document::created(function (Document $model) {
            $instanceId = $model->getAttribute('instance_id');

            if ($instanceId === null || $instanceId == '') {
                return;
            }

            XeDocument::addDivision($model);
        });

        Document::updated(function (Document $model) {
            $instanceId = $model->getAttribute('instance_id');

            if ($instanceId === null || $instanceId == '') {
                return;
            }

            XeDocument::putDivision($model);
        });

        Document::deleting(function (Document $model) {
            $instanceId = $model->getAttribute('instance_id');

            if ($instanceId === null || $instanceId == '') {
                return;
            }

            XeDocument::removeDivision($model);
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $app = $this->app;

        // set reply code length config to Document model
        Document::setReplyCharLen($app->make('config')->get('xe.documentReplyCodeLen'));

        $app->singleton(
            'xe.document.config',
            function ($app) {
                return new ConfigHandler($app[ConfigManager::class]);
            },
        );
        $app->alias('xe.document.config', ConfigHandler::class);
        $app->singleton(
            'xe.document.instance',
            function ($app) {
                $instanceManagerClass = $app[InterceptionHandler::class]->proxy(
                    InstanceManager::class,
                    'DocumentInstanceManager',
                );

                return new $instanceManagerClass(
                    $app[DatabaseHandler::class]->connection(),
                    $app[ConfigHandler::class],
                );
            },
        );
        $app->alias('xe.document.instance', InstanceManager::class);
        $app->singleton(
            DocumentHandler::class,
            function ($app) {
                $documentHandlerClass = $app[InterceptionHandler::class]->proxy(
                    DocumentHandler::class,
                    'Document',
                );
                $document = new $documentHandlerClass(
                    $app[DatabaseHandler::class]->connection(),
                    $app[ConfigHandler::class],
                    $app[InstanceManager::class],
                    $app['request'],
                );

                return $document;
            },
        );
        $app->alias(DocumentHandler::class, 'xe.document');
    }
}
