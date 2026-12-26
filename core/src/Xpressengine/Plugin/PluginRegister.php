<?php

/**
 * Class PluginRegister
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

use Xpressengine\Plugin\Exceptions\ComponentNotFoundException;
use Xpressengine\Plugin\Exceptions\NotImplementedException;
use Xpressengine\Register\Container;

/**
 * Class PluginRegister
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginRegister
{
    public const string NAME_DELIMITER = '@';

    /**
     * key delimiter
     */
    public const string KEY_DELIMITER = '/';

    /**
     * register container
     *
     * @var Container
     */
    protected $register;

    /**
     * unresolved entity list
     *
     * @var array
     */
    protected $unresolvedComponents = [];

    /**
     * PluginRegister constructor.
     */
    public function __construct(Container $register)
    {
        $this->register = $register;
    }

    /**
     * get Unresolved Components
     *
     * @return array component info
     */
    public function getUnresolvedComponents()
    {
        return $this->unresolvedComponents;
    }

    public function addByEntity(PluginEntity $entity)
    {
        $componentList = $entity->getComponentList();

        foreach ($componentList as $id => $componentMetadata) {
            $componentMetadata['id'] = $id;
            $componentMetadata['plugin'] = $entity;

            try {
                $this->setComponentInfo($componentMetadata);
                $this->add($componentMetadata['class']);
            } catch (ComponentNotFoundException) {
                array_set($this->unresolvedComponents[$entity->getId()], $id, $componentMetadata);
            } catch (NotImplementedException) {
                $this->unresolvedComponents[$entity->getId()] = $componentMetadata;
            }
        }
    }

    /**
     * @param ComponentInterface|class-string<ComponentInterface> $component
     */
    public function add($component)
    {
        $id = $component::getId();
        $this->register->set($id, $component);

        $parts = $this->split($id);

        $this->addByType($parts, $component);
    }

    /**
     * get Registrable class name
     *
     * @param string $id component's id
     *
     * @return mixed
     */
    public function get($id)
    {
        return $this->register->get($id);
    }

    /**
     * @param ComponentInterface|class-string<ComponentInterface> $component
     */
    protected function addByType(array $parts, $component)
    {
        $key = $parts['type'];

        switch ($key) {
            case 'module':
            case 'skin':
            case 'settingsSkin':
            case 'theme':
            case 'settingsTheme':
            case 'widget':
            case 'uiobject':
            case 'FieldType':
            case 'FieldSkin':
            case 'editor':
            default:
                if ($parts['target'] != '') {
                    $key = $target = $parts['target'].self::KEY_DELIMITER.$parts['type'];
                }
                $this->register->set($key.'.'.$component::getId(), $component);

                break;
        }
    }

    protected function split($id)
    {
        $parts = explode(self::NAME_DELIMITER, $id);

        if (count($parts) < 2) {
            throw new Exceptions\InvalidComponentIdException(['error' => '"name" not found.']);
        }

        $name = $parts[count($parts) - 1];

        $parts = explode(
            self::KEY_DELIMITER,
            substr($id, 0, strrpos($id, self::NAME_DELIMITER.$name)),
        );
        $plugin = null;

        if (count($parts) === 1) {
            $type = $parts[0];
        } else {
            $plugin = $parts[count($parts) - 1];
            $type = $parts[count($parts) - 2];
        }

        if ($type === false) {
            throw new Exceptions\InvalidComponentIdException(['error' => '"type" not found.']);
        }

        $target = '';

        if ($plugin !== null) {
            $target = substr(
                $id,
                0,
                strrpos(
                    $id,
                    self::KEY_DELIMITER.$type.self::KEY_DELIMITER.$plugin.self::NAME_DELIMITER.$name,
                ),
            );
        }

        return [
            'name' => $name,
            'plugin' => $plugin,
            'type' => $type,
            'target' => $target,
        ];
    }

    protected function setComponentInfo(array $info)
    {
        /** @var ComponentInterface|string $class */
        $class = $info['class'];

        if ($class instanceof ComponentInterface) {
            $class = $class::class;
        }

        if (! class_exists($class)) {
            throw new ComponentNotFoundException(['className' => $class, 'pluginId' => $info['plugin']->getId()]);
        }

        if (! is_subclass_of($class, ComponentInterface::class)) {
            throw new NotImplementedException(['className' => $class]);
        }

        $class::setId($info['id']);

        $class::setComponentInfo(array_except($info, ['class', 'id']));
    }
}
