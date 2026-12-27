<?php

/**
 * Class ComponentScaffoldCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Scaffolds;

use Exception;
use Generator;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use ReflectionClass;
use ReflectionException;
use stdClass;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class ComponentScaffoldCommand
 *
 * 플러그인 하위 컴포넌트 scaffold 명령이 공유하는 경로와 메타데이터 해석을 제공한다.
 *
 * - 대상 플러그인과 원본 composer.json 정보를 해석한다.
 * - 컴포넌트 생성 경로, 네임스페이스, 클래스 파일명을 계산한다.
 * - title/description 옵션의 기본값을 컴포넌트 타입 기준으로 제공한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class ComponentScaffoldCommand extends PluginScaffoldCommand
{
    protected const ?string OPERATION_TYPE = null;

    private const string COMPOSER_COMPONENT_PATH = 'extra.xpressengine.component';

    private ?string $originalManifest = null;

    /**
     * 대상 플러그인의 composer.json 원본 데이터를 한 번만 읽어 재사용한다.
     */
    protected ?stdClass $originComposerData = null;

    /**
     * title/description 기본값에 사용하는 컴포넌트 타입 이름.
     */
    protected string $componentType;

    /**
     * 컴포넌트 scaffold 명령에 공통 입력 옵션을 등록한다.
     */
    public function __construct(
        Filesystem $files,
        Operator $operator,
        PluginHandler $handler,
        PluginProvider $provider,
    ) {
        parent::__construct($files, $operator, $handler, $provider);

        // 생성되는 컴포넌트의 표시 이름을 명령 실행 시 직접 지정할 수 있게 한다.
        $this->addOption(
            'title',
            '',
            InputOption::VALUE_OPTIONAL,
            'The title of component',
        );

        // 생성되는 컴포넌트 설명을 명령 실행 시 직접 지정할 수 있게 한다.
        $this->addOption(
            'description',
            '',
            InputOption::VALUE_OPTIONAL,
            'The description of component',
        );
    }

    /**
     * 컴포넌트를 생성할 대상 플러그인을 조회한다.
     *
     * @throws Exception
     */
    protected function resolveTargetPlugin(): PluginEntity
    {
        $pluginName = $this->resolveTargetPluginName();
        $pluginEntity = $this->pluginHandler->getPlugin($pluginName);

        if (! $pluginEntity instanceof PluginEntity) {
            throw new Exception("Plugin[{$pluginName}] not found.");
        }

        return $pluginEntity;
    }

    /**
     * 컴포넌트를 생성할 대상 플러그인 이름을 반환한다.
     */
    abstract protected function resolveTargetPluginName(): string;

    /**
     * 명령 입력 경로가 없으면 composer.json의 PSR-4 경로를 반영한 기본 생성 경로를 계산한다.
     *
     * @throws FileNotFoundException
     * @throws JsonException
     */
    protected function resolveComponentPath(?string $path = null): string
    {
        if (! $path) {
            $path = $this->resolveDefaultComponentPath();

            foreach ($this->autoloadDirectories() as $directory => $namespace) {
                $path = $directory.$path;

                break;
            }
        }

        $path = rtrim(str_replace('\\', '/', $path), '/');

        if (
            str_contains($path, "\0")
            || str_contains($path, ':')
            || array_intersect(explode('/', $path), [
                '',
                '.',
                '..',
            ])
        ) {
            throw new InvalidArgumentException("Invalid component path [{$path}].");
        }

        $root = realpath($this->resolveTargetPlugin()->getPath());
        $ancestor = $this->resolveTargetPlugin()->getPath($path);

        while (! file_exists($ancestor) && ! is_link($ancestor)) {
            $ancestor = dirname($ancestor);
        }
        $resolved = realpath($ancestor);

        if (
            $root === false
            || $resolved === false
            || (
                $resolved !== $root
                && ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)
            )
        ) {
            throw new InvalidArgumentException("Component path escapes the plugin [{$path}].");
        }

        return $path;
    }

    /**
     * 컴포넌트 타입별 기본 생성 경로를 반환한다.
     */
    abstract protected function resolveDefaultComponentPath(): string;

    /**
     * 대상 플러그인의 composer.json 데이터를 읽고 필요한 경우 지정한 키만 반환한다.
     *
     * @return mixed
     *
     * @throws FileNotFoundException
     * @throws JsonException composer.json 파싱에 실패한 경우
     * @throws Exception
     */
    protected function readOriginComposerData(?string $key = null)
    {
        // 컴포넌트 생성 중 composer.json 원본을 반복해서 읽지 않도록 최초 조회 값을 보관한다.
        if (! $this->originComposerData) {
            $composerJsonContents = $this->originalManifest = $this->filesystem->get(
                $this->resolveTargetPlugin()->getPath('composer.json'),
            );

            $this->originComposerData = json_decode(
                $composerJsonContents,
                flags: JSON_THROW_ON_ERROR,
            );
        }

        return $key ? data_get($this->originComposerData, $key) : $this->originComposerData;
    }

    /**
     * 생성 경로를 composer autoload 기준의 PHP 네임스페이스로 변환한다.
     *
     * @throws FileNotFoundException
     * @throws ReflectionException
     * @throws Exception
     */
    protected function resolveComponentNamespace(string $path): string
    {
        $namespace = null;
        $prefixLength = -1;

        foreach ($this->autoloadDirectories() as $directory => $prefix) {
            if (strlen($directory) > $prefixLength && str_starts_with($path.'/', $directory)) {
                $namespace = $prefix;
                $prefixLength = strlen($directory);
            }
        }

        if ($namespace === null) {
            $namespace = (new ReflectionClass($this->resolveTargetPlugin()->getClass()))->getNamespaceName();
        } else {
            $path = substr($path, $prefixLength);
        }

        $segments = $path === '' ? [] : array_map(
            static fn (string $segment): string => Str::studly($segment),
            explode('/', $path),
        );

        foreach ($segments as $segment) {
            $this->validateIdentifier($segment);
        }

        return trim(rtrim($namespace, '\\').'\\'.implode('\\', $segments), '\\');
    }

    /**
     * 생성할 클래스 파일 경로를 만들고 기존 파일과 충돌하지 않도록 검증한다.
     *
     * @throws Exception
     */
    protected function resolveComponentClassFile(string $path, string $className): string
    {
        $this->validateIdentifier($className);
        $componentClassFile = $path."/{$className}.php";

        $targetPluginFile = $this->resolveTargetPlugin()->getPath(
            $componentClassFile,
        );

        if (file_exists($targetPluginFile)) {
            throw new Exception(
                "file[{$componentClassFile}] already exists.",
            );
        }

        return $componentClassFile;
    }

    /**
     * 명령 옵션 title이 없으면 컴포넌트 이름과 타입으로 기본 제목을 만든다.
     */
    protected function resolveComponentTitleInput(): string
    {
        $title = $this->option('title');

        if ($title !== null) {
            return $title;
        }

        $componentName = Str::studly(
            $this->resolveComponentNameInput(),
        );

        return $componentName.' '.$this->componentType;
    }

    /**
     * 생성할 컴포넌트 이름을 반환한다.
     */
    abstract protected function resolveComponentNameInput(): string;

    /**
     * 사용자 확인 전에 생성될 컴포넌트 정보를 표로 출력한다.
     */
    protected function displayComponentScaffoldPreview(array $previewRows): void
    {
        $this->components->info(
            sprintf('[New %s info]', $this->componentType),
        );

        $this->table(
            [
                'Field',
                'Value',
            ],
            array_map(
                fn (string $label, mixed $value): array => [
                    $label,
                    $value,
                ],
                array_keys($previewRows),
                $previewRows,
            ),
        );
    }

    /**
     * 명령 옵션 description이 없으면 대상 플러그인 기준의 기본 설명을 만든다.
     *
     * @throws Exception
     */
    protected function resolveComponentDescriptionInput(): string
    {
        $description = $this->option('description');

        if ($description !== null) {
            return $description;
        }

        $pluginId = ucfirst($this->resolveTargetPlugin()->getId());

        return 'The '.$this->componentType.' supported by '.$pluginId.' plugin.';
    }

    /**
     * composer.json extra.xpressengine.component에 생성 컴포넌트를 등록한다.
     *
     * @throws JsonException composer.json 직렬화에 실패한 경우
     * @throws Exception
     * @throws FileNotFoundException
     */
    protected function registerComponentMetadata(
        PluginEntity $plugin,
        string $id,
        string $class,
        string $file,
        array $info = [],
    ): int|false {
        // 원본 캐시를 오염시키지 않도록 composer 데이터를 복제해서 수정한다.
        $composerMetadata = json_decode(
            json_encode($this->readOriginComposerData(), flags: JSON_THROW_ON_ERROR),
            flags: JSON_THROW_ON_ERROR,
        );

        $componentMetadata = (object) data_get(
            $composerMetadata,
            self::COMPOSER_COMPONENT_PATH,
            [],
        );

        // 동일한 컴포넌트 ID가 이미 등록된 composer.json을 덮어쓰지 않는다.
        if (isset($componentMetadata->$id)) {
            throw new Exception(
                sprintf('component[%s] already exists.', $id),
            );
        }

        $componentMetadata->$id = (object) array_merge($info, [
            'class' => $class,
        ]);

        data_set(
            $composerMetadata,
            self::COMPOSER_COMPONENT_PATH,
            $componentMetadata,
        );

        if (! $this->componentAlreadyAutoloaded($class, $file)) {
            $classmap = data_get($composerMetadata, 'autoload.classmap', []);
            $classmap[] = $file;

            data_set(
                $composerMetadata,
                'autoload.classmap',
                $classmap,
            );
        }

        $composerJson = $this->formatComposerData($composerMetadata);
        $bytesWritten = $this->filesystem->put($plugin->getPath('composer.json'), $composerJson);

        return $bytesWritten === strlen($composerJson) ? $bytesWritten : false;
    }

    /**
     * 생성 클래스가 기존 PSR-4 또는 classmap autoload 범위에 포함되는지 확인한다.
     *
     * @throws FileNotFoundException
     * @throws JsonException
     */
    protected function componentAlreadyAutoloaded(string $class, string $file): bool
    {
        $autoload = $this->readOriginComposerData('autoload');

        foreach ((array) ($autoload->{'psr-4'} ?? []) as $namespacePrefix => $paths) {
            if (! str_starts_with($class, $namespacePrefix)) {
                continue;
            }

            $relativeFile = str_replace('\\', '/', substr($class, strlen($namespacePrefix))).'.php';

            foreach ((array) $paths as $autoloadPath) {
                $prefix = $autoloadPath === '' ? '' : rtrim($autoloadPath, '/').'/';

                if ($file === $prefix.$relativeFile) {
                    return true;
                }
            }
        }

        return in_array($file, (array) ($autoload->classmap ?? []));
    }

    /**
     * 컴포넌트 등록 후 플러그인 autoload를 갱신한다.
     *
     * @throws Exception
     */
    protected function refreshPluginAutoload(PluginEntity $plugin): int
    {
        // vendor가 있는 독립 플러그인은 플러그인 경로에서, 내장 플러그인은 프로젝트 루트에서 autoload를 갱신한다.
        $composerDumpExitCode = $this->composerDump(
            $plugin->hasVendor() ? $plugin->getPath() : base_path(),
        );

        if ($composerDumpExitCode !== 0) {
            throw new Exception('Fail to run composer dump');
        }

        return $composerDumpExitCode;
    }

    /**
     * 생성 실패 시 컴포넌트 디렉터리를 제거하고 composer.json을 원래 데이터로 복구한다.
     *
     * @throws JsonException composer.json 복구 데이터 직렬화에 실패한 경우
     * @throws Exception
     */
    protected function cleanupFailedComponentScaffold(string $path): void
    {
        $plugin = $this->resolveTargetPlugin();

        if (is_writable($plugin->getPath($path))) {
            $this->filesystem->deleteDirectory(
                $plugin->getPath($path),
                $this->preserveStubDirectory,
            );
        }

        $composerFile = $plugin->getPath('composer.json');

        // composer.json을 읽은 이후 실패한 경우에만 원본 메타데이터로 되돌린다.
        if ($this->originComposerData !== null && is_writable($composerFile)) {
            $this->filesystem->put(
                $composerFile,
                $this->originalManifest,
            );
        }
    }

    protected function resolveScopedComponentId(?string $componentId): string
    {
        $componentId = $componentId ?: strtolower($this->resolveComponentNameInput());
        $componentPrefix = $this->componentType.'/';

        if (str_starts_with($componentId, $componentPrefix)) {
            $componentId = substr($componentId, strlen($componentPrefix));
        }

        return str_contains($componentId, '@')
            ? $componentId
            : $this->resolveTargetPlugin()->getId().'@'.$componentId;
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        parent::initialize($input, $output);
        $this->originComposerData = null;
        $this->originalManifest = null;
    }

    /**
     * composer.json에 다시 쓸 수 있는 정렬된 JSON 문자열을 만든다.
     *
     * JSON 직렬화 오류를 즉시 예외로 드러내 composer 메타데이터 손상을 조기에 차단한다.
     *
     * @throws JsonException composer 데이터 직렬화에 실패한 경우
     */
    private function formatComposerData(object $composerData): string
    {
        return json_format(
            json_encode($composerData, flags: JSON_THROW_ON_ERROR),
        );
    }

    private function autoloadDirectories(): Generator
    {
        $autoload = $this->readOriginComposerData('autoload');

        foreach ($autoload->{'psr-4'} ?? [] as $namespace => $directories) {
            foreach ((array) $directories as $directory) {
                $directory = rtrim(str_replace('\\', '/', $directory), '/');

                if (str_starts_with($directory, './')) {
                    $directory = substr($directory, 2);
                }

                yield ($directory === '' || $directory === '.' ? '' : $directory.'/') => $namespace;
            }
        }
    }
}
