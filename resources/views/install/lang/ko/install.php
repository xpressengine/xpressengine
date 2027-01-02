<?php

/**
 * This file defines install.php.
 *
 * @category    Resources
 * @package     Resources\Views\Install\Lang\Ko
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [
    'localeExpression' => '한국어',
    'checkForInstall' => 'XE 설치를 위해 현재 서버의 상태를 체크합니다.',

    'systemCheck' => '시스템 검사',
    'checkPHPVersion' => 'PHP 버전을 체크합니다.',
    'checkDirPermission' => '디렉토리 사용 권한을 체크합니다.',
    'checkPHPExtPDO' => 'PDO, (pdo_mysql 또는 pdo_cubrid) PHP 확장 기능이 필요합니다.',
    'checkPHPExtCURL' => 'cURL PHP 확장 기능이 필요합니다.',
    'checkPHPExtFILEINFO' => 'FileInfo PHP 확장 기능이 필요합니다.',
    'checkPHPExtGD' => 'GD PHP 확장 기능이 필요합니다.',
    'checkPHPExtMBSTRING' => 'Mbstring PHP 확장 기능이 필요합니다.',
    'checkPHPExtOPENSSL' => 'OpenSSL PHP 확장 기능이 필요합니다.',
    'checkPHPExtZIP' => 'ZipArchive PHP 확장 기능이 필요합니다.',

    'terms' => '약관 동의',
    'termsText' => '이 문서는 정보 제공의 목적으로만 제공됩니다. `엑스이허브(주)`는 이 문서에 수록된 정보의 완전성과
정확성을 검증하기 위해 노력하였으나, 발생할 수 있는 내용상의 오류가 있거나 누락되었을 수 있습니다.
이 문서의 사용이나 사용 결과에 따른 책임은 전적으로 사용자에게 있으며, `엑스이허브(주)`는 이에 대해
명시적 혹은 묵시적으로 어떠한 보증도 하지 않습니다.

관련 URL 정보를 포함하여 이 문서에서 언급한 특정 소프트웨어 상품이나 제품은 해당 소유자가 속한
현지 및 국내외 관련법을 따르며, 해당 법률을 준수하지 않음으로 인해 발생하는 모든 결과에 대한 책임은
전적으로 사용자 자신에게 있습니다.

`엑스이허브(주)`는 이 문서의 내용을 예고 없이 변경할 수 있습니다.',
    'termsReadAndAgree' => '이용 약관을 모두 읽었으며, 이에 동의합니다.',
    'termsMustAgree' => '약관에 동의 하셔야 합니다.',

    'inputDBHost' => '데이터베이스 Host를 입력하세요.',
    'inputDBPort' => '데이터베이스 Port를 입력하세요.',
    'inputDBName' => '데이터베이스 명을 입력하세요.',
    'inputDBUser' => 'User 명을 입력하세요.',
    'inputDBPassword' => '비밀번호를 입력하세요.',
    'inputDBCharset' => '데이터베이스 Charset을 입력하세요.',
    'directInput' => '직접 입력',
    'inputDBPrefix' => '테이블 접두어를 입력하세요.',
    'inputAdminEmail' => '이메일을 입력하세요.',
    'inputAdminID' => '아이디를 입력하세요.',
    'inputAdminName' => '화면에 표시될 이름을 입력하세요.',
    'inputAdminPassword' => '비밀번호를 입력하세요.',
    'reInputAdminPassword' => '비밀번호를 재입력하세요.',

    'database' => '데이터베이스 엔진 설정',
    'driver' => '데이터베이스 엔진',
    'driverTooltip' => 'Database Engine',
    'host' => '호스트 주소',
    'hostTooltip' => 'Host Address',
    'port' => '포트 번호',
    'portTooltip' => 'Port Number',
    'installToken' => '설치 인증 토큰',
    'installTokenHelp' => '서버에서 openssl rand -hex 32를 실행한 뒤 출력값을 .env의 XE_INSTALL_TOKEN에 설정하고 여기에 입력하세요. 설치 후에는 설정을 삭제하세요.',
    'databaseName' => '데이터베이스 이름',
    'databaseNameTooltip' => 'Database Name',
    'databaseUserName' => '데이터베이스 계정',
    'databaseUserNameTooltip' => 'Database Account',
    'databasePassword' => '데이터베이스 비밀번호',
    'databasePasswordTooltip' => 'Database Password',
    'databaseCharset' => '문자 인코딩',
    'databaseCharsetTooltip' => 'Character Set',
    'tablePrefix' => '테이블 접두사',
    'tablePrefixTooltip' => 'Table Prefix',
    'connectionTest' => '연결 검증',
    'connectionTestTooltip' => 'Test Connectivity',
    'websiteInfo' => '서비스 환경 설정',
    'siteAddress' => '서비스 엔드포인트 URL',
    'siteAddressTooltip' => 'Service Endpoint URL',
    'timeZone' => '시스템 시간대',
    'timeZoneTooltip' => 'System Time Zone',
    'administrator' => '최고 관리자 계정 설정',
    'email' => '이메일 주소',
    'emailTooltip' => 'Email Address',
    'id' => '최고 관리자 ID',
    'idTooltip' => 'Superuser ID',
    'nickname' => '표시 이름',
    'nicknameTooltip' => 'Display Name',
    'adminPassword' => '최고 관리자 비밀번호',
    'adminPasswordTooltip' => 'Superuser Password',
    'passwordCheck' => '비밀번호 확인',
    'passwordCheckTooltip' => 'Confirm Password',
    'testConnection' => '연결 테스트 확인',
    'testingConnection' => '연결 검증 중...',
    'start' => '설치 시작하기',
    'next' => '다음으로',
    'testDatabase' => '데이터베이스 연결 확인',
];
