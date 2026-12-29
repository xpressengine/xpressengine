<?php

/**
 * Class XeLang
 *
 * @category    Translation
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Countable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Translation\LangData;
use Xpressengine\Translation\Translator;

/**
 * Class XeLang
 *
 * 다국어(Translation/Language) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static array getLocales() 사용 가능한 로케일 목록 반환
 * @method static void setLocales(array $locales) 로케일 목록 설정
 * @method static string getLocale() 현재 선택된 로케일 반환
 * @method static string getDefaultLocale() 기본 로케일 반환
 * @method static void setLocale(string $locale) 현재 로케일 설정
 * @method static void setLocaleTexts(array $texts) 로케일 표시 텍스트 등록
 * @method static string getLocaleText(string|null $locale = null) 로케일 표시 텍스트 반환
 * @method static mixed trans(string $id, array $parameters = [], string|null $locale = null) 다국어 번역 실행
 * @method static string transChoice(string $id, int|array|Countable $number, array $parameters = [], string|null $locale = null) 복수형 다국어 번역 실행
 * @method static mixed get(string $key, array $replace = [], string|null $locale = null) 번역 데이터 조회
 * @method static Collection all(string $key) 모든 번역 데이터 조회
 * @method static string choice(string $key, int|array|Countable $number, array $replace = [], string|null $locale = null) 선택적 번역 조회
 * @method static string getOriginalLine(string $key) 원본 번역 라인 조회
 * @method static void putLangData(string $namespace, LangData $langData, bool $force = false) 다국어 데이터 저장
 * @method static void preload(iterable $keys) 사용자 번역 일괄 조회
 * @method static string genUserKey() 사용자 정의 다국어 키 생성
 * @method static void save(string $key, string $locale, string|null $value, bool $multiLine = false) 다국어 라인 저장
 * @method static array|null parsePreprocessor(string $key) 미들웨어에서 생성된 다국어 참조 키 분해
 * @method static array getPreprocessorValues(array $inputs, string|null $sessionLocale = null) 다국어 프리프로세서 값 조회
 * @method static void importLaravel(string $path, bool $force = false) Laravel 언어 데이터 임포트
 * @method static void import(string $namespace, string|null $path = null, bool $force = false) CMS 언어 데이터 임포트
 * @method static void putFromLangDataSource(string $namespace, string $source, bool $force = false) 외부 다국어 파일 저장
 * @method static \Xpressengine\Translation\TranslationCatalog catalog(string $namespace, string $directory)
 * @method static void refreshAfterCommit()
 * @method static string getUserNamespace() 사용자 네임스페이스 반환
 *
 * @mixin Translator
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeLang extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return Translator::class;
    }
}
