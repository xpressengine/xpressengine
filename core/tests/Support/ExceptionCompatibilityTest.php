<?php

namespace Xpressengine\Tests\Support;

use Error;
use Exception;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Support\Exceptions\HttpXpressengineException;
use Xpressengine\Support\Exceptions\XpressengineException;

class ExceptionCompatibilityTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLegacyHttpExceptionCanOwnItsConstructorAndMessage(): void
    {
        $cause = new RuntimeException('offline');

        $error = new class('news', $cause) extends HttpXpressengineException
        {
            protected $message = 'Unavailable: :plugin';

            public function __construct($plugin, Exception $previous)
            {
                parent::__construct(['plugin' => $plugin], 503, $previous, ['Retry-After' => '30'], 42);
            }

            protected function makeMessage()
            {
                return '[legacy] '.parent::makeMessage();
            }
        };

        $this->assertSame('[legacy] Unavailable: news', $error->getMessage());
        $this->assertSame(503, $error->getStatusCode());
        $this->assertSame(['Retry-After' => '30'], $error->getHeaders());
        $this->assertSame(42, $error->getCode());
        $this->assertSame($cause, $error->getPrevious());
    }

    public function testCustomMessagesHonorBothHooksAndRetainThrowableAndHeaders(): void
    {
        $cause = new Error('offline');

        $error = CustomHttpException::withMessage(
            ':pluginName (:plugin)',
            [
                'plugin' => 'news',
                'pluginName' => 'News',
            ],
            17,
            $cause,
            ['Allow' => 'GET'],
            405,
        );

        $this->assertSame('[legacy] News (news)', $error->getMessage());
        $this->assertSame(405, $error->getStatusCode());
        $this->assertSame(['Allow' => 'GET'], $error->getHeaders());
        $this->assertSame(17, $error->getCode());
        $this->assertSame($cause, $error->getPrevious());

        $base = CustomException::withMessage('Missing :plugin', ['plugin' => 'news']);
        $this->assertSame('[current] Missing news', $base->getMessage());
    }
}

class CustomHttpException extends HttpXpressengineException
{
    protected function makeMessage()
    {
        return '[legacy] '.parent::makeMessage();
    }
}

class CustomException extends XpressengineException
{
    protected function interpolateMessage()
    {
        return '[current] '.parent::interpolateMessage();
    }
}
