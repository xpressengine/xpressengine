<?php

/**
 * This file defines filesystems.php.
 *
 * @category    Config
 * @package     Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', env('FILESYSTEM_DRIVER', 'local')),

    /*
    |--------------------------------------------------------------------------
    | Default Cloud Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Many applications store files both locally and in the cloud. For this
    | reason, you may specify a default "cloud" driver here. This driver
    | will be bound as the Cloud disk implementation in the container.
    |
    */

    'cloud' => env('FILESYSTEM_CLOUD', 's3'),

    // XE의 웹 루트에는 이미 storage 디렉터리가 있다.
    'links' => [],

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been setup for each driver as an example of the required options.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'url' => '/storage/app/',
        ],

        'private' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'visibility' => 'private',
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage/app/public',
            'visibility' => 'public',
        ],

        'media' => [
            'driver' => 'local',
            'root' => storage_path('app/public/media'),
            'url' => env('APP_URL').'/storage/app/public/media',
            'visibility' => 'public',
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID', env('AWS_KEY')),
            'secret' => env('AWS_SECRET_ACCESS_KEY', env('AWS_SECRET')),
            'region' => env('AWS_DEFAULT_REGION', env('AWS_REGION')),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
        ],
    ],

    'division' => [
        'enable' => false,
        'disks' => ['s3'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mime-type Filters
    |--------------------------------------------------------------------------
    |
    | 모든 모드에서 blocked를 먼저 검사합니다. 확장자와 MIME 유형 중 하나라도
    | 일치하면 업로드를 거부합니다. 끝에 붙인 *는 빈 문자열도 포함하므로
    | php*는 php, php8, phpabc에 모두 일치합니다.
    |
    | 사용자 규칙은 기본 차단 목록에 추가합니다. 같은 확장자의 MIME 유형도
    | 덮어쓰지 않고 합칩니다. 기존 black 또는 white 설정에 blocked가 없으면
    | 기본 목록을 사용합니다. blocked가 비어 있거나 형식이 잘못되면
    | 오류를 기록하고 모든 업로드를 거부합니다.
    |
    | 차단 검사를 통과한 파일에는 filter 설정에 따라 다음 검사를 적용합니다.
    | "white": 허용 목록에 일치하는 파일만 허용합니다.
    | "black": 목록에 등록된 확장자는 MIME 유형이 일치해야 합니다.
    | "none": 추가 검사를 생략합니다.
    |
    */

    'filter' => 'black',

    'mimes' => [
        'blocked' => \Xpressengine\Storage\Consts\StorageMimeFilterType::DEFAULT_BLOCKED,
        // 미디어 라이브러리는 공통 필터와 별도로 확장자와 실제 MIME이 모두 일치해야 한다.
        'media' => [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'jpe' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'bmp' => 'image/bmp',
            'tif' => 'image/tiff',
            'tiff' => 'image/tiff',
            'ico' => ['image/x-icon', 'image/vnd.microsoft.icon'],
            'mp3' => 'audio/mpeg',
            'wav' => ['audio/wav', 'audio/x-wav'],
            'ogg' => ['audio/ogg', 'application/ogg'],
            'flac' => ['audio/flac', 'audio/x-flac'],
            'm4a' => ['audio/mp4', 'audio/x-m4a'],
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
            'avi' => 'video/x-msvideo',
            'mpeg' => 'video/mpeg',
            'mpg' => 'video/mpeg',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'csv' => ['text/csv', 'text/plain'],
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'hwp' => ['application/x-hwp', 'application/haansofthwp'],
            'zip' => 'application/zip',
        ],
        'black' => [
            'pdf' => 'application/pdf',
            'mid' => 'audio/midi',
            'midi' => 'audio/midi',
            'mpga' => 'audio/mpeg',
            'mp2' => 'audio/mpeg',
            'mp3' => 'audio/mpeg',
            'aif' => 'audio/x-aiff',
            'aiff' => 'audio/x-aiff',
            'aifc' => 'audio/x-aiff',
            'ram' => 'audio/x-pn-realaudio',
            'rm' => 'audio/x-pn-realaudio',
            'rpm' => 'audio/x-pn-realaudio-plugin',
            'ra' => 'audio/x-realaudio',
            'rv' => 'video/vnd.rn-realvideo',
            'wav' => ['audio/wav', 'audio/x-wav'],
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'jpe' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            'tiff' => 'image/tiff',
            'tif' => 'image/tiff',
            'mpeg' => 'video/mpeg',
            'mpg' => 'video/mpeg',
            'mpe' => 'video/mpeg',
            'qt' => 'video/quicktime',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'movie' => 'video/x-sgi-movie',
            '3g2' => 'video/3gpp2',
            '3gp' => 'video/3gp',
            'mp4' => 'video/mp4',
            'm4a' => ['audio/mp4', 'audio/x-m4a'],
            'webm' => 'video/webm',
            'aac' => 'audio/x-acc',
            'm4u' => 'application/vnd.mpegurl',
            'wmv' => 'video/x-ms-wmv',
            'au' => 'audio/x-au',
            'ac3' => 'audio/ac3',
            'flac' => ['audio/flac', 'audio/x-flac'],
            'ogg' => ['audio/ogg', 'application/ogg'],
            'wma' => 'audio/x-ms-wma',
            'ico' => [
                'image/x-icon',
                'image/vnd.microsoft.icon',
            ],
            'js' => 'application/javascript',
        ],
        'white' => [
            'svg' => 'image/svg+xml',
            'hqx' => 'application/mac-binhex40',
            'cpt' => 'application/mac-compactpro',
            'csv' => 'text/x-comma-separated-values',
            'bin' => 'application/octet-stream',
            'dms' => 'application/octet-stream',
            'lha' => 'application/octet-stream',
            'lzh' => 'application/octet-stream',
            'exe' => 'application/octet-stream',
            'class' => 'application/octet-stream',
            'psd' => 'application/x-photoshop',
            'so' => 'application/octet-stream',
            'sea' => 'application/octet-stream',
            'dll' => 'application/octet-stream',
            'oda' => 'application/oda',
            'ai' => 'application/pdf',
            'eps' => 'application/postscript',
            'ps' => 'application/postscript',
            'smi' => 'application/smil',
            'smil' => 'application/smil',
            'mif' => 'application/vnd.mif',
            'xls' => 'application/vnd.ms-excel',
            'ppt' => 'application/powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'wbxml' => 'application/wbxml',
            'wmlc' => 'application/wmlc',
            'dcr' => 'application/x-director',
            'dir' => 'application/x-director',
            'dxr' => 'application/x-director',
            'dvi' => 'application/x-dvi',
            'gtar' => 'application/x-gtar',
            'gz' => 'application/x-gzip',
            'gzip' => 'application/x-gzip',
            'sit' => 'application/x-stuffit',
            'tar' => 'application/x-tar',
            'tgz' => 'application/x-tar',
            'z' => 'application/x-compress',
            'xhtml' => 'application/xhtml+xml',
            'xht' => 'application/xhtml+xml',
            'zip' => [
                'application/x-zip',
                'application/zip',
            ],
            'rar' => 'application/x-rar',
            'css' => 'text/css',
            'html' => 'text/html',
            'htm' => 'text/html',
            'txt' => 'text/plain',
            'text' => 'text/plain',
            'log' => 'text/plain',
            'rtx' => 'text/richtext',
            'rtf' => 'text/rtf',
            'xml' => 'application/xml',
            'xsl' => 'application/xml',
            'dmn' => 'application/octet-stream',
            'bpmn' => 'application/octet-stream',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'docm' => 'application/vnd.ms-word.template.macroEnabled.12',
            'dot' => 'application/msword',
            'dotx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'word' => 'application/msword',
            'xl' => 'application/excel',
            'eml' => 'message/rfc822',
            'json' => [
                'application/json',
                'application/octet-stream',
                'text/plain',
            ],
            'pem' => 'application/x-x509-user-cert',
            'p10' => 'application/x-pkcs10',
            'p12' => 'application/x-pkcs12',
            'p7a' => 'application/x-pkcs7-signature',
            'p7c' => 'application/pkcs7-mime',
            'p7m' => 'application/pkcs7-mime',
            'p7r' => 'application/x-pkcs7-certreqresp',
            'p7s' => 'application/pkcs7-signature',
            'crt' => 'application/x-x509-ca-cert',
            'crl' => 'application/pkix-crl',
            'der' => 'application/x-x509-ca-cert',
            'kdb' => 'application/octet-stream',
            'pgp' => 'application/pgp',
            'gpg' => 'application/gpg-keys',
            'sst' => 'application/octet-stream',
            'csr' => 'application/octet-stream',
            'rsa' => 'application/x-pkcs7',
            'cer' => 'application/pkix-cert',
            'm3u' => 'text/plain',
            'xspf' => 'application/xspf+xml',
            'vlc' => 'application/videolan',
            'kmz' => 'application/vnd.google-earth.kmz',
            'kml' => 'application/vnd.google-earth.kml+xml',
            'ics' => 'text/calendar',
            'zsh' => 'text/x-scriptzsh',
            '7zip' => 'application/x-7z-compressed',
            'cdr' => 'application/cdr',
            'jar' => 'application/java-archive',
            'tex' => 'application/x-tex',
            'latex' => 'application/x-latex',
            'odt' => 'application/vnd.oasis.opendocument.text',
            'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
            'odp' => 'application/vnd.oasis.opendocument.presentation',
            'odg' => 'application/vnd.oasis.opendocument.graphics',
            'odc' => 'application/vnd.oasis.opendocument.chart',
            'odf' => 'application/vnd.oasis.opendocument.formula',
            'odi' => 'application/vnd.oasis.opendocument.image',
            'odm' => 'application/vnd.oasis.opendocument.text-master',
            'odb' => 'application/vnd.oasis.opendocument.database',
            'ott' => 'application/vnd.oasis.opendocument.text-template',
            'hwp' => 'application/x-hwp',
        ],
    ],
];
