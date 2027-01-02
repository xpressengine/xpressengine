<?php

/**
 * This file defines install.php.
 *
 * @category    Resources
 * @package     Resources\Views\Install\Lang\En
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [
    'localeExpression' => 'English',
    'checkForInstall' => 'Check your server status for XE installation.',

    'systemCheck' => 'System check',
    'checkPHPVersion' => 'Check PHP version.',
    'checkDirPermission' => 'Check directory permission.',
    'checkPHPExtPDO' => 'PDO, (pdo_mysql or pdo_cubrid) PHP Extension is required.',
    'checkPHPExtCURL' => 'cURL PHP Extension is required.',
    'checkPHPExtFILEINFO' => 'FileInfo PHP Extension is required.',
    'checkPHPExtGD' => 'GD PHP Extension is required.',
    'checkPHPExtMBSTRING' => 'Mbstring PHP Extension is required.',
    'checkPHPExtOPENSSL' => 'OpenSSL PHP Extension is required.',
    'checkPHPExtZIP' => 'ZipArchive PHP Extension is required.',

    'terms' => 'Condition',
    'termsText' => '이 문서는 정보 제공의 목적으로만 제공됩니다. `엑스이허브(주)`는 이 문서에 수록된 정보의 완전성과
정확성을 검증하기 위해 노력하였으나, 발생할 수 있는 내용상의 오류가 있거나 누락되었을 수 있습니다.
이 문서의 사용이나 사용 결과에 따른 책임은 전적으로 사용자에게 있으며, `엑스이허브(주)`는 이에 대해
명시적 혹은 묵시적으로 어떠한 보증도 하지 않습니다.

관련 URL 정보를 포함하여 이 문서에서 언급한 특정 소프트웨어 상품이나 제품은 해당 소유자가 속한
현지 및 국내외 관련법을 따르며, 해당 법률을 준수하지 않음으로 인해 발생하는 모든 결과에 대한 책임은
전적으로 사용자 자신에게 있습니다.

`엑스이허브(주)`는 이 문서의 내용을 예고 없이 변경할 수 있습니다.',
    'termsReadAndAgree' => 'Yes, I read and agree.',
    'termsMustAgree' => 'You must be agree condition',

    'inputDBHost' => 'Input database host.',
    'inputDBPort' => 'Input database port.',
    'inputDBName' => 'Input database name.',
    'inputDBUser' => 'Input database user name.',
    'inputDBPassword' => 'Input database password.',
    'inputDBCharset' => 'Input database charset.',
    'directInput' => 'Direct Input',
    'inputDBPrefix' => 'Input database table prefix.',
    'inputAdminEmail' => 'Input email address.',
    'inputAdminID' => 'Input ID.',
    'inputAdminName' => 'Input the name for display.',
    'inputAdminPassword' => 'Input password.',
    'reInputAdminPassword' => 'Input password again.',

    'database' => 'Database Engine',
    'driver' => 'Database Engine',
    'driverTooltip' => '',
    'host' => 'Host Address',
    'hostTooltip' => '',
    'port' => 'Port Number',
    'portTooltip' => '',
    'installToken' => 'Installation token',
    'installTokenHelp' => 'Run openssl rand -hex 32 on the server, set XE_INSTALL_TOKEN in .env to the output and enter it here. Remove it after installation.',
    'databaseName' => 'Database Name',
    'databaseNameTooltip' => '',
    'databaseUserName' => 'Database Account',
    'databaseUserNameTooltip' => '',
    'databasePassword' => 'Database Password',
    'databasePasswordTooltip' => '',
    'databaseCharset' => 'Character Set',
    'databaseCharsetTooltip' => '',
    'tablePrefix' => 'Table Prefix',
    'tablePrefixTooltip' => '',
    'connectionTest' => 'Test Connectivity',
    'connectionTestTooltip' => '',
    'websiteInfo' => 'Service Configuration',
    'siteAddress' => 'Service Endpoint URL',
    'siteAddressTooltip' => '',
    'timeZone' => 'System Time Zone',
    'timeZoneTooltip' => '',
    'administrator' => 'Superuser Account',
    'email' => 'Email Address',
    'emailTooltip' => '',
    'id' => 'Superuser ID',
    'idTooltip' => '',
    'nickname' => 'Display Name',
    'nicknameTooltip' => '',
    'adminPassword' => 'Superuser Password',
    'adminPasswordTooltip' => '',
    'passwordCheck' => 'Confirm Password',
    'passwordCheckTooltip' => '',
    'testConnection' => 'Test Connection',
    'testingConnection' => 'Testing...',
    'start' => 'START',
    'next' => 'NEXT',
    'testDatabase' => 'Test database connection',
];
