<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Presenter\Html\Tags;

trait HasHtmlComment
{
    protected $comment = null;
    protected $hasHtmlComment = false;

    public function comment(?string $comment = null)
    {
        $this->hasHtmlComment = true;
        $this->comment = $comment ?? $this->defaultHtmlComment();

        return $this;
    }

    protected function defaultHtmlComment(): ?string
    {
        return null;
    }

    protected function buildComment(string $fallback): string
    {
        $comment = trim($this->comment ?? '');
        $comment = $comment === '' ? $fallback : $comment;
        $comment = preg_replace('/-{2,}/', '-', $comment);

        return '<!-- '.htmlspecialchars($comment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' -->';
    }
}
