<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Foundation\Operations;

use Xpressengine\Doctor\Diagnostics\DoctorReport;
use Xpressengine\Foundation\Operator;

final class OperationErrorClassifier
{
    public const CATEGORY_COMPOSER_DEP = 'composer_dep';
    public const CATEGORY_COMPOSER_NETWORK = 'composer_network';
    public const CATEGORY_COMPOSER_AUTH = 'composer_auth';
    public const CATEGORY_PHP_VERSION = 'php_version';
    public const CATEGORY_PHP_EXTENSION = 'php_extension';
    public const CATEGORY_DISK = 'disk';
    public const CATEGORY_PERMISSION = 'permission';
    public const CATEGORY_PREFLIGHT = 'preflight';
    public const CATEGORY_TIMEOUT = 'timeout';
    public const CATEGORY_UNKNOWN = 'unknown';

    private const CATEGORY_LABELS = [
        self::CATEGORY_COMPOSER_DEP => 'ComposerDep',
        self::CATEGORY_COMPOSER_NETWORK => 'ComposerNetwork',
        self::CATEGORY_COMPOSER_AUTH => 'ComposerAuth',
        self::CATEGORY_PHP_VERSION => 'PhpVersion',
        self::CATEGORY_PHP_EXTENSION => 'PhpExtension',
        self::CATEGORY_DISK => 'Disk',
        self::CATEGORY_PERMISSION => 'Permission',
        self::CATEGORY_PREFLIGHT => 'Preflight',
        self::CATEGORY_TIMEOUT => 'Timeout',
        self::CATEGORY_UNKNOWN => 'Unknown',
    ];

    public function classify(?string $logContents, ?DoctorReport $doctorReport = null): array
    {
        $logContents = $logContents === null ? null : Operator::maskLog($logContents);
        $category = $this->detectCategory($logContents ?? '');
        $label = self::CATEGORY_LABELS[$category];
        $checks = [];
        foreach ($doctorReport?->checks() ?? [] as $check) {
            if ($check->failed() || $check->warned()) {
                $checks[] = [
                    'name' => $check->name,
                    'status' => $check->status->value,
                    'detail' => $check->detail,
                    'recommendation' => $check->recommendation,
                ];
            }
        }
        $recommendation = $checks[0]['recommendation'] ?? $checks[0]['detail'] ?? null;
        if ($recommendation === null || $recommendation === '') {
            $recommendation = xe_trans('xe::errorRec'.$label);
        }

        return [
            'category' => $category,
            'title' => xe_trans('xe::errorTitle'.$label),
            'description' => xe_trans('xe::errorDesc'.$label),
            'recommendation' => $recommendation,
            'top_line' => $this->extractTopLine($logContents),
            'can_retry' => $category !== self::CATEGORY_TIMEOUT,
            'doctor_checks' => $checks,
        ];
    }

    private function detectCategory(string $log): string
    {
        $log = strtolower($log);
        if (str_contains($log, 'cache clear fail') || str_contains($log, 'preflight failed')) {
            return self::CATEGORY_PREFLIGHT;
        }
        if (str_contains($log, 'requires php')
            || (str_contains($log, 'requires ') && str_contains($log, 'composer-plugin'))) {
            return self::CATEGORY_PHP_VERSION;
        }
        foreach ([
            self::CATEGORY_PHP_EXTENSION => '/requires ext-|the requested php extension/',
            self::CATEGORY_COMPOSER_DEP => '/your requirements could not be resolved|version conflict|conflicts with/',
            self::CATEGORY_COMPOSER_NETWORK => '/could not be found in any version|package not found|404 not found|curl error 28|curl error 6|operation timed out|failed to connect/',
            self::CATEGORY_COMPOSER_AUTH => '/401 unauthorized|invalid credentials|http basic authentication failed/',
            self::CATEGORY_DISK => '/no space left|disk full|free disk space/',
            self::CATEGORY_PERMISSION => '/permission denied|is not writable|failed to open stream/',
            self::CATEGORY_TIMEOUT => '/time limit|max execution time|fatal error.*time/',
        ] as $category => $pattern) {
            if (preg_match($pattern, $log) === 1) {
                return $category;
            }
        }

        return str_contains($log, 'composer update failed') ? self::CATEGORY_COMPOSER_DEP : self::CATEGORY_UNKNOWN;
    }

    private function extractTopLine(?string $log): ?string
    {
        if ($log === null) {
            return null;
        }
        $fallback = null;
        foreach (preg_split('/\r?\n/', $log) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/^\+[-+]+\+$/', $line)
                || preg_match('/^\|\s*(Status|Check|Detail|Recommendation|OK|WARN|FAIL|SKIP)\b/i', $line)) {
                continue;
            }
            $line = preg_replace('/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]\s*/', '', $line);
            $line = preg_replace('/^(?:production|local)\.[a-z]+:\s*/i', '', $line);
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || preg_match('/^Doctor summary:/i', $line)
                || (str_contains($line, '|') && str_contains($line, 'Doctor summary'))) {
                continue;
            }
            if (preg_match('/\b(ERROR|FAIL|FATAL|preflight failed|composer update failed|requires|conflict|timeout|denied|missing|not found)\b/i', $line)) {
                return $this->truncate($line);
            }
            $fallback ??= $line;
        }

        return $fallback === null ? null : $this->truncate($fallback);
    }

    private function truncate(string $line): string
    {
        return mb_strlen($line) > 240 ? mb_substr($line, 0, 240).'…' : $line;
    }
}
