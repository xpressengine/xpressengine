<?php

/**
 * Class CaptchaSettingsService
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Services;

use SensitiveParameter;
use Xpressengine\Captcha\Stores\CaptchaPersistedConfigStore;
use Xpressengine\Captcha\Stores\CaptchaRuntimeConfigStore;
use Xpressengine\Captcha\Stores\SupportedCaptchaDriverStore;

/**
 * Class CaptchaSettingsService
 *
 * CAPTCHA 설정 화면의 view data, validation rules, 저장 경계를 정리한다.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class CaptchaSettingsService
{
    public function __construct(
        private CaptchaRuntimeConfigStore $captchaRuntimeConfigStore,
        private CaptchaPersistedConfigStore $captchaPersistedConfigStore,
        private SupportedCaptchaDriverStore $supportedCaptchaDriverStore,
    ) {
    }

    /**
     * 설정 화면에서 바로 사용할 view data를 만든다.
     *
     * @return array{
     *     driver: string,
     *     apis: array<string, array<string, mixed>>
     * }
     */
    public function config(): array
    {
        $config = $this->runtimeConfig();
        $config['apis'] = $this->supportedCaptchaDriverStore->filterDriverConfigs($config['apis']);

        return $config;
    }

    /**
     * 설정 화면에서 사용할 validation rules를 만든다.
     *
     * @return array<string, list<string>>
     */
    public function validationRules(): array
    {
        $config = $this->config();
        $names = $this->selectableDriverNames($config);

        return $this->baseValidationRules($names) + $this->driverValidationRules(
            $names,
            $config['apis'],
        );
    }

    /**
     * 설정 화면에서 제출한 값을 현재 저장 구조에 병합해 저장한다.
     *
     * @param array<string, mixed> $input
     */
    public function save(#[SensitiveParameter] array $input): void
    {
        $this->captchaPersistedConfigStore->persistCaptchaConfig(
            $this->buildPersistedCaptchaConfig($input),
        );
    }

    /**
     * 현재 선택 가능한 드라이버 이름을 반환한다.
     *
     * @return list<string>
     */
    public function driverNames(): array
    {
        return $this->selectableDriverNames($this->config());
    }

    /**
     * secret 계열 값이 현재 설정에 존재하는지 드라이버별로 표시한다.
     *
     * @return array<string, array<string, bool>>
     */
    public function configuredSecrets(): array
    {
        return $this->collectConfiguredSecrets(
            $this->runtimeConfig()['apis'],
        );
    }

    private function selectableDriverNames(#[SensitiveParameter] array $config): array
    {
        $drivers = $config['apis'];
        unset($drivers['']);
        $default = $config['driver'];

        if ($default !== '' && (isset($drivers[$default]) || $this->supportedCaptchaDriverStore->supportsDriver($default))) {
            return array_keys([$default => true] + $drivers);
        }

        return array_keys($drivers);
    }

    /**
     * App settings 화면이 기대하는 shape로 runtime config를 정규화한다.
     *
     * @return array{
     *     driver: string,
     *     apis: array<string, array<string, mixed>>
     * }
     */
    private function runtimeConfig(): array
    {
        return [
            'driver' => $this->captchaRuntimeConfigStore->defaultDriverName() ?? '',
            'apis' => $this->normalizeDriverConfigs(
                $this->captchaRuntimeConfigStore->resolveDriverConfigs(),
            ),
        ];
    }

    /**
     * settings 화면이 기대하는 기본 validation rule 블록을 반환한다.
     *
     * @return array<string, list<string>>
     */
    private function baseValidationRules(array $driverNames): array
    {
        if ($driverNames === []) {
            return [
                'driver' => [
                    'nullable',
                    'string',
                ],
                'apis' => [
                    'prohibited',
                ],
            ];
        }

        return [
            'driver' => [
                'nullable',
                'string',
                'in:'.implode(',', $driverNames),
            ],
            'apis' => [
                'nullable',
                'array:'.implode(',', $driverNames),
            ],
        ];
    }

    /**
     * 저장된 드라이버 설정을 기준으로 드라이버별 validation rule 블록을 만든다.
     *
     * @return array<string, list<string>>
     */
    private function driverValidationRules(
        array $driverNames,
        #[SensitiveParameter]
        array $configs,
    ): array {
        $rules = [];
        $builtinFields = [
            'google' => ['siteKey', 'secretKey'],
        ];

        foreach ($driverNames as $driverName) {
            $fields = $builtinFields[$driverName] ?? array_keys($configs[$driverName] ?? []);
            $rules['apis.'.$driverName] = $fields === []
                ? [
                    'prohibited',
                ]
                : [
                    'nullable',
                    'array:'.implode(',', $fields),
                ];

            foreach ($fields as $field) {
                $rules['apis.'.$driverName.'.'.$field] = [
                    'nullable',
                    'string',
                ];
            }
        }

        return $rules;
    }

    /**
     * 제출된 설정과 현재 저장된 설정을 합쳐 persist payload를 만든다.
     *
     * @param array<string, mixed> $input
     *
     * @return array{
     *     driver: string,
     *     apis: array<string, array<string, mixed>>
     * }
     */
    private function buildPersistedCaptchaConfig(#[SensitiveParameter] array $input): array
    {
        $currentConfig = $this->config();
        /** @var array<string, array<string, mixed>> $persistedDrivers */
        $persistedDrivers = array_replace_recursive(
            $currentConfig['apis'],
            $this->captchaPersistedConfigStore->loadDriverConfigs(),
        );

        // Laravel converts the empty select value to null. An omitted field keeps the current choice.
        $defaultDriverName = array_key_exists('driver', $input)
            ? $this->resolveDefaultDriverName(
                $input['driver'],
                $currentConfig['driver'],
                $this->selectableDriverNames($currentConfig),
            )
            : $currentConfig['driver'];

        $submitted = $this->normalizeDriverConfigs($input['apis'] ?? []);

        foreach ($this->supportedCaptchaDriverStore->filterDriverConfigs($submitted) as $driverName => $driverConfig) {
            $persistedDrivers[$driverName] = $this->mergeDriverConfig(
                $driverConfig,
                $persistedDrivers[$driverName] ?? [],
            );
        }

        return [
            'driver' => $defaultDriverName,
            'apis' => $persistedDrivers,
        ];
    }

    /**
     * 저장된 드라이버 블록에서 문자열 키와 배열 값만 남긴다.
     *
     * @return array<string, array<string, mixed>>
     */
    private function normalizeDriverConfigs(#[SensitiveParameter] array $drivers): array
    {
        $normalizedDrivers = [];

        foreach ($drivers as $driverName => $driverConfig) {
            if (! is_string($driverName) || ! is_array($driverConfig)) {
                continue;
            }

            $normalizedDrivers[$driverName] = $driverConfig;
        }

        return $normalizedDrivers;
    }

    /**
     * 현재 저장된 드라이버 설정에서 시크릿 필드의 configured 상태를 수집한다.
     *
     * @param array<string, array<string, mixed>> $drivers
     *
     * @return array<string, array<string, bool>>
     */
    private function collectConfiguredSecrets(#[SensitiveParameter] array $drivers): array
    {
        $configuredSecrets = [];

        /**
         * secret 필드만 골라 값 노출 대신 configured 상태만 만든다.
         */
        foreach ($drivers as $driverName => $driverConfig) {
            foreach ($driverConfig as $fieldName => $value) {
                if ($this->isSecretField($fieldName)) {
                    $configuredSecrets[$driverName][$fieldName] = $this->hasConfiguredSecret($value);
                }
            }
        }

        return $configuredSecrets;
    }

    /**
     * 제출값과 기존 저장값을 병합해 드라이버 설정을 완성한다.
     *
     * @param array<string, mixed> $submittedDriverConfig
     * @param array<string, mixed> $existingDriverConfig
     *
     * @return array<string, mixed>
     *
     * @noinspection DuplicatedCode
     */
    private function mergeDriverConfig(
        #[SensitiveParameter]
        array $submittedDriverConfig,
        #[SensitiveParameter]
        array $existingDriverConfig,
    ): array {
        $mergedDriverConfig = $existingDriverConfig;

        /**
         * 제출된 일반 필드는 그대로 반영하고, 비어 있는 secret 필드는 기존 값을 유지한다.
         */
        foreach ($submittedDriverConfig as $fieldName => $value) {
            if ($this->isSecretField($fieldName) && $this->isBlank($value)) {
                continue;
            }

            $mergedDriverConfig[$fieldName] = $value;
        }

        return $mergedDriverConfig;
    }

    /**
     * 사용자가 제출한 기본 드라이버 값이 유효하면 우선하고, 아니면 현재 값을 유지한다.
     */
    private function resolveDefaultDriverName(
        mixed $submittedDefaultDriver,
        string $currentDefaultDriver,
        array $driverNames,
    ): string {
        if ($submittedDefaultDriver === null || $submittedDefaultDriver === '') {
            return '';
        }

        if (
            is_string($submittedDefaultDriver)
            && in_array($submittedDefaultDriver, $driverNames, true)
        ) {
            return $submittedDefaultDriver;
        }

        return $currentDefaultDriver;
    }

    /**
     * 필드명이 secret 계열인지 판별한다.
     */
    private function isSecretField(string $fieldName): bool
    {
        return str_contains(strtolower($fieldName), 'secret');
    }

    /**
     * 시크릿 입력이 실제로 값이 채워졌는지 판별한다.
     */
    private function hasConfiguredSecret(#[SensitiveParameter] mixed $value): bool
    {
        return ! $this->isBlank($value);
    }

    /**
     * 값이 비어 있는지 판별한다.
     */
    private function isBlank(#[SensitiveParameter] mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
