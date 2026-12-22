<?php

namespace Xpressengine\Widget\Presenters;

use Illuminate\Support\Arr;
use Xpressengine\UIObject\Element;

class ContainerPresenter extends XEUIPresenter
{
    /**
     * The name of presenter
     *
     * @var string
     */
    const NAME = 'Container UI';

    /**
     * @var boolean
     */
    const SUPPORT_CONTAINER = true;

    /**
     * Get the string contents of the presenter.
     *
     * @return string
     */
    public function render(): string
    {
        return $this->renderWithEvents(function () {
            $content = '';
            foreach ($this->data as $container) {
                if (is_array($container)) {
                    $content .= $this->getContainer($container);
                }
            }

            return $this->getContainerWrapper($content);
        });
    }

    /**
     * Get a container contents
     *
     * @param array $data row data
     * @return string
     */
    protected function getContainer(array $data): string
    {
        $content = '';

        $rows = Arr::get($data, 'rows', $data);
        $rows = is_array($rows) ? $rows : [];
        $options = $this->arrayOption($data, 'options');

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($this->isColumn($row)) {
                $row = array($row);
            }

            $content .= $this->getRow($row);
        }

        $container = new Element('div');

        if ($attributes = Arr::get($options, 'attributes')) {
            $this->setElementAttributes($container, $attributes);
        } else {
            $container->addClass(Arr::get($options, 'fluid') ? 'xe-container-fluid' : 'xe-container');
        }

        $container->append($content);
        $this->dispatchPresenterEvent(new \Xpressengine\Widget\Events\Presenter\ContainerContentElementCreated(static::class, $container, $options));

        return $container->render();
    }
}