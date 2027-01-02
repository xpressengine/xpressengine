<?php

/**
 * This file defines common.php.
 *
 * @category    Resources
 * @package     Resources\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [
    'welcome' => [
        'ko' => '환영합니다.',
        'en' => 'Welcome.',
    ],
    'starRating' => [
        'ko' => '별점',
        'en' => 'Star rating',
    ],
    'siteGroupMembers' => [
        'ko' => '이 사이트 그룹에 속한 회원',
        'en' => 'Members belonging to this site’s groups',
    ],
    'excludeUserOrGroup' => [
        'ko' => '사용자 또는 그룹 제외',
        'en' => 'Exclude users or groups',
    ],
    'explainExcludeUserOrGroup' => [
        'ko' => '제외할 사용자 또는 그룹을 입력하세요.',
        'en' => 'Enter users or groups to exclude.',
    ],
    'attachFile' => [
        'ko' => '첨부하기',
        'en' => 'Attach',
    ],
    'changeFile' => [
        'ko' => '변경하기',
        'en' => 'Change',
    ],
    'protectedDynamicField' => [
        'ko' => '보호된 Dynamic Field는 수정하거나 삭제할 수 없습니다.',
        'en' => 'Protected Dynamic Field cannot be modified or deleted.',
    ],
    'certify_key' => [
        'ko' => '인증키',
        'en' => 'Verification key',
    ],
    'toggleMenuItemActivationLabel' => [
        'ko' => ':item 활성화',
        'en' => 'Enable :item',
    ],
    'toggleMenuItemMoveUpLabel' => [
        'ko' => ':item 위로 이동',
        'en' => 'Move :item up',
    ],
    'toggleMenuItemMoveDownLabel' => [
        'ko' => ':item 아래로 이동',
        'en' => 'Move :item down',
    ],
    'installingPluginFail' => [
        'ko' => '플러그인 설치에 실패했습니다.',
        'en' => 'Plugin installation failed.',
    ],
    'installErrorTitle' => [
        'ko' => '플러그인 설치에 실패했습니다',
        'en' => 'Plugin installation failed',
    ],
    'installErrorHint' => [
        'ko' => '원인을 확인하고 아래 조치 후 다시 시도해 주세요.',
        'en' => 'Review the cause below and try again after applying the suggested action.',
    ],
    'installErrorTopLineLabel' => [
        'ko' => '오류 메시지',
        'en' => 'Error message',
    ],
    'installErrorLogLabel' => [
        'ko' => '전체 로그 보기',
        'en' => 'View full log',
    ],
    'installErrorLogHide' => [
        'ko' => '로그 접기',
        'en' => 'Hide log',
    ],
    'installErrorActionBack' => [
        'ko' => '설치 페이지로 돌아가기',
        'en' => 'Back to install page',
    ],
    'installErrorActionRetry' => [
        'ko' => '다시 시도',
        'en' => 'Retry',
    ],
    'installErrorDoctorHeading' => [
        'ko' => '환경 점검 결과',
        'en' => 'Environment diagnostics',
    ],
    'errorTitleComposerDep' => [
        'ko' => '플러그인 의존성 충돌',
        'en' => 'Plugin dependency conflict',
    ],
    'errorTitleComposerNetwork' => [
        'ko' => '저장소 연결 실패',
        'en' => 'Repository connection failed',
    ],
    'errorTitleComposerAuth' => [
        'ko' => '저장소 인증 실패',
        'en' => 'Repository authentication failed',
    ],
    'errorTitlePhpVersion' => [
        'ko' => 'PHP 버전 호환 안됨',
        'en' => 'PHP version incompatible',
    ],
    'errorTitlePhpExtension' => [
        'ko' => 'PHP 확장 모듈 누락',
        'en' => 'Required PHP extension missing',
    ],
    'errorTitleDisk' => [
        'ko' => '디스크 용량 부족',
        'en' => 'Not enough disk space',
    ],
    'errorTitlePermission' => [
        'ko' => '파일/디렉터리 권한 부족',
        'en' => 'Insufficient file or directory permission',
    ],
    'errorTitlePreflight' => [
        'ko' => '사전 환경 점검 실패',
        'en' => 'Preflight environment check failed',
    ],
    'errorTitleTimeout' => [
        'ko' => '작업 시간 초과',
        'en' => 'Operation timed out',
    ],
    'errorTitleUnknown' => [
        'ko' => '알 수 없는 오류',
        'en' => 'Unknown error',
    ],
    'errorDescComposerDep' => [
        'ko' => '플러그인이 요구하는 PHP 버전, 확장 모듈, 또는 다른 패키지 버전이 현재 환경과 맞지 않습니다.',
        'en' => 'The plugin requires a different PHP version, extension, or package version than this site provides.',
    ],
    'errorDescComposerNetwork' => [
        'ko' => '스토어 또는 패키지 저장소에 연결할 수 없습니다. 네트워크 상태와 방화벽 설정을 확인해 주세요.',
        'en' => 'The store or package repository is unreachable. Please check your network and firewall configuration.',
    ],
    'errorDescComposerAuth' => [
        'ko' => '패키지 저장소 인증에 실패했습니다.',
        'en' => 'Package repository authentication failed.',
    ],
    'errorDescPhpVersion' => [
        'ko' => '플러그인이 요구하는 PHP 버전과 현재 서버의 PHP 버전이 다릅니다.',
        'en' => 'The PHP version required by the plugin does not match the server PHP version.',
    ],
    'errorDescPhpExtension' => [
        'ko' => '플러그인이 필요로 하는 PHP 확장이 설치되어 있지 않습니다.',
        'en' => 'A PHP extension required by the plugin is not installed on this server.',
    ],
    'errorDescDisk' => [
        'ko' => '디스크 여유 공간이 부족하여 패키지를 내려받거나 설치할 수 없습니다.',
        'en' => 'There is not enough free disk space to download or install the package.',
    ],
    'errorDescPermission' => [
        'ko' => '플러그인 파일을 저장할 디렉터리에 쓰기 권한이 없습니다.',
        'en' => 'The web server cannot write to a directory required to install the plugin.',
    ],
    'errorDescPreflight' => [
        'ko' => '설치를 시작하기 전 환경 점검에서 문제가 발견되어 작업을 중단했습니다.',
        'en' => 'The pre-installation environment check reported an issue and aborted the operation.',
    ],
    'errorDescTimeout' => [
        'ko' => '작업이 설정된 제한 시간을 초과했습니다. 프로세스 종료 여부를 먼저 확인하세요.',
        'en' => 'The operation exceeded its time limit. Confirm process termination before recovery.',
    ],
    'errorDescUnknown' => [
        'ko' => '오류 원인을 자동으로 분류하지 못했습니다. 마스킹된 로그를 확인하세요.',
        'en' => 'The failure could not be classified. Inspect the masked log.',
    ],
    'errorRecComposerDep' => [
        'ko' => '다른 버전의 플러그인을 선택하거나, 플러그인 제작자가 호환 버전을 업데이트할 때까지 기다려 주세요.',
        'en' => 'Choose a different version of the plugin, or wait for the author to publish a compatible release.',
    ],
    'errorRecComposerNetwork' => [
        'ko' => '잠시 후 다시 시도하거나, 서버의 outbound HTTPS(443) 접근과 DNS 설정을 확인해 주세요.',
        'en' => 'Retry after a moment, or verify outbound HTTPS (port 443) access and DNS resolution from the server.',
    ],
    'errorRecComposerAuth' => [
        'ko' => '관리자 페이지 > 플러그인 설정의 사이트 토큰 값이 스토어 계정과 일치하는지 확인해 주세요.',
        'en' => 'Check that the site token under Admin > Plugin settings matches the token on your store account.',
    ],
    'errorRecPhpVersion' => [
        'ko' => '호스팅 환경의 PHP 버전을 플러그인이 요구하는 버전으로 조정하거나, 호환되는 플러그인을 선택해 주세요.',
        'en' => 'Update the server PHP version to the version required by the plugin, or pick a compatible plugin.',
    ],
    'errorRecPhpExtension' => [
        'ko' => '호스팅 관리자/서버 관리자에게 누락된 PHP 확장 모듈 설치를 요청해 주세요.',
        'en' => 'Ask your hosting provider or server administrator to install the missing PHP extension.',
    ],
    'errorRecDisk' => [
        'ko' => '불필요한 파일을 정리해 디스크 여유 공간을 확보한 뒤 다시 시도해 주세요.',
        'en' => 'Free up additional disk space and try again.',
    ],
    'errorRecPermission' => [
        'ko' => 'storage, bootstrap/cache, vendor 디렉터리의 소유권과 권한을 확인한 뒤 다시 시도해 주세요.',
        'en' => 'Verify the ownership and permission of the storage, bootstrap/cache, and vendor directories, then try again.',
    ],
    'errorRecPreflight' => [
        'ko' => '아래 환경 점검 결과를 모두 해결한 뒤 다시 시도해 주세요.',
        'en' => 'Resolve every environment diagnostic below and try again.',
    ],
    'errorRecTimeout' => [
        'ko' => '프로세스가 종료되었는지 확인한 뒤 복구와 재시도를 별도로 진행하세요.',
        'en' => 'Confirm the process has ended; recovery and retry are separate actions.',
    ],
    'errorRecUnknown' => [
        'ko' => '마스킹된 로그를 첨부해 관리자에게 문의하세요.',
        'en' => 'Share the masked log with the site administrator.',
    ],
    'sortPopular' => [
        'ko' => '인기순',
        'en' => 'Popular',
    ],
    'sortUpdated' => [
        'ko' => '업데이트순',
        'en' => 'Recently updated',
    ],
    'sortLatest' => [
        'ko' => '최신순',
        'en' => 'Latest',
    ],
    'sortPriceAsc' => [
        'ko' => '낮은 가격순',
        'en' => 'Price: Low to high',
    ],
    'sortPriceDesc' => [
        'ko' => '높은 가격순',
        'en' => 'Price: High to low',
    ],
    'failToLoadStorePlugins' => [
        'ko' => '스토어 플러그인 목록을 불러오지 못했습니다. 잠시 후 다시 시도해 주세요.',
        'en' => 'Failed to load the store plugin list. Please try again later.',
    ],
    'noSearchResults' => [
        'ko' => '검색 결과가 없습니다.',
        'en' => 'No search results found.',
    ],
    'retry' => [
        'ko' => '다시 시도',
        'en' => 'Retry',
    ],
    'downloads' => [
        'ko' => '다운로드 수',
        'en' => 'Downloads',
    ],
    'paginationLabel' => [
        'ko' => '페이지 탐색',
        'en' => 'Pagination Navigation',
    ],
    'captchaSettings' => [
        'ko' => '캡차 설정',
        'en' => 'CAPTCHA settings',
    ],
    'captchaSettingsDescription' => [
        'ko' => '회원가입과 로그인에서 사용할 CAPTCHA 드라이버와 인증 정보를 설정합니다.',
        'en' => 'Configure CAPTCHA drivers and credentials used for sign-up and login.',
    ],
    'captchaDefaultDriver' => [
        'ko' => '기본 캡차 드라이버',
        'en' => 'Default CAPTCHA driver',
    ],
    'captchaDisabledHint' => [
        'ko' => '사용 안 함을 선택해도 인증 키는 유지됩니다. 로그인이나 게시판에서 캡차를 필수로 설정했다면 해당 기능에서 먼저 해제하세요.',
        'en' => 'Disabling the default keeps your credentials. Turn off required CAPTCHA for login and boards first.',
    ],
    'captchaDefaultDriverDescription' => [
        'ko' => 'CAPTCHA UI와 검증에서 기본으로 사용할 드라이버를 선택합니다.',
        'en' => 'Select the default driver used for CAPTCHA rendering and verification.',
    ],
    'captchaGoogleSiteKeyPlaceholder' => [
        'ko' => 'Google reCAPTCHA Site Key',
        'en' => 'Google reCAPTCHA site key',
    ],
    'captchaGoogleSecretKeyPlaceholder' => [
        'ko' => 'Google reCAPTCHA Secret Key',
        'en' => 'Google reCAPTCHA secret key',
    ],
    'captchaSecretDescription' => [
        'ko' => 'Secret 값은 다시 표시하지 않습니다. 비워 두면 기존 설정을 유지합니다.',
        'en' => 'Secret values are not displayed again. Leave blank to keep the existing setting.',
    ],
    'configured' => [
        'ko' => '설정됨',
        'en' => 'Configured',
    ],
    'menuItemUrlRequired' => [
        'ko' => 'URL을 입력하세요.',
        'en' => 'Enter a URL.',
    ],
    'menuItemTitleRequired' => [
        'ko' => '타이틀을 입력하세요.',
        'en' => 'Enter a title.',
    ],
    'unableDeleteProtectedDynamicField' => [
        'ko' => '삭제방지가 설정된 항목(:label)은 삭제할 수 없습니다. 설정에서 삭제방지를 해제한 뒤 다시 시도하세요.',
        'en' => 'The item (:label) is protected from deletion. Turn off deletion protection in its settings and try again.',
    ],
    'home' => [
        'ko' => '홈',
        'en' => 'Home',
    ],
    'yes' => [
        'ko' => '예',
        'en' => 'Yes',
    ],
    'no' => [
        'ko' => '아니오',
        'en' => 'No',
    ],
    'use' => [
        'ko' => '사용',
        'en' => 'Use',
    ],
    'disuse' => [
        'ko' => '사용 안함',
        'en' => 'Not in Use',
    ],
    'inUsed' => [
        'ko' => '사용중',
        'en' => 'In Used',
    ],
    'notInUsed' => [
        'ko' => '사용안함',
        'en' => 'Not in Used',
    ],
    'config' => [
        'ko' => '설정',
        'en' => 'Config',
    ],
    'setup' => [
        'ko' => '설정',
        'en' => 'Setup',
    ],
    'settings' => [
        'ko' => '설정',
        'en' => 'Settings',
    ],
    'additionalSetup' => [
        'ko' => '추가 설정',
        'en' => 'Additional Setup',
    ],
    'detail' => [
        'ko' => '상세',
        'en' => 'Detail',
    ],
    'option' => [
        'ko' => '옵션',
        'en' => 'Option',
    ],
    'delete' => [
        'ko' => '삭제',
        'en' => 'Delete',
    ],
    'update' => [
        'ko' => '수정',
        'en' => 'Update',
    ],
    'edit' => [
        'ko' => '편집',
        'en' => 'Edit',
    ],
    'help' => [
        'ko' => '도움말',
        'en' => 'Help',
    ],
    'write' => [
        'ko' => '쓰기',
        'en' => 'Write',
    ],
    'submit' => [
        'ko' => '등록',
        'en' => 'Submit',
    ],
    'registration' => [
        'ko' => '등록',
        'en' => 'Registration',
    ],
    'restore' => [
        'ko' => '복원',
        'en' => 'Restore',
    ],
    'destroy' => [
        'ko' => '삭제',
        'en' => 'Destroy',
    ],
    'guest' => [
        'ko' => '비회원',
        'en' => 'Guest',
    ],
    'user' => [
        'ko' => '회원',
        'en' => 'User',
    ],
    'userGroup' => [
        'ko' => '회원 그룹',
        'en' => 'User group',
    ],
    'group' => [
        'ko' => '그룹',
        'en' => 'Group',
    ],
    'addNewUser' => [
        'ko' => '새 회원 추가',
        'en' => 'Add new user',
    ],
    'groupName' => [
        'ko' => '그룹명',
        'en' => 'Group name',
    ],
    'addNewGroup' => [
        'ko' => '새 그룹 추가',
        'en' => 'Add new group',
    ],
    'groupEdit' => [
        'ko' => '그룹 수정',
        'en' => 'Group edit',
    ],
    'groupManagement' => [
        'ko' => '그룹 관리',
        'en' => 'Group management',
    ],
    'groupManagementSummary' => [
        'ko' => ':count 개의 그룹이 존재합니다.',
        'en' => 'There is :count groups.',
    ],
    'groupUserCount' => [
        'ko' => '그룹 회원 수',
        'en' => 'Group user count',
    ],
    'defaultGroupHasChanged' => [
        'ko' => '기본 가입 그룹이 변경되었습니다.',
        'en' => 'The default group has changed.',
    ],
    'defaultGroup' => [
        'ko' => '기본 그룹',
        'en' => 'Default group',
    ],
    'comment' => [
        'ko' => '댓글',
        'en' => 'Comment',
    ],
    'addComment' => [
        'ko' => '댓글 등록',
        'en' => 'Add Comment',
    ],
    'reply' => [
        'ko' => '덧글',
        'en' => 'Reply',
    ],
    'view' => [
        'ko' => '보기',
        'en' => 'View',
    ],
    'inquiry' => [
        'ko' => '조회',
        'en' => 'Inquiry',
    ],
    'all' => [
        'ko' => '전체',
        'en' => 'All',
    ],
    'viewAll' => [
        'ko' => '전체 보기',
        'en' => 'View All',
    ],
    'list' => [
        'ko' => '목록',
        'en' => 'List',
    ],
    'prev' => [
        'ko' => '이전',
        'en' => 'Prev',
    ],
    'next' => [
        'ko' => '다음',
        'en' => 'Next',
    ],
    'insert' => [
        'ko' => '추가',
        'en' => 'Insert',
    ],
    'add' => [
        'ko' => '추가',
        'en' => 'Add',
    ],
    'save' => [
        'ko' => '저장',
        'en' => 'Save',
    ],
    'saved' => [
        'ko' => '저장했습니다',
        'en' => 'Saved',
    ],
    'failed' => [
        'ko' => '실패했습니다',
        'en' => 'Failed',
    ],
    'success' => [
        'ko' => '성공',
        'en' => 'Success',
    ],
    'fail' => [
        'ko' => '실패',
        'en' => 'Fail',
    ],
    'inProgress' => [
        'ko' => '진행중',
        'en' => 'In progress',
    ],
    'timeoutExceeded' => [
        'ko' => '제한 시간 초과',
        'en' => 'Timeout exceeded',
    ],
    'modify' => [
        'ko' => '수정',
        'en' => 'Modify',
    ],
    'register' => [
        'ko' => '등록',
        'en' => 'Register',
    ],
    'applyModified' => [
        'ko' => '변경내용 저장',
        'en' => 'Apply',
    ],
    'upload' => [
        'ko' => '업로드',
        'en' => 'Upload',
    ],
    'load' => [
        'ko' => '불러오기',
        'en' => 'Load',
    ],
    'input' => [
        'ko' => '입력',
        'en' => 'Input',
    ],
    'search' => [
        'ko' => '검색',
        'en' => 'Search',
    ],
    'find' => [
        'ko' => '찾기',
        'en' => 'Find',
    ],
    'replace' => [
        'ko' => '바꾸기',
        'en' => 'Replace',
    ],
    'confirm' => [
        'ko' => '확인',
        'en' => 'Confirm',
    ],
    'cancel' => [
        'ko' => '취소',
        'en' => 'Cancel',
    ],
    'check' => [
        'ko' => '확인',
        'en' => 'Check',
    ],
    'done' => [
        'ko' => '완료',
        'en' => 'Done',
    ],
    'back' => [
        'ko' => '돌아가기',
        'en' => 'Go Back',
    ],
    'recommend' => [
        'ko' => '추천',
        'en' => 'Recommend',
    ],
    'discommend' => [
        'ko' => '비추천',
        'en' => 'Discommend',
    ],
    'assent' => [
        'ko' => '찬성',
        'en' => 'Recommend',
    ],
    'dissent' => [
        'ko' => '반대',
        'en' => 'Dissent',
    ],
    'claim' => [
        'ko' => '신고',
        'en' => 'Claim',
    ],
    'cancelClaim' => [
        'ko' => '신고 취소',
        'en' => 'Cancel Claim',
    ],
    'ClaimList' => [
        'ko' => '신고 목록',
        'en' => 'Claim List',
    ],
    'copy' => [
        'ko' => '복사',
        'en' => 'Copy',
    ],
    'move' => [
        'ko' => '이동',
        'en' => 'Move',
    ],
    'moveUp' => [
        'ko' => '위로',
        'en' => 'Up',
    ],
    'moveDown' => [
        'ko' => '아래로',
        'en' => 'Down',
    ],
    'moveLeft' => [
        'ko' => '왼쪽으로',
        'en' => 'to Left',
    ],
    'moveRight' => [
        'ko' => '오른쪽으로',
        'en' => 'to Right',
    ],
    'trash' => [
        'ko' => '휴지통',
        'en' => 'Trash can',
    ],
    'indent' => [
        'ko' => '들여쓰기',
        'en' => 'Indent',
    ],
    'outdent' => [
        'ko' => '내어쓰기',
        'en' => 'Outdent',
    ],
    'removeIndent' => [
        'ko' => '내어쓰기',
        'en' => 'Remove Indent',
    ],
    'management' => [
        'ko' => '관리',
        'en' => 'Manage',
    ],
    'manage' => [
        'ko' => '관리',
        'en' => 'Manage',
    ],
    'create' => [
        'ko' => '생성',
        'en' => 'Create',
    ],
    'select' => [
        'ko' => '선택',
        'en' => 'Select',
    ],
    'selectAll' => [
        'ko' => '전체 선택',
        'en' => 'Select All',
    ],
    'deselect' => [
        'ko' => '선택 해제',
        'en' => 'Deselect',
    ],
    'deselectAll' => [
        'ko' => '전체 선택 해제',
        'en' => 'Deselect All',
    ],
    'selected' => [
        'ko' => '선택 됨',
        'en' => 'Selected',
    ],
    'reverseSelect' => [
        'ko' => '선택 반전',
        'en' => 'Reverse Select',
    ],
    'deleteSelected' => [
        'ko' => '선택 삭제',
        'en' => 'Delete Selected Items',
    ],
    'closeAll' => [
        'ko' => '모두 닫기',
        'en' => 'Close All',
    ],
    'openAll' => [
        'ko' => '모두 열기',
        'en' => 'Open All',
    ],
    'reload' => [
        'ko' => '다시 읽기',
        'en' => 'Reload',
    ],
    'close' => [
        'ko' => '닫기',
        'en' => 'Close',
    ],
    'open' => [
        'ko' => '열기',
        'en' => 'Open',
    ],
    'apply' => [
        'ko' => '적용',
        'en' => 'Apply',
    ],
    'selectDate' => [
        'ko' => '날짜 선택',
        'en' => 'Select Date',
    ],
    'send' => [
        'ko' => '발송 ',
        'en' => 'Send',
    ],
    'print' => [
        'ko' => '인쇄 ',
        'en' => 'Print',
    ],
    'scrap' => [
        'ko' => '스크랩 ',
        'en' => 'Scrap',
    ],
    'preview' => [
        'ko' => '미리보기 ',
        'en' => 'Preview',
    ],
    'reset' => [
        'ko' => '초기화 ',
        'en' => 'Reset',
    ],
    'publish' => [
        'ko' => '발행',
        'en' => 'Publish',
    ],
    'recreateCache' => [
        'ko' => '캐시 재생성 ',
        'en' => 'Re-create Cache',
    ],
    'wasRecreateCache' => [
        'ko' => '캐시가 재생성 되었습니다.',
        'en' => 'Was re-created cache',
    ],
    'layout' => [
        'ko' => '레이아웃',
        'en' => 'Layout',
    ],
    'layoutSetup' => [
        'ko' => '레이아웃 설정',
        'en' => 'Layout Setup',
    ],
    'layoutEdit' => [
        'ko' => '레이아웃 편집',
        'en' => 'Layout Edit',
    ],
    'searchByIpAddress' => [
        'ko' => 'IP 주소로 검색',
        'en' => 'Search by IP Address',
    ],
    'passCurrentStep' => [
        'ko' => '이 단계를 생략',
        'en' => 'Pass Current Step',
    ],
    'enable' => [
        'ko' => '가능',
        'en' => 'Enable',
    ],
    'disable' => [
        'ko' => '불가능',
        'en' => 'Disable',
    ],
    'agree' => [
        'ko' => '동의',
        'en' => 'Agree',
    ],
    'disagree' => [
        'ko' => '동의 안함',
        'en' => 'Disagree',
    ],
    'favorite' => [
        'ko' => '즐겨찾기',
        'en' => 'Favorite',
    ],
    'default' => [
        'ko' => '기본',
        'en' => 'Default',
    ],
    'menu' => [
        'ko' => '메뉴',
        'en' => 'Menu',
    ],
    'no.' => [
        'ko' => '번호',
        'en' => 'No.',
    ],
    'notice' => [
        'ko' => '공지',
        'en' => 'Notice',
    ],
    'secret' => [
        'ko' => '비밀',
        'en' => 'Secret',
    ],
    'category' => [
        'ko' => '카테고리',
        'en' => 'Category',
    ],
    'categoryModifyDescription' => [
        'ko' => ':name 을(를) 수정합니다.',
        'en' => 'Modify the :name.',
    ],
    'createCategoryGroup' => [
        'ko' => '카테고리 그룹 생성',
        'en' => 'Create category group',
    ],
    'categoryManagement' => [
        'ko' => '카테고리 관리',
        'en' => 'Category management',
    ],
    'noneCategory' => [
        'ko' => '카테고리 없음',
        'en' => 'None category',
    ],
    'imageNotFound' => [
        'ko' => '이미지 없음',
        'en' => 'ImageNotFound',
    ],
    'document' => [
        'ko' => '문서',
        'en' => 'Document',
    ],
    'userId' => [
        'ko' => '회원 아이디',
        'en' => 'User ID',
    ],
    'loginId' => [
        'ko' => '아이디',
        'en' => 'Login ID',
    ],
    'email' => [
        'ko' => '이메일',
        'en' => 'Email',
    ],
    'writer' => [
        'ko' => '글쓴이',
        'en' => 'Writer',
    ],
    'author' => [
        'ko' => '작성자',
        'en' => 'Author',
    ],
    'displayName' => [
        'ko' => '이름',
        'en' => 'Name',
    ],
    'birthday' => [
        'ko' => '생일',
        'en' => 'Birthday',
    ],
    'password' => [
        'ko' => '비밀번호',
        'en' => 'Password',
    ],
    'passwordConfirm' => [
        'ko' => '비밀번호 확인',
        'en' => 'Password Confirm',
    ],
    'summary' => [
        'ko' => '요약',
        'en' => 'Summary',
    ],
    'newPassword' => [
        'ko' => '새 비밀번호',
        'en' => 'New Password',
    ],
    'newPasswordConfirm' => [
        'ko' => '새 비밀번호 확인',
        'en' => 'New Password Confirm',
    ],
    'enterPasswordConfirmation' => [
        'ko' => '비밀번호 확인을 입력하세요.',
        'en' => 'Please enter password confirmation.',
    ],
    'identification' => [
        'ko' => '신원 확인',
        'en' => 'Identification',
    ],
    'enterYourPassword' => [
        'ko' => '작성할 때 등록 된 비밀번호를 입력합니다.',
        'en' => 'Enter the registered password when you want to create.',
    ],
    'adminId' => [
        'ko' => '관리자 ID',
        'en' => 'Admin ID',
    ],
    'adminEmail' => [
        'ko' => '관리자 Email',
        'en' => 'Admin Email',
    ],
    'browserTitle' => [
        'ko' => '브라우저 제목',
        'en' => 'Browser Title',
    ],
    'browserSubTitle' => [
        'ko' => '브라우저 부제목',
        'en' => 'Browser Sub Title',
    ],
    'inputBrowserTitle' => [
        'ko' => '브라우저 제목으로 사용될 문구를 입력하세요',
        'en' => 'Input browser title.',
    ],
    'metaTag' => [
        'ko' => '메타태그',
        'en' => 'Meta Tag',
    ],
    'inputSiteKeyword' => [
        'ko' => '사이트 키워드를 입력하세요',
        'en' => 'Input site keyword',
    ],
    'inputSiteDescription' => [
        'ko' => '사이트 설명을 입력하세요',
        'en' => 'Input site description',
    ],
    'title' => [
        'ko' => '제목',
        'en' => 'Title',
    ],
    'subTitle' => [
        'ko' => '부제목',
        'en' => 'Sub title',
    ],
    'newTitle' => [
        'ko' => '새 제목',
        'en' => 'New Title',
    ],
    'noTitle' => [
        'ko' => '제목 없음',
        'en' => 'No Title',
    ],
    'topic' => [
        'ko' => '주제',
        'en' => 'Topic',
    ],
    'content' => [
        'ko' => '내용',
        'en' => 'Content',
    ],
    'description' => [
        'ko' => '설명',
        'en' => 'Description',
    ],
    'tag' => [
        'ko' => '태그',
        'en' => 'Tag',
    ],
    'allow' => [
        'ko' => '허용',
        'en' => 'Allow',
    ],
    'deny' => [
        'ko' => '거절',
        'en' => 'Deny',
    ],
    'approve' => [
        'ko' => '승인',
        'en' => 'Approve',
    ],
    'permitted' => [
        'ko' => '승인됨',
        'en' => 'Permitted',
    ],
    'rejected' => [
        'ko' => '거절됨',
        'en' => 'Rejected',
    ],
    'enableComment' => [
        'ko' => '댓글 허용',
        'en' => 'Enable Comment',
    ],
    'disableComment' => [
        'ko' => '댓글 잠금',
        'en' => 'Disable Comment',
    ],
    'attachment' => [
        'ko' => '파일',
        'en' => 'Attachment',
    ],
    'attachmentFile' => [
        'ko' => '첨부 파일',
        'en' => 'Attachment File',
    ],
    'permission' => [
        'ko' => '권한',
        'en' => 'Permission',
    ],
    'target' => [
        'ko' => '대상',
        'en' => 'Target',
    ],
    'total' => [
        'ko' => '전체',
        'en' => 'Total',
    ],
    'totalCount' => [
        'ko' => '총 수',
        'en' => 'Total Count',
    ],
    'ipAddress' => [
        'ko' => 'IP 주소',
        'en' => 'IP Address',
    ],
    'path' => [
        'ko' => '경로',
        'en' => 'Path',
    ],
    'notification' => [
        'ko' => '알림',
        'en' => 'Notification',
    ],
    'order' => [
        'ko' => '정렬',
        'en' => 'Sorting',
    ],
    'orderTarget' => [
        'ko' => '정렬 대상',
        'en' => 'Order Target',
    ],
    'orderType' => [
        'ko' => '정렬 방식',
        'en' => 'Order Type',
    ],
    'filter' => [
        'ko' => '필터',
        'en' => 'Filter',
    ],
    'file' => [
        'ko' => '파일',
        'en' => 'File',
    ],
    'domain' => [
        'ko' => '도메인',
        'en' => 'Domain',
    ],
    'url' => [
        'ko' => 'URL',
        'en' => 'URL',
    ],
    'module' => [
        'ko' => '모듈',
        'en' => 'Module',
    ],
    'widget' => [
        'ko' => '위젯',
        'en' => 'Widget',
    ],
    'skin' => [
        'ko' => '스킨',
        'en' => 'Skin',
    ],
    'settingsSkin' => [
        'ko' => '설정스킨',
        'en' => 'Settings Skin',
    ],
    'uiobject' => [
        'ko' => 'UI오브젝트',
        'en' => 'UI Object',
    ],
    'dynamicFieldSkin' => [
        'ko' => '확장 필드 스킨',
        'en' => 'Dynamic Field Skin',
    ],
    'plugin' => [
        'ko' => '플러그인',
        'en' => 'Plugin',
    ],
    'pluginAndUpdate' => [
        'ko' => '플러그인',
        'en' => 'Plugin',
    ],
    'siteToken' => [
        'ko' => '사이트 토큰',
        'en' => 'Site token',
    ],
    'coreUpdate' => [
        'ko' => 'XE3 업데이트',
        'en' => 'XE3 Update',
    ],
    'dynamicField' => [
        'ko' => '확장 필드',
        'en' => 'Dynamic Field',
    ],
    'dynamicFieldManager' => [
        'ko' => '확장 필드 관리자',
        'en' => 'Dynamic Field Manager',
    ],
    'documentCount' => [
        'ko' => '문서 수',
        'en' => 'Document Count',
    ],
    'listCount' => [
        'ko' => '목록 수',
        'en' => 'List Count',
    ],
    'searchListCount' => [
        'ko' => '검색 목록 수',
        'en' => 'Search List Count',
    ],
    'pageCount' => [
        'ko' => '페이지 수',
        'en' => 'Page Count',
    ],
    'readCount' => [
        'ko' => '조회 수',
        'en' => 'Read Count',
    ],
    'assentCount' => [
        'ko' => '추천 수',
        'en' => 'Read Count',
    ],
    'dissentCount' => [
        'ko' => '반대 수',
        'en' => 'Read Count',
    ],
    'commentCount' => [
        'ko' => '댓글 수',
        'en' => 'Comment Count',
    ],
    'userCount' => [
        'ko' => '회원 수',
        'en' => 'User Count',
    ],
    'userList' => [
        'ko' => '회원 목록',
        'en' => 'User list',
    ],
    'joinSettings' => [
        'ko' => '가입 설정',
        'en' => 'Join settings',
    ],
    'termsSettings' => [
        'ko' => '약관 설정',
        'en' => 'Terms settings',
    ],
    'noRegisteredTerms' => [
        'ko' => '등록된 약관이 없습니다.',
        'en' => 'No terms have been added yet.',
    ],
    'htmlSupportDescription' => [
        'ko' => 'Html을 사용할 수 있습니다. 줄바꿈은 지원하지 않습니다. 줄바꿈은 &#60;br&#62; 태그를 사용하세요.',
        'en' => 'You can use html. Line breaks are not supported. Use the &#60;br&#62; tag for line breaks.',
    ],
    'skinSettings' => [
        'ko' => '스킨 설정',
        'en' => 'Skin settings',
    ],
    'dynamicFieldSettings' => [
        'ko' => '확장 필드 설정',
        'en' => 'Dynamic field settings',
    ],
    'toggleMenuSettings' => [
        'ko' => '회원 토글 메뉴 설정',
        'en' => 'Toggle menu settings',
    ],
    'date' => [
        'ko' => '날짜',
        'en' => 'Date',
    ],
    'createdAt' => [
        'ko' => '등록일',
        'en' => 'Created Date',
    ],
    'updatedAt' => [
        'ko' => '수정일',
        'en' => 'Updated Date',
    ],
    'accessDenied' => [
        'ko' => '요청한 기능을 실행할 수 있는 권한이 없습니다.',
        'en' => 'You do not have permission to perform the requested function.',
    ],
    'tryAfterLogin' => [
        'ko' => '로그인이 필요한 서비스입니다. 로그인 후 이용해주세요.',
        'en' => 'This service requires login. please try again after login.',
    ],
    'methodNotAllowed' => [
        'ko' => '사용할 수 없는 요청 방식입니다.',
        'en' => 'Request method not allowed.',
    ],
    'fileAccessDenied' => [
        'ko' => '요청한 파일에 접근할 수 있는 권한이 없습니다.',
        'en' => 'You do not have permission to access the requested file.',
    ],
    'tokenMismatch' => [
        'ko' => '시간이 경과되어 세션이 만료되었습니다. 새로고침 후 다시 실행하시기 바랍니다.',
        'en' => 'The elapsed time is expired session. Please re-run after the refresh.',
    ],
    'pageNotFound' => [
        'ko' => '잘못된 요청입니다. 입력한 주소를 확인하시기 바랍니다.',
        'en' => 'Invalid request. Please check the entered address.',
    ],
    'systemError' => [
        'ko' => '시스템에 오류가 있습니다. 관리자에게 문의하세요.',
        'en' => 'There is an error in the system. Please contact your administrator.',
    ],
    'validatorRequired' => [
        'ko' => '필수 입력 정보가 누락되었습니다.',
        'en' => 'Required information is missing.',
    ],
    'validatorAlphanum' => [
        'ko' => '숫자와 알파벳만 입력하세요.',
        'en' => 'Please enter only numbers and the alphabet.',
    ],
    'validatorMin' => [
        'ko' => ':charCount 이상의 글자를 입력하세요.',
        'en' => 'Please enter at least :charCount character.',
    ],
    'validatorBetween' => [
        'ko' => ':attribute 는 :min ~ :max 사이로 입력해주세요.',
        'en' => 'Please enter between :min and :max size :attribute.',
    ],
    'validationDisplayName' => [
        'ko' => ':attribute은(는) 2자 이상(영문·숫자만 쓰면 3자 이상) 입력해야 하며, 문자, 숫자, 공백, 대쉬(-), 언더스코어(_), 닷(.)만 쓸 수 있습니다. 처음과 끝은 문자나 숫자여야 하고, 공백은 연속으로 쓸 수 없습니다.',
        'en' => 'The :attribute must be at least 2 characters (3 if it uses only English letters and numbers) and may only contain letters, numbers, spaces, dashes, underscores and dots. It must start and end with a letter or number, and may not contain consecutive spaces.',
    ],
    'validationLoginId' => [
        'ko' => '아이디는 5~20자의 영문 소문자, 대쉬(-), 언더스코어(_)만 사용 가능하고, 처음과 마지막에는 영문 소문자와 숫자만 가능합니다.',
        'en' => 'You can only use 5 ~ 20 lowercase letters, dash (-), and underscore (_).',
    ],
    'interfaceNotImplemented' => [
        'ko' => '":className" 클래스는 반드시 \Xpressengine\Plugin\ComponentInterface를 구현해야 합니다',
        'en' => '":className" class must implements \Xpressengine\Plugin\ComponentInterface.',
    ],
    'componentNotFound' => [
        'ko' => '":className" 클래스를 ":pluginId" 플러그인에서 찾을 수 없습니다. 플러그인이 제대로 설치되지 않았거나, 개발모드 플러그인일 경우 autoload가 제대로 설정되지 않았을 수 있습니다.',
        'en' => '":className" class not found in ":pluginId" plugin',
    ],
    'wrongInput' => [
        'ko' => '잘못 입력되었습니다.',
        'en' => 'It has been entered incorrectly.',
    ],
    'required' => [
        'ko' => ':name 이(가) 필요합니다.',
        'en' => 'Require :name',
    ],
    'certify_key' => [
        'ko' => '인증키',
        'en' => 'Certify_key',
    ],
    'filename' => [
        'ko' => '파일명',
        'en' => 'Filename',
    ],
    'disk' => [
        'ko' => '저장소',
        'en' => 'Disk',
    ],
    'mime' => [
        'ko' => '파일형식',
        'en' => 'Mime',
    ],
    'size' => [
        'ko' => '크기',
        'en' => 'Size',
    ],
    'download' => [
        'ko' => '다운로드',
        'en' => 'Download',
    ],
    'percent' => [
        'ko' => '백분율',
        'en' => 'Percent',
    ],
    'count' => [
        'ko' => '개수',
        'en' => 'Count',
    ],
    'usage' => [
        'ko' => '사용량',
        'en' => 'Usage',
    ],
    'ea' => [
        'ko' => '개',
        'en' => 'ea',
    ],
    'autoSave' => [
        'ko' => '자동저장',
        'en' => 'Auto Save',
    ],
    'draftSave' => [
        'ko' => '임시저장',
        'en' => 'Manual Save',
    ],
    'draftLoad' => [
        'ko' => '임시저장 로드',
        'en' => 'Import',
    ],
    'draftSaved' => [
        'ko' => '임시 저장했습니다',
        'en' => 'Temoporary Saved',
    ],
    'enterKeyword' => [
        'ko' => '검색어를 입력하세요',
        'en' => 'Enter keyword',
    ],
    'checkAll' => [
        'ko' => '전부체크',
        'en' => 'Check All',
    ],
    'login' => [
        'ko' => '로그인',
        'en' => 'Login',
    ],
    'doLogin' => [
        'ko' => '계정에 로그인',
        'en' => 'Login',
    ],
    'logout' => [
        'ko' => '로그아웃',
        'en' => 'Logout',
    ],
    'signUp' => [
        'ko' => '회원 가입',
        'en' => 'Sign up',
    ],
    'doSignUp' => [
        'ko' => '회원 가입하기',
        'en' => 'Sign up',
    ],
    'signUpDate' => [
        'ko' => '가입일',
        'en' => 'Sign up date',
    ],
    'latestLogin' => [
        'ko' => '최근 로그인',
        'en' => 'latest login',
    ],
    'dashBoard' => [
        'ko' => '대시보드',
        'en' => 'DashBoard',
    ],

    // 메뉴 Admin
    'siteMap' => [
        'ko' => '사이트맵',
        'en' => 'SiteMap',
    ],
    'editSiteMenu' => [
        'ko' => '사이트 메뉴 편집',
        'en' => 'Edit site menu',
    ],
    'siteMapDescription' => [
        'ko' => '사이트 메뉴 구조를 구성하고 관리할 수 있습니다.',
        'en' => 'You can manage site menus.',
    ],
    'addMenu' => [
        'ko' => '메뉴 추가',
        'en' => 'Add Menu',
    ],
    'addItem' => [
        'ko' => '아이템 추가',
        'en' => 'Add Item',
    ],
    'setHome' => [
        'ko' => '홈으로 설정',
        'en' => 'Set Home',
    ],
    'goLink' => [
        'ko' => '페이지로 이동',
        'en' => 'Go Link',
    ],
    'goSettingPage' => [
        'ko' => '설정 페이지로 이동',
        'en' => 'Go to Settings page',
    ],
    'newMenu' => [
        'ko' => '새로운 메뉴',
        'en' => 'New Menu',
    ],
    'newMenuDescription' => [
        'ko' => '생성할 메뉴의 정보를 입력하십시오',
        'en' => 'Please Enter New Menu Information',
    ],
    'createMenuTitle' => [
        'ko' => '새로운 메뉴를 추가합니다.',
        'en' => 'Add New Menu',
    ],
    'menuTitleDescription' => [
        'ko' => '메뉴의 이름은 사용자에게 노출되지 않습니다.',
        'en' => 'Guest can not see menu title ',
    ],
    'menuTitlePlaceHolder' => [
        'ko' => '메뉴를 식별할 수 있도록 이름을 입력하십시오.',
        'en' => 'Enter the title for identification',
    ],
    'menuDescriptionPlaceHolder' => [
        'ko' => '이 메뉴에 대한 설명을 입력하십시오.',
        'en' => 'Enter the description for menu',
    ],
    'menuThemeDescription' => [
        'ko' => '테마를 미리 보고 클릭하여 선택할 수 있습니다.',
        'en' => 'Select Menu Default Theme',
    ],
    'menuThemeInheritMode' => [
        'ko' => '상위 테마와 동일하게 지정합니다.',
        'en' => 'Parent Same Theme',
    ],
    'newItem' => [
        'ko' => '새로운 아이템',
        'en' => 'New Item',
    ],
    'newItemDescription' => [
        'ko' => '새로운 메뉴 아이템을 추가합니다.',
        'en' => 'Please Enter New Menu Item Information',
    ],
    'itemActivatedDescription' => [
        'ko' => '이 메뉴 아이템의 활성/비활성을 결정합니다.',
        'en' => 'Check Item Activation or Deactivation',
    ],
    'itemDescriptionPlaceHolder' => [
        'ko' => '이 메뉴에 대한 설명을 입력하십시오.',
        'en' => 'Enter the description for item',
    ],
    'itemTargetDescription' => [
        'ko' => '메뉴를 클릭하였을 때 창을 이동하는 옵션입니다.',
        'en' => 'Select Link Open Option',
    ],
    'itemTargetOption_sameFrame' => [
        'ko' => '현재창에서 열기',
        'en' => 'Same Frame',
    ],
    'itemTargetOption_newWindow' => [
        'ko' => '새창으로 열기',
        'en' => 'New Window',
    ],
    'itemTargetOption_parentFrame' => [
        'ko' => '부모 프레임에서 열기',
        'en' => 'Parent Frame',
    ],
    'itemTargetOption_topFrame' => [
        'ko' => '최상위 프레임에서 열기',
        'en' => 'Top Frame',
    ],
    'menuImageDescription' => [
        'ko' => '텍스트 메뉴명 대신 이미지를 출력합니다.',
        'en' => 'Print images instead of text menu names.',
    ],
    'deleteMenu' => [
        'ko' => '메뉴 삭제하기',
        'en' => 'Delete Menu',
    ],
    'deleteMenuConfig' => [
        'ko' => "':title' 메뉴 삭제를 확인합니다.",
        'en' => "Confirm deletion ':title'",
    ],
    'deleteItem' => [
        'ko' => '아이템 삭제하기',
        'en' => 'Delete Item',
    ],
    'deleteItemConfirm' => [
        'ko' => "':title' 아이템 삭제를 확인합니다.",
        'en' => "Confirm deletion ':title'",
    ],
    'editMenu' => [
        'ko' => '메뉴 편집하기',
        'en' => 'Edit Menu',
    ],
    'editMenuDescription' => [
        'ko' => '메뉴의 정보를 수정합니다.',
        'en' => 'Please Enter Menu Information',
    ],
    'editItem' => [
        'ko' => '아이템 수정하기',
        'en' => 'Edit Item',
    ],
    'editItemDescription' => [
        'ko' => '아이템의 기본 정보 수정',
        'en' => 'Edit Item Information',
    ],
    'editItemPermission' => [
        'ko' => '아이템 권한을 수정합니다.',
        'en' => 'Edit Item Permission',
    ],
    'editItemPermissionDescription' => [
        'ko' => '메뉴 아이템의 권한을 수정합니다.',
        'en' => 'Edit Item Permission',
    ],
    'menuPermissionSettings' => [
        'ko' => '메뉴 권한 설정',
        'en' => 'Menu permission Settings',
    ],
    'editMenuPermission' => [
        'ko' => '메뉴 권한을 수정합니다.',
        'en' => 'Edit Menu Permission',
    ],
    'editInformation' => [
        'ko' => '정보 수정하기',
        'en' => 'Edit information',
    ],
    'editMenuPermissionDescription' => [
        'ko' => '메뉴의 기본 권한을 수정합니다.',
        'en' => 'Edit Menu Basic Permission',
    ],
    'selectItemType' => [
        'ko' => '아이템 타입 선택',
        'en' => 'Select New Item Type',
    ],
    'selectItemTypeDescription' => [
        'ko' => '생성할 메뉴의 타입을 선택하십시오',
        'en' => 'Select Menu Item Type',
    ],
    'menuItemType' => [
        'ko' => '메뉴 아이템 타입',
        'en' => 'MenuItem Type',
    ],
    'site' => [
        'ko' => '사이트',
        'en' => 'site',
    ],
    'favicon' => [
        'ko' => '파비콘',
        'en' => 'Favicon',
    ],
    'selectHomeMenu' => [
        'ko' => '홈 메뉴 지정',
        'en' => 'Select home menu',
    ],
    'selectMainTheme' => [
        'ko' => '기본 테마 지정',
        'en' => 'Select main theme',
    ],
    'enabled' => [
        'ko' => '켜짐',
        'en' => 'enabled',
    ],
    'disabled' => [
        'ko' => '꺼짐',
        'en' => 'disabled',
    ],
    'updateList' => [
        'ko' => '업데이트 항목',
        'en' => 'Update list',
    ],
    'supportingComponents' => [
        'ko' => '지원 컴포넌트',
        'en' => 'Supporiting Components',
    ],
    'component' => [
        'ko' => '컴포넌트',
        'en' => 'Component',
    ],
    'installPath' => [
        'ko' => '설치경로',
        'en' => 'Install path',
    ],
    'pluginIsChanged' => [
        'ko' => '플러그인이 수정되었습니다.',
        'en' => 'Update was downloaded.',
    ],
    'changeLog' => [
        'ko' => '변경 사항',
        'en' => 'Change log',
    ],
    'or' => [
        'ko' => '또는',
        'en' => 'or',
    ],
    'activate' => [
        'ko' => '켜기',
        'en' => 'Activate',
    ],
    'deactivate' => [
        'ko' => '끄기',
        'en' => 'Deactivate',
    ],
    'updates' => [
        'ko' => '업데이트',
        'en' => 'Updates',
    ],
    'applyUpdateNow' => [
        'ko' => '지금 수정사항 적용하기.',
        'en' => 'Apply downloaded update now.',
    ],
    'appliedUpdatePlugin' => [
        'ko' => '플러그인의 수정사항을 적용했습니다.',
        'en' => 'Applied an update to the plugin.',
    ],
    'hasNewUpdate' => [
        'ko' => '새로운 업데이트가 있습니다.',
        'en' => 'There is a new update.',
    ],
    'downloadUpdateNow' => [
        'ko' => '지금 업데이트 다운로드하기',
        'en' => 'Download the update now',
    ],
    'startUpdate' => [
        'ko' => '업데이트를 시작합니다.',
        'en' => 'Start the update.',
    ],
    'updated' => [
        'ko' => '업데이트 하였습니다.',
        'en' => 'Updated.',
    ],
    'checkToRemove' => [
        'ko' => '삭제하시려면 체크하십시오.',
        'en' => 'Check to remove.',
    ],
    'details' => [
        'ko' => '세부 사항',
        'en' => 'Details',
    ],
    'showDetails' => [
        'ko' => '자세히보기',
        'en' => 'Show details',
    ],
    'editTheme' => [
        'ko' => '테마 편집',
        'en' => 'Edit theme',
    ],
    'editThemeDescription' => [
        'ko' => '테마를 편집합니다.',
        'en' => 'Edit the theme.',
    ],
    'hideMenus' => [
        'ko' => '메뉴 숨기기',
        'en' => 'Hide menus',
    ],
    'profile' => [
        'ko' => '프로필',
        'en' => 'profile',
    ],
    'profileImage' => [
        'ko' => '프로필 사진',
        'en' => 'profile image',
    ],
    'myProfile' => [
        'ko' => '내 프로필',
        'en' => 'My profile',
    ],
    'mySettings' => [
        'ko' => '개인 설정',
        'en' => 'My settings',
    ],
    'defaultSettings' => [
        'ko' => '기본 설정',
        'en' => 'Default settings',
    ],
    'themeSettings' => [
        'ko' => '테마 설정',
        'en' => 'Theme settings',
    ],
    'themeEdit' => [
        'ko' => '테마 편집',
        'en' => 'Edit Theme',
    ],
    'privateInfoAndOptionSettings' => [
        'ko' => '개인정보 및 옵션 관리',
        'en' => 'Private Information & Options',
    ],
    'privateInfoAndOptionSettingsDescription' => [
        'ko' => '개인정보를 관리할 수 있습니다. 이메일 주소, 닉네임, 외부로그인 등을 설정하여 계정에 저장할 데이터를 관리하고 개인정보를 보호할 수 있습니다.',
        'en' => 'Manage your email address, nickname, and external sign-in settings to control what is stored in your account and protect your privacy.',
    ],
    'closeMenu' => [
        'ko' => '메뉴닫기',
        'en' => ' close menu',
    ],
    'noScreenshot' => [
        'ko' => '스크린샷 없음',
        'en' => 'no screenshot',
    ],
    'desktop' => [
        'ko' => '데스크탑',
        'en' => 'DeskTop',
    ],
    'mobile' => [
        'ko' => '모바일',
        'en' => 'Mobile',
    ],

    'emailAddress' => [
        'ko' => '이메일주소',
        'en' => 'email address',
    ],
    'account' => [
        'ko' => '계정',
        'en' => 'account',
    ],
    'canSetupEmails' => [
        'ko' => '기본 이메일을 설정하고 관리할 수 있습니다.',
        'en' => 'You can setup and manage your emails',
    ],
    'confirmDelete' => [
        'ko' => '삭제하시겠습니까?',
        'en' => 'Delete?',
    ],
    'msgDelete' => [
        'ko' => '삭제되었습니다.',
        'en' => 'Deleted',
    ],
    'deleted' => [
        'ko' => '삭제되었습니다.',
        'en' => 'Deleted',
    ],
    'pendingEmail' => [
        'ko' => '등록 대기중인 이메일',
        'en' => 'Pending Email',
    ],
    'emailNotRegisteredOrPendingRegistration' => [
        'ko' => '등록되지 않았거나 등록대기중인 이메일입니다.',
        'en' => 'Email not registered or pending registration.',
    ],
    'checkEmailForConfirmCode' => [
        'ko' => '인증코드를 확인하려면 <span class="text_gray">:email</span>에서 이메일을 확인해 주세요.',
        'en' => 'Check your confirm code in <span class="text_gray">:email</span>.',
    ],
    'confirmation' => [
        'ko' => '인증',
        'en' => 'confirmation',
    ],
    'emailConfirm' => [
        'ko' => '이메일 인증',
        'en' => 'Email confirm',
    ],
    'confirmEmailForAddEmailDescription' => [
        'ko' => '<p>이메일을 추가하기 위해 이메일 인증을 진행합니다.</p><p>개인설정 페이지에서 아래의 인증 코드를 입력하거나, 인증 버튼을 누르십시오.</p>',
    ],
    'registerByEmailConfirm' => [
        'ko' => '이메일 인증으로 회원가입하기',
        'en' => 'Register by Email confirmation',
    ],
    'registerByEmailConfirmDescription' => [
        'ko' => '이메일 인증을 통해 가입할 수 있습니다. 인증 코드를 전송받을 이메일 주소를 입력하세요.',
        'en' => 'You can sign up through email authentication. Please enter the email address to which you will receive the authentication code.',
    ],
    'sendConfirmationEmail' => [
        'ko' => '인증 이메일 전송',
    ],
    'inputEmailConfirmCode' => [
        'ko' => '이메일 인증 코드 입력',
        'en' => 'Input email confirmation code',
    ],
    'inputEmailConfirmCodeDescription' => [
        'ko' => ':email로 인증 이메일이 전송되었습니다. 회원가입을 계속하시려면 인증 이메일에 명시된 인증코드를 입력하시거나, 이메일에서 [회원가입 계속하기] 링크를 클릭하세요.',
    ],
    'confirmEmailForRegisterDescription' => [
        'ko' => '<p>회원가입을 위해 이메일 인증을 진행합니다.</p><p>회원가입 페이지에서 아래의 인증코드를 입력하거나, [회원가입 계속하기] 버튼을 누르십시오.</p>',
    ],
    'continueSigningUp' => [
        'ko' => '회원가입 계속하기',
        'en' => 'Continue signing up',
    ],
    'confirmCode' => [
        'ko' => '인증 코드',
        'en' => 'Confirm code',
    ],
    'resendEmail' => [
        'ko' => '이메일 재전송',
        'en' => 'Resend Email',
    ],
    'resended' => [
        'ko' => '재전송하였습니다.',
        'en' => 'Resended.',
    ],
    'addMail' => [
        'ko' => '메일 추가하기',
        'en' => 'Add Mail',
    ],
    'userName' => [
        'ko' => '회원 이름',
        'en' => 'User name',
    ],
    'changeUserName' => [
        'ko' => '회원 이름 변경',
        'en' => 'Change user name',
    ],
    'canChangeUserName' => [
        'ko' => '회원 이름을 변경할 수 있습니다. (2자이상의 한글 또는 3자이상의 영문, 숫자만 가능합니다.)',
        'en' => 'You can change user name.',
    ],
    'isYourCurrentName' => [
        'ko' => '현재 회원 이름입니다.',
        'en' => "It's current your name.",
    ],
    'changeUserDisplayName' => [
        'ko' => '회원 :displayName 변경',
        'en' => 'Change user :displayName',
    ],
    'canChangeUserDisplayName' => [
        'ko' => '회원 :displayName을 변경할 수 있습니다. (2자이상의 한글 또는 3자이상의 영문, 숫자만 가능합니다.)',
        'en' => 'You can change user :displayName.',
    ],
    'isYourCurrentDisplayName' => [
        'ko' => '현재 회원 :displayName입니다.',
        'en' => "It's current your :displayName.",
    ],
    'inputUserDisplayName' => [
        'ko' => '회원 :displayName을 입력하세요.',
        'en' => 'Please input your user :displayName.',
    ],
    'changedAt' => [
        'ko' => ':time에 변경됨',
        'en' => 'changed at :time',
    ],
    'passwordNotRegistered' => [
        'ko' => '아직 비밀번호가 지정되지 않았습니다. 비밀번호를 지정하시면 이메일 주소와 비밀번호를 사용하여 로그인할 수 있습니다.',
        'en' => 'No password has been set. Set a password to sign in with your email address and password.',
    ],
    'deleteAccount' => [
        'ko' => '계정 삭제',
        'en' => 'Delete account',
    ],
    'confirmNeedAccountDeletion' => [
        'ko' => '계정을 삭제할 필요가 있습니까?',
        'en' => 'Do you need to delete your account?',
    ],
    'warningAboutAccountDeletion' => [
        'ko' => '계정을 삭제하면 콘텐츠 접근이 제한되고 회원정보와 연계된 모든 데이터가 제거됩니다.',
        'en' => 'If you delete your account,
                all of your contents will be deleted and access to them will be restricted.',
    ],
    'deleteOk' => [
        'ko' => '예. 삭제합니다.',
        'en' => 'Ok. delete.',
    ],
    'changePassword' => [
        'ko' => '비밀번호 변경',
        'en' => 'Change password',
    ],
    'changePasswordDescription' => [
        'ko' => '비밀번호를 재설정합니다. 새로운 비밀번호를 입력해주세요.',
        'en' => 'To reset your password. Please enter a new password.',
    ],
    'linkForPasswordReset' => [
        'ko' => '비밀번호 재설정 링크',
        'en' => 'Your Password Reset Link',
    ],
    'currentPassword' => [
        'ko' => '현재 비밀번호',
        'en' => 'Current password',
    ],
    'passwordStrength' => [
        'ko' => '비밀번호 보안 수준',
        'en' => 'Password strength',
    ],
    // @deprecated passwordStrengthWeakDescription
    'passwordStrengthWeakDescription' => [
        'ko' => '비밀번호는 4자 이상이어야 합니다.',
        'en' => 'Passwords must be at least 4 characters.',
    ],
    // @deprecated passwordStrengthNormalDescription
    'passwordStrengthNormalDescription' => [
        'ko' => '비밀번호는 6자리 이상이어야 하며 영문과 숫자를 반드시 포함해야 합니다.',
        'en' => 'The password must be at least six characters long and must contain letters and numbers.',
    ],
    // @deprecated passwordStrengthStrongDescription
    'passwordStrengthStrongDescription' => [
        'ko' => '비밀번호는 8자리 이상이어야 하며 영문과 숫자, 특수문자를 반드시 포함해야 합니다.',
        'en' => 'The password must be at least 8 characters and must contain letters and numbers, and special characters.',
    ],
    'findPassword' => [
        'ko' => '비밀번호 찾기',
        'en' => 'Find password',
    ],
    'passwordChangeComplete' => [
        'ko' => '비밀번호 변경이 완료되었습니다.',
        'en' => 'Password change complete.',
    ],
    'currentPasswordIncorrect' => [
        'ko' => '현재 비밀번호가 틀렸습니다.',
        'en' => 'The current password is incorrect.',
    ],
    'weak' => [
        'ko' => '약함',
        'en' => 'weak',
    ],
    'normal' => [
        'ko' => '보통',
        'en' => 'normal',
    ],
    'strong' => [
        'ko' => '높음',
        'en' => 'strong',
    ],
    'resetPassword' => [
        'ko' => '비밀번호 재설정',
        'en' => 'Password Resetting',
    ],
    'msgResetPassword' => [
        'ko' => '이 링크로 이동하여 비밀번호를 재설정하세요.',
        'en' => 'Go to this link to reset your password.',
    ],
    'addUser' => [
        'ko' => '새회원 추가',
        'en' => 'New user',
    ],
    'editUser' => [
        'ko' => '회원 수정',
        'en' => 'Edit user',
    ],
    'accessUserList' => [
        'ko' => '회원목록 접근',
        'en' => 'Access User List',
    ],
    'editUserInfo' => [
        'ko' => '회원정보 수정',
        'en' => 'Edit User Information',
    ],
    'confirmDeleteUsers' => [
        'ko' => '회원을 삭제합니다. 삭제된 회원은 복구할 수 없습니다. 삭제하시겠습니까?',
        'en' => 'Delete the users. Deleted users can not be recovered. Are you sure you want to delete?',
    ],
    'toggleMenu' => [
        'ko' => '토글 메뉴',
        'en' => 'Toggle menu',
    ],
    'titleOptimization' => [
        'ko' => 'Title 최적화',
        'en' => 'Title Optimization',
    ],
    'siteImage' => [
        'ko' => '사이트 대표 사진',
        'en' => 'Site Image',
    ],
    'siteKeyword' => [
        'ko' => '사이트 키워드',
        'en' => 'Site Keyword',
    ],
    'createChild' => [
        'ko' => '하위 항목 생성',
        'en' => 'Create Child',
    ],
    'unknown' => [
        'ko' => '알수없음',
        'en' => 'Unknown',
    ],
    'word' => [
        'ko' => '단어',
        'en' => 'Word',
    ],
    'on' => [
        'ko' => '켬',
        'en' => 'On',
    ],
    'off' => [
        'ko' => '끔',
        'en' => 'Off',
    ],
    'noPost' => [
        'ko' => '등록된 글이 없습니다.',
        'en' => 'There is no posts.',
    ],
    'pluginNotFound' => [
        'ko' => '플러그인을 찾을 수 없습니다.[:plugin]',
        'en' => 'Not found plugin.[:plugin]',
    ],
    'supportComponents' => [
        'ko' => '지원 컴포넌트',
        'en' => 'Support Components',
    ],
    'version' => [
        'ko' => '버전',
        'en' => 'Version',
    ],
    'type' => [
        'ko' => '종류',
        'en' => 'Type',
    ],
    'name' => [
        'ko' => '이름',
        'en' => 'Name',
    ],
    'inheritMode' => [
        'ko' => '상위 설정에 따름',
        'en' => 'Inherit Mode',
    ],
    'moveToSite' => [
        'ko' => '사이트로 이동',
        'en' => 'Move to site',
    ],
    'contents' => [
        'ko' => '컨텐츠',
        'en' => 'Contents',
    ],
    'mySitePlugins' => [
        'ko' => '내 사이트에 추가한',
        'en' => 'Plugins in My site',
    ],
    'extension' => [
        'ko' => '익스텐션',
        'en' => 'Extension',
    ],
    'installNow' => [
        'ko' => '지금 설치',
        'en' => 'Install Now',
    ],
    'pluginList' => [
        'ko' => '설치된 플러그인',
        'en' => 'Installed plugin',
    ],
    'pluginInstalled' => [
        'ko' => '설치된 플러그인',
        'en' => 'Installed Plugins',
    ],
    'fetchedPlugin' => [
        'ko' => '스토어 플러그인',
        'en' => 'Fetched plugins from Store',
    ],
    'selfInstalledPlugin' => [
        'ko' => '직접 설치한 플러그인',
        'en' => 'Self-installed plugins',
    ],
    'pluginListDescription' => [
        'ko' => '등록된 플러그인 목록을 볼 수 있습니다.',
        'en' => 'You can view the list of registered plug-ins.',
    ],
    'pluginDetails' => [
        'ko' => '플러그인 상세',
        'en' => 'Plugin Details',
    ],
    'settingsPermissionSettings' => [
        'ko' => '관리페이지 권한 설정',
        'en' => 'Settings page permission settings',
    ],
    'settingsPermissionSettingsDescription' => [
        'ko' => '사이트관리의 각 페이지에 접근하려면 그 페이지에 지정된 권한에 충족되는 사용자이어야 합니다. 여기에서 각 권한에 사용자를 지정할 수 있습니다.',
        'en' => 'To access each page of the site must be user management that meets the permissions assigned to that page. Here you can specify the permissions for each user.',
    ],
    'SEOSettings' => [
        'ko' => 'SEO 설정',
        'en' => 'SEO Settings',
    ],
    'multiLang' => [
        'ko' => '다국어',
        'en' => 'Multi-language',
    ],
    'multiLangSettings' => [
        'ko' => '다국어 설정',
        'en' => 'Multi-language settings',
    ],
    'enterTitle' => [
        'ko' => '제목을 입력하세요.',
        'en' => 'Please enter title.',
    ],
    'enterName' => [
        'ko' => '이름을 입력하세요.',
        'en' => 'Please enter name.',
    ],
    'enterDescription' => [
        'ko' => '설명을 입력하세요.',
        'en' => 'Please enter description.',
    ],
    'showPassword' => [
        'ko' => '비밀번호 표시',
        'en' => 'Show password',
    ],
    'enterPassword' => [
        'ko' => '비밀번호를 입력하세요.',
        'en' => 'Please enter password.',
    ],
    'enterEmail' => [
        'ko' => '이메일을 입력하세요.',
        'en' => 'Please enter email.',
    ],
    'enterId' => [
        'ko' => '아이디를 입력하세요.',
        'en' => 'Please enter ID.',
    ],
    'owner' => [
        'ko' => '소유자',
        'en' => 'Owner',
    ],
    'info' => [
        'ko' => '정보',
        'en' => 'Information',
    ],
    'information' => [
        'ko' => '정보',
        'en' => 'Information',
    ],
    'inputSourceAddress' => [
        'ko' => '출처 표기 시 :name 주소를 입력하세요',
        'en' => 'Input :name address',
    ],
    'shortcut' => [
        'ko' => '바로가기',
        'en' => 'Shortcut',
    ],
    'noMenu' => [
        'ko' => '등록된 메뉴가 없습니다.',
        'en' => 'There is no menu.',
    ],
    'hover' => [
        'ko' => '마우스 오버',
        'en' => 'Hover',
    ],
    'processed' => [
        'ko' => '처리되었습니다.',
        'en' => 'Has been processed.',
    ],
    'postCode' => [
        'ko' => '우편번호',
        'en' => 'Post code',
    ],
    'findPostCode' => [
        'ko' => '우편번호 찾기',
        'en' => 'Find post code',
    ],
    'address' => [
        'ko' => '주소',
        'en' => 'Address',
    ],
    'detailedAddress' => [
        'ko' => '상세 주소',
        'en' => 'DetailedAddress',
    ],
    'fold' => [
        'ko' => '접기',
        'en' => 'fold',
    ],
    'detailConfigure' => [
        'ko' => '세부 설정',
        'en' => 'Detail configure',
    ],
    'editor' => [
        'ko' => '에디터',
        'en' => 'Editor',
    ],
    'editorTool' => [
        'ko' => '에디터툴',
        'en' => 'Editor Tool',
    ],
    'editorEdit' => [
        'ko' => '에디터 변경',
        'en' => 'Editor edit',
    ],
    'multilingualInput' => [
        'ko' => '다국어 입력',
        'en' => 'Multilingual input',
    ],
    'status' => [
        'ko' => '상태',
        'en' => 'Status',
    ],
    'introduction' => [
        'ko' => '소개',
        'en' => 'Introduction',
    ],
    'enterIntroduction' => [
        'ko' => '소개를 작성해 주세요.',
        'en' => 'Please enter introduction.',
    ],
    'userRating' => [
        'ko' => '회원 등급',
        'en' => 'User grade',
    ],
    'userRatingNormal' => [
        'ko' => '일반',
        'en' => 'Normal',
    ],
    'userRatingManager' => [
        'ko' => '관리자',
        'en' => 'Manager',
    ],
    'userRatingAdministrator' => [
        'ko' => '최고 관리자',
        'en' => 'Administrator',
    ],
    'allGroup' => [
        'ko' => '전체 그룹',
        'en' => 'All group',
    ],
    'empty' => [
        'ko' => '비었음',
        'en' => 'empty',
    ],
    'userDefaultSetting' => [
        'ko' => '회원 기본 설정',
        'en' => 'User default setting',
    ],
    'useLoginCaptcha' => [
        'ko' => '로그인 시 CAPTCHA 사용',
        'en' => 'Login CAPTCHA activate',
    ],
    'useSignUpCaptcha' => [
        'ko' => '회원 가입 시 CAPTCHA 사용',
        'en' => 'Sign up CAPTCHA activate',
    ],
    'webmaster' => [
        'ko' => '웹마스터',
        'en' => 'Webmaster',
    ],
    'webmasterName' => [
        'ko' => '웹마스터 이름',
        'en' => 'Webmaster name',
    ],
    'webmasterEmail' => [
        'ko' => '웹마스터 이메일',
        'en' => 'Webmaster email',
    ],
    'siteTermsUse' => [
        'ko' => '사이트 이용약관',
        'en' => 'Site Terms of Use',
    ],
    'sitePrivacyPolicy' => [
        'ko' => '사이트 개인정보 보호 정책',
        'en' => 'Site Privacy Policy',
    ],
    'userDynamicFieldDescription' => [
        'ko' => '회원정보에 추가할 확장 필드를 설정합니다.',
        'en' => 'Set dynamic field for user information.',
    ],
    'useEmailConfirm' => [
        'ko' => '이메일 인증 사용',
        'en' => 'Email confirm activate',
    ],
    'permitSignUp' => [
        'ko' => '회원 가입 허용',
        'en' => 'Permit to sign up',
    ],
    'userSingUpLoginSkin' => [
        'ko' => '회원 가입/로그인 스킨',
        'en' => 'Skin for sing up and login skin',
    ],
    'myPageSkin' => [
        'ko' => '마이페이지 스킨',
        'en' => 'Skin for my page',
    ],
    'profileSkin' => [
        'ko' => '프로필 스킨',
        'en' => 'Skin for profile page',
    ],
    'userToggleMenu' => [
        'ko' => '회원 팝업 메뉴',
        'en' => 'User toggle menu',
    ],
    'userToggleMenuDescription' => [
        'ko' => '회원 이름을 클릭했을 때 표시될 메뉴를 설정합니다.',
        'en' => 'Set the menu that appears when you click on the user name.',
    ],
    'emailOrUserName' => [
        'ko' => '이메일 주소 / 사용자 이름',
        'en' => 'Email / User name',
    ],
    'forgotPassword' => [
        'ko' => '비밀번호를 잊었습니까?',
        'en' => 'Forgot password?',
    ],
    'forgotPasswordDescription' => [
        'ko' => '계정에 등록된 이메일 주소를 입력하세요. 비밀번호를 재설정할 수 있는 링크를 이메일로 보내드립니다.',
        'en' => 'Enter the email address associated with your account. We’ll send you a link to reset your password.',
    ],
    'emailSendComplete' => [
        'ko' => '이메일 전송 완료',
        'en' => 'Email transfer completed',
    ],
    'msgEmailSendComplete' => [
        'ko' => '이메일이 전송되었습니다.',
        'en' => 'Email has been successfully sent.',
    ],
    'checkSentEmail' => [
        'ko' => '받은 이메일을 확인해 주세요.',
        'en' => 'Please check your email.',
    ],
    'checkFindPasswordEmailDescription' => [
        'ko' => ':email 으로 비밀번호를 새로 만드는 방법에 대한 지침이 포함된 메일이 전송되었습니다.',
        'en' => 'We sent instructions for resetting your password to :email.',
    ],
    'keepLogin' => [
        'ko' => '로그인 유지하기',
        'en' => 'Keep me logged in',
    ],
    'keepLoginDescription' => [
        'ko' => '브라우저를 닫더라도 로그인이 계속 유지될 수 있습니다. 로그인 유지 기능을 사용할 경우 다음 접속부터는 로그인할 필요가 없습니다. 단, 게임방, 학교 등 공공장소에서 이용 시 개인정보가 유출될 수 있으니 꼭 로그아웃을 해주세요.',
        'en' => 'Even when the browser is closed, it will be still signed in. Not recommended to use this if you need to log in from the next connection. However, the game room, so privacy could be compromised using a public school please do log out.',
    ],
    'signUpSite' => [
        'ko' => '아직 회원이 아닙니까?',
        'en' => 'Not a user yet?',
    ],
    'msgAcceptTerms' => [
        'ko' => ':terms 을(를) 읽었으며 이에 동의합니다.',
        'en' => 'By clicking you agree to our :terms',
    ],
    'alreadyHaveAccount' => [
        'ko' => '이미 계정이 있습니까?',
        'en' => 'Already have an account?',
    ],
    'profileEdit' => [
        'ko' => '프로필 수정',
        'en' => 'Profile edit',
    ],
    'accountDeleteCaution' => [
        'ko' => '계정 삭제가 의미하는 내용',
        'en' => 'Content means the account is deleted',
    ],
    'accountDeleteCautionDescription' => [
        'ko' => '계정을 삭제하기 전에 아래의 약관을 읽어 보시기 바랍니다.',
        'en' => 'Please read the terms and conditions below before deleting the account.',
    ],
    'accountDeleteCaution1' => [
        'ko' => '계정 삭제 작업은 영구적이며 되돌릴 수 없습니다. 삭제하는 즉시 귀하의 계정에 액세스할 수 없게 됩니다.',
        'en' => 'Account deletion is permanent and irreversible. As soon as you remove you will not be able to access your account.',
    ],
    'agreeAccountDeleteCaution' => [
        'ko' => '약관에 동의하며 내 계정을 영구적으로 삭제하겠습니다.',
        'en' => 'I agree to the terms and conditions and we will permanently delete my account.',
    ],
    'AgreementIsRequired' => [
        'ko' => '약관의 동의가 필요합니다.',
        'en' => 'Agreement is required.',
    ],
    'activation' => [
        'ko' => '활성화',
        'en' => 'Activation',
    ],
    'deactivation' => [
        'ko' => '비활성화',
        'en' => 'Deactivation',
    ],
    'activatedPlugin' => [
        'ko' => '활성화된 플러그인',
        'en' => 'Activated Plugin',
    ],
    'deactivatedPlugin' => [
        'ko' => '비활성화된 플러그인',
        'en' => 'Deactivated Plugin',
    ],
    'pluginActivated' => [
        'ko' => '플러그인을 켰습니다.',
        'en' => 'Plugin activated.',
    ],
    'pluginDeactivationMissing' => [
        'ko' => '찾을 수 없는 플러그인',
        'en' => 'Plugin not found',
    ],
    'pluginDeactivationCycle' => [
        'ko' => '순환 의존으로 비활성화 순서를 정할 수 없는 플러그인',
        'en' => 'Cannot determine deactivation order due to a dependency cycle',
    ],
    'pluginDeactivationCompleted' => [
        'ko' => '비활성화 완료',
        'en' => 'Deactivation completed',
    ],
    'pluginDeactivationFailed' => [
        'ko' => '비활성화 실패',
        'en' => 'Deactivation failed',
    ],
    'pluginDeactivationPending' => [
        'ko' => '미실행',
        'en' => 'Not run',
    ],
    'pluginDeactivationSkipped' => [
        'ko' => '건너뜀(이미 비활성화됨)',
        'en' => 'Skipped (already deactivated)',
    ],
    'pluginDeactivated' => [
        'ko' => '플러그인을 껐습니다.',
        'en' => 'Plugin deactivated.',
    ],
    'pluginActivationBlocked' => [
        'ko' => ':plugin 플러그인을 켤 수 없습니다.',
        'en' => 'Cannot activate :plugin.',
    ],
    'installRequiredPlugins' => [
        'ko' => '다음 플러그인을 설치하세요: :missing.',
        'en' => 'Install :missing.',
    ],
    'updateRequiredPlugins' => [
        'ko' => '다음 플러그인을 요구 버전에 맞게 업데이트하세요: :updates.',
        'en' => 'Update :updates.',
    ],
    'activateRequiredPlugins' => [
        'ko' => '다음 플러그인을 먼저 켜세요: :inactive.',
        'en' => 'Activate :inactive.',
    ],
    'pluginDeactivationBlocked' => [
        'ko' => ':plugin 플러그인을 끌 수 없습니다. 다음 플러그인을 먼저 끄세요: :dependent.',
        'en' => 'Cannot deactivate :plugin. Deactivate :dependent first.',
    ],
    'pluginUninstallBlocked' => [
        'ko' => ':plugin 플러그인을 삭제할 수 없습니다. 다음 플러그인을 먼저 끄세요: :dependent.',
        'en' => 'Cannot uninstall :plugin. Deactivate :dependent first.',
    ],
    'confirmActivatePlugin' => [
        'ko' => '플러그인을 활성화하시겠습니까?',
        'en' => 'Do you want to activate the plugin?',
    ],
    'alreadyActivated' => [
        'ko' => '이미 활성화 되어 있음',
        'en' => 'Already activated',
    ],
    'confirmDeactivatePlugin' => [
        'ko' => '플러그인을 비활성화하시겠습니까?',
        'en' => 'Do you want to deactivate the plugin?',
    ],
    'alreadyDeactivated' => [
        'ko' => '이미 비활성화 되어 있음',
        'en' => 'Already deactivated',
    ],
    'cautionDeactivatePlugin' => [
        'ko' => '플러그인을 비활성화할 경우, 사이트가 정상적으로 작동하지 않을수도 있습니다.',
        'en' => 'If you disable the plugin, the site may not function properly.',
    ],
    'descDeletePlugin' => [
        'ko' => '플러그인을 삭제합니다. 각 플러그인이 정의된 삭제작업을 실행한 후, 플러그인의 소스코드 및 디렉토리를 삭제합니다.',
        'en' => 'Delete the plugin. After each plugin executes a defined delete operation, it deletes the plugin\'s source code and directory.',
    ],
    'descDeleteActivatedPlugin' => [
        'ko' => '활성화되어 있는 플러그인은 비활성화된 후 삭제됩니다.',
        'en' => 'Activated plugins are disabled and then deleted.',
    ],
    'downloadingNewVersionPlugin' => [
        'ko' => '플러그인의 새로운 버전을 다운로드하는 중입니다.',
        'en' => 'Downloading a new version of the plugin.',
    ],
    'notFoundPluginFromMarket' => [
        'ko' => '설치할 플러그인을 자료실에서 찾을 수 없습니다.',
        'en' => 'Can not find the plugin that should be installed from the Market-place.',
    ],
    'notHaveWritePermissionForInstallPlugin' => [
        'ko' => '[:file] 에 쓰기 권한이 없습니다. 플러그인을 설치하기 위해서는 쓰기 권한이 있어야 합니다.',
        'en' => 'You do not have permission to write to [:file]. You must have write permission to install the plugin.',
    ],
    'composerEnvNotSet' => [
        'ko' => 'COMPOSER_HOME 환경변수가 설정되어 있지 않습니다. :link 에서 설정할 수 있습니다.',
        'en' => 'The COMPOSER_HOME environment variable is not set. You can set it in :link ',
    ],
    'composerHomeDir' => [
        'ko' => 'COMPOSER 홈 디렉토리',
        'en' => 'Composer home directory',
    ],
    'descComposerHomeDir' => [
        'ko' => '플러그인을 설치할 때 컴포저를 사용합니다. 컴포저 캐시를 생성하기 위한 디렉토리를 지정하세요.',
        'en' => 'Use the composer when installing the plugin. Specify a directory to create the composer cache.',
    ],
    'menuDeleteCaution' => [
        'ko' => '메뉴 삭제하면 다시 복구할 수 없습니다.',
        'en' => 'When you remove the menu can not be recovered.',
    ],
    'menuDeleteCautionHaveItems' => [
        'ko' => '이 메뉴는 :count 개의 메뉴 아이템을 가지고 있습니다. <br/>메뉴 아이템을 삭제한 뒤 삭제를 다시 시도하십시오.',
        'en' => 'This menu has :count different menu items. <br/>After you delete a menu item, and then try to delete it again.',
    ],
    'menuItemDeleteCaution' => [
        'ko' => '메뉴 아이템을 삭제하면 다시 복구할 수 없습니다.',
        'en' => 'When you remove the menu item can not be recovered.',
    ],
    'menuItemDeleteSiteErrorCaution' => [
        'ko' => '메뉴를 삭제할 경우, 사이트가 정상적으로 작동하지 않을수도 있습니다.',
        'en' => 'If you remove the menu, the site may not function properly.',
    ],
    'menuItemDeleteCautionHaveItems' => [
        'ko' => '이 메뉴 아이템 하위에 :count 개의 메뉴 아이템이 존재하고 있어 삭제할 수 없습니다.',
        'en' => 'This menu item has :count different menu items. <br/>After you delete a menu item, and then try to delete it again.',
    ],
    'unableDeleteHomeMenuItem' => [
        'ko' => '홈으로 지정된 메뉴 아이템은 삭제할 수 없습니다.',
        'en' => 'Menu item assigned to Home can not be deleted.',
    ],
    'moveToPage' => [
        'ko' => '페이지로 이동',
        'en' => 'Move to page',
    ],
    'permissionSettings' => [
        'ko' => '권한 설정',
        'en' => 'Permission setting',
    ],
    'detailSettings' => [
        'ko' => '상세 설정',
        'en' => 'Detail setting',
    ],
    'msgNoDocument' => [
        'ko' => '작성된 문서가 없습니다.',
        'en' => 'No Documents.',
    ],
    'msgNoScreenshot' => [
        'ko' => '스크린샷이 없습니다.',
        'en' => 'No screenshots.',
    ],
    'msgNoUpdateChangeLog' => [
        'ko' => '작성된 업데이트 사항이 없습니다.',
        'en' => 'No update change logs.',
    ],
    'siteDefaultSettings' => [
        'ko' => '사이트 기본 설정',
        'en' => 'Site default settings',
    ],
    'siteDefaultTheme' => [
        'ko' => '기본 테마 지정',
        'en' => 'Site default theme',
    ],
    'siteDefaultThemeDescription' => [
        'ko' => '사이트에서 기본으로 출력할 데스크탑/모바일용 테마를 지정하세요. 별도로 테마를 지정하지 않은 웹페이지에서 사용됩니다.',
        'en' => 'Please specify a theme to print a specified theme. Themes can be selected for use in desktop and mobile respectively.',
    ],
    'theme' => [
        'ko' => '테마',
        'en' => 'Theme',
    ],
    'settingsTheme' => [
        'ko' => '관리페이지테마',
        'en' => 'Settings page Theme',
    ],
    'themeSettingsDescription' => [
        'ko' => '테마를 설정합니다.',
        'en' => 'Set the theme.',
    ],
    'selectThemeInstance' => [
        'ko' => '설정 선택',
        'en' => 'Select theme instance',
    ],
    'msgSelectThemeInstance' => [
        'ko' => '설정을 선택하세요.',
        'en' => 'Choose a theme instance.',
    ],
    'selectThemeInstanceDescription' => [
        'ko' => ':count 개의 저장된 설정이 있습니다.',
        'en' => 'There are :count saved settings.',
    ],
    'addNewThemeInstance' => [
        'ko' => '새 설정 추가',
        'en' => 'Add new theme instance',
    ],
    'themeInstanceName' => [
        'ko' => '설정 이름',
        'en' => 'Theme instance name',
    ],
    'changeThemeInstanceName' => [
        'ko' => '설정 이름 변경',
        'en' => 'Change theme instance name',
    ],
    'themeNotSupportEdit' => [
        'ko' => '이 테마는 편집을 지원하지 않습니다.',
        'en' => 'This theme does not support editing.',
    ],
    'confirmThemeDelete' => [
        'ko' => '삭제한 테마 설정은 되돌릴 수 없습니다. 이 테마 설정을 삭제하시겠습니까? ',
        'en' => 'You can not revert theme settings you\'ve deleted. Are you sure you want to delete this theme setting?',
    ],
    'revertContents' => [
        'ko' => '내용을 원본으로 되돌립니다.',
        'en' => 'Revert contents to original.',
    ],
    'confirmRevertContents' => [
        'ko' => '편집했던 내용을 모두 잃습니다. 원본으로 되돌리시겠습니까?',
        'en' => 'All edits are lost. Revert to original?',
    ],
    'emptyTrash' => [
        'ko' => '휴지통 비우기',
        'en' => 'Empty Trash',
    ],
    'msgNoUploadFiles' => [
        'ko' => '업로드된 파일이 없습니다.',
        'en' => 'No files uploaded.',
    ],
    'selectWidget' => [
        'ko' => '위젯 선택',
        'en' => 'Select widget',
    ],
    'selectWidgetDescription' => [
        'ko' => '원하시는 위젯을 선택하여 주십시오.',
        'en' => 'Please select the widget you want.',
    ],
    'selectWidgetSkin' => [
        'ko' => '위젯 스킨 선택',
        'en' => 'Select widget skin',
    ],
    'alertNoWidgetSkins' => [
        'ko' => '선택된 위젯에 등록된 위젯스킨이 없습니다. 위젯을 사용하려면 반드시 한개이상의 스킨이 필요합니다.',
        'en' => 'No widget skins are registered for the selected widget. One or more skins are required to use the widget.',
    ],
    'addNewInstance' => [
        'ko' => '새 설정 추가',
        'en' => 'Add new instance',
    ],
    'moveToTrash' => [
        'ko' => '휴지통으로 이동',
        'en' => 'Move to trash',
    ],
    'editorSetting' => [
        'ko' => 'Editor 설정',
        'en' => 'Editor Setting',
    ],
    'descEditorSetting' => [
        'ko' => 'Editor 설정페이지 입니다.',
        'en' => 'This page is setting for editor.',
    ],
    'editorHeight' => [
        'ko' => '에디터 높이',
        'en' => 'Editor height',
    ],
    'unit' => [
        'ko' => '단위',
        'en' => 'Unit',
    ],
    'fontSize' => [
        'ko' => '글자 크기',
        'en' => 'Font size',
    ],
    'explainFontSize' => [
        'ko' => '12px, 1em등 단위까지 포함해서 입력해주세요.',
        'en' => 'Input with unit. ex) 12px, 1em',
    ],
    'fontFamily' => [
        'ko' => '글꼴',
        'en' => 'Font family',
    ],
    'explainFontFamily' => [
        'ko' => '콤마(,)로 여러 글꼴을 지정할 수 있습니다.',
        'en' => 'Fonts are separated by a comma(,).',
    ],
    'explainStylesheet' => [
        'ko' => '에디터에 적용할 css 파일 경로를 입력하세요.',
        'en' => 'Input the css file path for editor.',
    ],
    'htmlEditPermission' => [
        'ko' => 'HTML 편집 권한',
        'en' => 'HTML permission',
    ],
    'basicToolUsePermission' => [
        'ko' => '기본 도구 사용 권한',
        'en' => 'Basic tool permission',
    ],
    'enableUpload' => [
        'ko' => '업로드 사용',
        'en' => 'Enable upload',
    ],
    'explainEnableUpload' => [
        'ko' => '에디터에서 파일을 업로드 할 수 있습니다.',
        'en' => 'You can upload the file in the editor.',
    ],
    'availableExtension' => [
        'ko' => '허용 확장자',
        'en' => 'Available extensions',
    ],
    'explainAvailableExtension' => [
        'ko' => '콤마(,)로 여러 확장자를 지정할 수 있습니다. 예) * or jpg,gif',
        'en' => 'Extensions are separated by a comma(,). ex) * or jpg,gif',
    ],
    'maxFileSize' => [
        'ko' => '파일 크기 제한',
        'en' => 'Max file size',
    ],
    'descMaxFileSize' => [
        'ko' => '하나의 파일에 대해 최고 용량을 지정할 수 있습니다.',
        'en' => 'You can specify the highest capacity for a single file.',
    ],
    'attachMaxSize' => [
        'ko' => '문서 전체 첨부 용량 제한',
        'en' => 'Total attachment size limit',
    ],
    'descAttachMaxSize' => [
        'ko' => '하나의 문서에 첨부된 모든 파일의 합산 최대 용량을 지정합니다.',
        'en' => 'Sets the maximum combined size of all files attached to one document.',
    ],
    'msgMaxFileSize' => [
        'ko' => '파일 용량은 :fileMaxSize MB를 초과할 수 없습니다. [ :uploadFileName ]',
        'en' => 'The file upload size can not exceed :fileMaxSize. [ :uploadFileName ]',
    ],
    'msgAvailableUploadingFiles' => [
        'ko' => '[:extensions] 확장자만 업로드 가능합니다. [:uploadFileName]',
        'en' => '[:extensions] extensions only upload. [:uploadFileName]',
    ],
    'msgImpossibleUploadingFiles' => [
        'ko' => '[:extensions] 확장자들은 업로드 불가능합니다. [:uploadFileName]',
        'en' => '[:extensions] extensions can not be uploaded. [:uploadFileName]',
    ],
    'uploadPermission' => [
        'ko' => '업로드 권한',
        'en' => 'Upload permission',
    ],
    'downloadPermission' => [
        'ko' => '다운로드 권한',
        'en' => 'Download permission',
    ],
    'addTools' => [
        'ko' => '추가도구',
        'en' => 'Add-tools',
    ],
    'msgLoginRequired' => [
        'ko' => '로그인이 필요합니다.',
        'en' => 'Login is required.',
    ],
    'msgAlertCaptchaAtJoin' => [
        'ko' => '현재 CAPTCHA 기능을 정상적으로 사용할 수 없습니다. CAPTCHA 설정이 정상적으로 되어 있는지 확인하십시오<br>
                            CAPTCHA 설정이 정상적이지 않을 경우, \'회원 가입 시 CAPTCHA 사용\'으로 설정하면 회원가입이 제대로 이루어지지 않습니다.',
        'en' => '',
    ],
    'masAlertCaptchaAtLogin' => [
        'ko' => '현재 CAPTCHA 기능을 정상적으로 사용할 수 없습니다. CAPTCHA 설정이 정상적으로 되어 있는지 확인하십시오<br>
                                CAPTCHA 설정이 정상적이지 않을 경우, \'로그인 시 CAPTCHA 사용\'으로 설정하면 로그인이 제대로 작동하지 않습니다.',
        'en' => '',
    ],
    'includeUserOrGroup' => [
        'ko' => '포함할 그룹 또는 사용자 (예시 : @사용자아이디, %그룹_이름)',
        'en' => 'Include User or Group (ex : @user_id, %group_name)',
    ],
    'explainIncludeUserOrGroup' => [
        'ko' => '포함할 그룹이나 사용자를 입력하세요.',
        'en' => 'Input user or group',
    ],
    'excludeUser' => [
        'ko' => '제외할 사용자 (예시 : @사용자아이디)',
        'en' => 'Exclude User (ex : @user_id)',
    ],
    'explainExcludeUser' => [
        'ko' => '제외할 사용자를 입력하세요',
        'en' => 'Input user',
    ],
    'includeVGroup' => [
        'ko' => '포함할 가상그룹',
        'en' => 'Include Virtual Group',
    ],
    'refresh' => [
        'ko' => '새로고침',
        'en' => 'Refresh',
    ],
    'enterAsShownInTheImage' => [
        'ko' => '이미지를 보이는 대로 입력해주세요.',
        'en' => 'Enter as shown in the image.',
    ],
    'automaticInputTextPrevention' => [
        'ko' => '자동입력 방지문자',
        'en' => 'Automatic input text prevention',
    ],
    'skinNotSupportSetting' => [
        'ko' => '설정을 지원하지 않는 스킨입니다.',
        'en' => 'This skin does not support settings.',
    ],
    'newVersion' => [
        'ko' => '새버전',
        'en' => 'New version',
    ],
    'confirmDeletePlugin' => [
        'ko' => '플러그인을 삭제하시겠습니까?',
        'en' => 'Do you want to delete the plugin?',
    ],
    'alertDeleteDevelopModePlugin' => [
        'ko' => '주의: 개발모드 플러그인의 경우, 플러그인 디렉토리는 삭제되지 않습니다. 플러그인 삭제후, 터미널이나 FTP에서 직접 플러그인 디렉토리를 삭제하시기 바랍니다.',
        'en' => 'Note: For development mode plugins, the plugin directory is not deleted. After deleting the plugin, please delete the plugin directory directly from the terminal or FTP.',
    ],
    'alertDeletePlugin' => [
        'ko' => '플러그인 삭제 과정은 최대 수 분이 걸릴 수 있습니다.',
        'en' => 'The plugin removal process can take up to a few minutes.',
    ],
    'alertUpdatePlugin' => [
        'ko' => '플러그인을 업데이트할 경우 의존관계에 있는 다른 플러그인이 같이 설치되거나 업데이트 될 수 있으며, 플러그인 업데이트 과정은 최대 수 분이 걸릴 수 있습니다.',
        'en' => 'If you update a plugin, other dependencies may be installed or updated together, and the plugin update process can take up to several minutes.',
    ],
    'confirmUpdatePlugin' => [
        'ko' => '플러그인을 업데이트하시겠습니까?',
        'en' => 'Do you want to update the plugin?',
    ],
    'currentInstalledVersion' => [
        'ko' => '현재 설치된 버전',
        'en' => 'Current installed version',
    ],
    'installNewPlugin' => [
        'ko' => '새 플러그인 설치',
        'en' => 'Install new Plugin',
    ],
    'installPlugin' => [
        'ko' => '플러그인 추가',
        'en' => 'Add Plugin',
    ],
    'updatePlugin' => [
        'ko' => '플러그인 업데이트',
        'en' => 'Update Plugin',
    ],
    'inputNewPluginId' => [
        'ko' => '새로 설치할 플러그인의 아이디를 입력하세요.',
        'en' => 'Enter the ID of the plugin to be newly installed.',
    ],
    'install' => [
        'ko' => '설치하기',
        'en' => 'Install',
    ],
    'installed' => [
        'ko' => '설치됨',
        'en' => 'Installed',
    ],
    'notInstalledYet' => [
        'ko' => '미설치',
        'en' => 'Not installed yet',
    ],
    'goToBuy' => [
        'ko' => '구매하러 가기',
        'en' => 'Go to buy',
    ],
    'noPlugins' => [
        'ko' => '플러그인이 없습니다.',
        'en' => 'No plugins.',
    ],
    'installingPlugin' => [
        'ko' => '플러그인을 설치 중입니다.',
        'en' => 'Installing plugin.',
    ],
    'pluginId' => [
        'ko' => '플러그인 아이디',
        'en' => 'Plugin ID',
    ],
    'alreadyProceeding' => [
        'ko' => '이미 진행중인 요청이 있습니다.',
        'en' => 'There are already proceeding requests.',
    ],
    'noPluginsSelected' => [
        'ko' => '선택된 플러그인이 없습니다.',
        'en' => 'No plugins selected.',
    ],
    'deletingPlugin' => [
        'ko' => '플러그인을 삭제중입니다.',
        'en' => 'Deleting plugin.',
    ],
    'pluginSettings' => [
        'ko' => '플러그인 설정',
        'en' => 'Plugin settings',
    ],
    'mngCellPhoneNumberValidate' => [
        'ko' => '[:attribute] 는 핸드폰 번호 형식이 아닙니다.',
        'en' => 'The [:attribute] must be a cell phone number.',
    ],
    'edited' => [
        'ko' => '편집됨',
    ],
    'resetToOrigin' => [
        'ko' => '원본으로 되돌리기',
    ],
    'accessPermission' => [
        'ko' => '접근 권한',
        'en' => 'Access permission',
    ],
    'visiblePermission' => [
        'ko' => '노출 권한',
        'en' => 'Visible permission',
    ],
    'menuItemAccessHelp' => [
        'ko' => '이 메뉴에 연결된 페이지를 열 수 있는 사용자를 지정합니다. 주소로 직접 방문할 때도 적용됩니다.',
        'en' => 'Choose who can open the linked page, including visitors who use its URL directly.',
        'ja' => 'このメニューのリンク先を開けるユーザーを指定します。URLを直接入力した場合にも適用されます。',
        'zh' => '指定谁可以访问此菜单链接的页面。直接输入网址访问时也适用。',
        'zh-TW' => '指定誰可以存取此選單連結的頁面。直接輸入網址時也適用。',
    ],
    'menuItemDirectLinkAccessHelp' => [
        'ko' => '이 설정으로는 링크 주소로 직접 방문하는 사용자를 차단할 수 없습니다. 접근 권한은 링크 대상 페이지에서 별도로 설정하세요.',
        'en' => 'This setting does not block direct visits to the linked page. Set access permissions on the destination page itself.',
        'ja' => 'この設定ではリンク先のURLへの直接アクセスは制限できません。リンク先のページで別途アクセス権限を設定してください。',
        'zh' => '此设置无法阻止用户通过网址直接访问链接的目标页面。请在目标页面单独设置访问权限。',
        'zh-TW' => '此設定無法阻止使用者透過網址直接存取連結的目標頁面。請在目標頁面另行設定存取權限。',
    ],
    'menuItemVisibilityHelp' => [
        'ko' => '메뉴 목록에서 이 항목을 볼 수 있는 사용자를 지정합니다. 메뉴를 숨겨도 페이지 접근은 차단되지 않습니다.',
        'en' => 'Choose who sees this item in the menu. Hiding it does not block access to the page.',
        'ja' => 'メニューにこの項目を表示するユーザーを指定します。非表示にしてもページへのアクセスは制限されません。',
        'zh' => '指定谁可以在菜单中看到此项。隐藏菜单项不会阻止访问页面。',
        'zh-TW' => '指定誰可以在選單中看到此項目。隱藏選單項目不會阻止存取頁面。',
    ],
    'menuItemModulePermissionHelp' => [
        'ko' => '게시글 읽기·쓰기 등 모듈별 권한은 여기서 바뀌지 않습니다. 해당 게시판이나 모듈의 권한 설정에서 변경하세요.',
        'en' => 'These settings do not change module permissions. Set permissions such as reading and writing posts in the board or module settings.',
        'ja' => '投稿の閲覧・作成などの権限はここでは変更されません。各掲示板またはモジュールの権限設定で変更してください。',
        'zh' => '这里的设置不会更改模块权限。请在相应的论坛或模块中设置阅读和发布帖子等权限。',
        'zh-TW' => '這裡的設定不會變更模組權限。請在對應的討論區或模組中設定閱讀及發表文章等權限。',
    ],
    'needAuthForEditingTheme' => [
        'ko' => '테마를 편집하려면 비밀번호 인증을 한번 더 거쳐야 합니다.',
    ],
    'enterPasswordForEditingTheme' => [
        'ko' => '테마 편집은 보안상 비밀번호 인증이 필요합니다. 로그인 한 계정의 비밀번호를 입력해주세요.',
    ],
    'editDashboard' => [
        'ko' => '대시보드 편집',
        'en' => 'Edit Dashboard',
    ],
    'additionalInfo' => [
        'ko' => '부가 정보',
        'en' => 'additional information',
    ],
    'accountAlreadyExists' => [
        'ko' => '이미 등록된 계정정보입니다.',
        'en' => 'Account already exists.',
    ],
    'alreadyConfirmedEmail' => [
        'ko' => '이미 인증된 이메일입니다.',
        'en' => 'Already Confirmed email.',
    ],
    'cannotDeleteMainEmailOfUser' => [
        'ko' => '대표이메일은 삭제할 수 없습니다.',
        'en' => 'Cannot delete main email of user',
    ],
    'cannotLeaveHaveSuperRatingUser' => [
        'ko' => '최고 관리자 등급의 회원은 탈퇴할 수 없습니다.',
        'en' => 'Users of the super rating can not be dismissed.',
    ],
    'SameAsMainEmail' => [
        'ko' => '기존 대표 이메일과 동일합니다.',
        'en' => 'Same as main email.',
    ],
    'emailAlreadyExists' => [
        'ko' => '이미 존재하는 이메일입니다.',
        'en' => 'Email already exists',
    ],
    'displayNameAlreadyExists' => [
        'ko' => '이미 사용중인 회원 이름입니다.',
        'en' => 'Display name already exists.',
    ],
    'usableEmailAddress' => [
        'ko' => '사용 가능한 이메일 주소입니다.',
        'en' => 'This is a usable Email.',
    ],
    'invalidDisplayName' => [
        'ko' => '회원 :displayName 형식이 잘못되었습니다.',
        'en' => 'The :displayName format is invalid.',
    ],
    'usableDisplayName' => [
        'ko' => '사용 가능한 :displayName입니다.',
        'en' => 'This is a usable :displayName.',
    ],
    'usableLoginId' => [
        'ko' => '사용 가능한 아이디입니다.',
        'en' => 'This is a usable login id.',
    ],
    'cannotDeleteSuperUser' => [
        'ko' => '최고 권한을 가진 회원은 삭제할 수 없습니다.',
        'en' => 'Can not delete the user having \'super\' rating',
    ],
    'emailNotFound' => [
        'ko' => '존재하지 않는 이메일입니다.',
        'en' => 'Email not Found.',
    ],
    'EmailNotExistOrAlreadyConfirmed' => [
        'ko' => '존재하지 않거나 이미 승인된 이메일입니다.',
        'en' => 'Email does not exist or has already been Confirmed.',
    ],
    'invalidConfirmationCode' => [
        'ko' => '인증코드가 틀렸습니다.',
        'en' => 'Invalid confirmation code.',
    ],
    'confirmed' => [
        'ko' => '인증되었습니다.',
        'en' => 'Confirmed.',
    ],
    'invalidConfirmationCodeCheckAndRetry' => [
        'ko' => '인증코드가 틀렸습니다. 인증 코드를 확인하시고 다시 입력해주세요.',
        'en' => 'Invalid confirmation code. Please check the confirmation code and retry it.',
    ],
    'joinNotAllowed' => [
        'ko' => '관리자가 회원가입을 허용하지 않습니다.',
        'en' => 'Join not allowed by Administrator',
    ],
    'pendingEmailAlreadyExists' => [
        'ko' => '이미 인증 요청중인 이메일이 있습니다.',
        'en' => 'Pending email already exists.',
    ],
    'pendingEmailNotExists' => [
        'ko' => '인증 요청중인 이메일이 없습니다.',
        'en' => 'Pending email not exists.',
    ],
    'userNotFound' => [
        'ko' => '해당 회원을 찾을 수 없습니다.',
        'en' => 'User not found.',
    ],
    'adminAuth' => [
        'ko' => '관리자 인증',
        'en' => 'Administrator authentication',
    ],
    'msgAdminAuth' => [
        'ko' => '요청하신 페이지에 접근하기 위해서는 별도의 관리자 암호를 입력하셔야 합니다.',
        'en' => 'You will need to enter a separate administrator password to access the requested page.',
    ],
    'msgAdminAuthDetail' => [
        'ko' => '권한을 가진 관리자일지라도 보안상 중요한 페이지에 접근하기 위해서는 별도의 관리자 암호를 입력하셔야 합니다. 관리자 암호는 사이트 최고 관리자에게 문의하십시오.',
        'en' => 'Even if you are an authorized administrator, you will need to enter a separate administrator password in order to access pages that are sensitive to security. Contact your site administrator for an administrator password.',
    ],
    'adminLog' => [
        'ko' => '관리자 접근 로그',
        'en' => 'Administrator access log',
    ],
    'authenticate' => [
        'ko' => '인증하기',
        'en' => 'Authenticate',
    ],
    'id' => [
        'ko' => '아이디',
        'en' => 'ID',
    ],
    'label' => [
        'ko' => '라벨',
        'en' => 'Label',
    ],
    'dynamicFieldLabelDetailTitle' => [
        'ko' => '라벨상세설명',
        'en' => 'Label detail description',
    ],
    'dynamicFieldLabelDetailDescription' => [
        'ko' => '입력 폼 안에 노출되는 내용입니다.',
        'en' => 'This is the content that is exposed in the input form.',
    ],
    'dynamicFieldIdDescription' => [
        'ko' => '아이디는 데이터 사용 및 저장의 키워드로 사용 됩니다.  2~20자 영문, 숫자로 입력합니다.',
        'en' => 'IDs are used as keywords for data usage and storage. Enter 2 to 20 alphanumeric characters.',
    ],
    'dynamicFieldLabelDescription' => [
        'ko' => '입력 폼, 데이터 출력할 때 사용자에게 어떤 내용인지 알려주기 위해 사용 됩니다.',
        'en' => 'Labels are used to tell the user what to expect when typing an input form.',
    ],
    'dynamicFieldUseDescription' => [
        'ko' => '입력을 더이상 사용하지 않을 경우 체크를 해제합니다.',
        'en' => 'Clear the check box if you no longer want to use the input.',
    ],
    'dynamicFieldRequiredDescription' => [
        'ko' => '사용자 필수 입력을 해야할 경우 체크합니다.',
        'en' => 'Check if user input is required.',
    ],
    'dynamicFieldSearchableDescription' => [
        'ko' => '확장 필드의 값으로 검색이 가능하도록 할 경우 체크합니다.',
        'en' => 'Check this to enable searching by dynamic field value.',
    ],
    'searchable' => [
        'ko' => '검색 가능',
        'en' => 'Searchable',
    ],
    'inputRequired' => [
        'ko' => '입력 필수',
        'en' => 'Input required',
    ],
    'validation' => [
        'df_id' => [
            'ko' => ':attribute은(는) 영문으로 시작하고 영문, 숫자, 언더스코어(_) 만 포함할 수 있습니다.',
            'en' => 'The :attribute may begin with letters and only contain letters, numbers, and underscores.',
        ],
    ],
    'moveToParentSettingPage' => [
        'ko' => '부모 설정 페이지로 이동',
        'en' => 'Move to parent setting page',
    ],
    'acceptTerms' => [
        'ko' => '이용약관 동의',
        'en' => 'Accept terms and conditions',
    ],
    'descAcceptTerms' => [
        'ko' => '이용약관 동의 체크박스입니다.',
        'en' => 'This is a checkbox for accepting terms and conditions.',
    ],
    'captcha' => [
        'ko' => '캡차',
        'en' => 'CAPTCHA',
    ],
    'descCaptcha' => [
        'ko' => 'CAPTCHA 입력 폼입니다. CAPTCHA 설정이 정상적으로 되어 있어야 사용 할 수 있습니다.',
        'en' => 'This is a CAPTCHA. CAPTCHA setting should be done properly before use.',
    ],
    'msgFailToPassCAPTCHA' => [
        'ko' => '자동입력 방지 기능을 통과하지 못했습니다.',
        'en' => 'Fail to pass CAPTCHA.',
    ],
    'defaultInfo' => [
        'ko' => '기본정보',
        'en' => 'Default information',
    ],
    'enterDefaultInfo' => [
        'ko' => '기본 정보 입력',
        'en' => 'Enter required information',
    ],
    'descDefaultInfo' => [
        'ko' => '기본정보(이메일, 이름, 비밀번호) 입력 폼입니다.',
        'en' => 'This is a form to enter email, name and password.',
    ],
    'descAdditionalInfo' => [
        'ko' => '추가된 확장필드들의 입력 폼입니다.',
        'en' => 'This is a form to extended field added.',
    ],
    'emailConfirmationCode' => [
        'ko' => '이메일 인증번호',
        'en' => 'Confirmation code',
    ],
    'descEmailConfirmationCode' => [
        'ko' => '인증번호를 입력하는 폼입니다. 이메일 인증시에만 출력됩니다.',
        'en' => 'Enter the confirmation code to verify your email address.',
    ],
    'msgTokenIsInvalid' => [
        'ko' => '유효기간이 만료되었거나 정상적인 토큰이 아닙니다. 다시 인증 받으시기 바랍니다.',
        'en' => 'Token is invalid. Please re-verify',
    ],
    'msgUnknownTokenForSignUp' => [
        'ko' => '잘못된 가입 토큰입니다.',
        'en' => 'Unknown token for Sign up.',
    ],
    'enterAdditionalInfo' => [
        'ko' => '부가 정보 입력',
        'en' => 'Enter additional information',
    ],
    'descEnterAdditionalInfo' => [
        'ko' => '사이트를 이용하기 위해서 다음 정보를 등록하여야 합니다.',
        'en' => 'To use the site, you must register the following information.',
    ],
    'verified' => [
        'ko' => '인증되었습니다.',
        'en' => 'Verified.',
    ],
    'msgAccountNotFoundOrDisabled' => [
        'ko' => '입력한 정보에 해당하는 계정을 찾을 수 없거나 사용 중지 상태인 계정입니다.',
        'en' => 'Account is either not found or is disabled.',
    ],
    'msgInvalidPassword' => [
        'ko' => '입력한 암호가 틀렸습니다.',
        'en' => 'Password is invalid.',
    ],
    'allUserCount' => [
        'ko' => '전체 회원 수',
        'en' => 'Number of users',
    ],
    'searchUserCount' => [
        'ko' => '검색된 회원 수',
        'en' => 'Number of users found',
    ],
    'allRating' => [
        'ko' => '전체 등급',
        'en' => 'All Rating',
    ],
    'enterStartDate' => [
        'ko' => '시작 날짜 (2018-01-01)',
        'en' => 'start date (2018-01-01)',
    ],
    'enterEndDate' => [
        'ko' => '종료 날짜 (2018-01-01)',
        'en' => 'end date (2018-01-01)',
    ],
    'createWidgetBox' => [
        'ko' => '위젯박스 생성',
        'en' => 'Create Widget Box',
    ],
    'editWidgetBox' => [
        'ko' => '위젯박스 편집',
        'en' => 'Edit Widget Box',
    ],
    'doEditWidgetBox' => [
        'ko' => '위젯박스를 편집합니다.',
        'en' => 'Edit the Widget Box',
    ],
    'widgetSkinUnavailable' => [
        'ko' => '현재 이 위젯을 표시할 수 없습니다.',
        'en' => 'This widget is currently unavailable.',
    ],
    'notFoundWidgetBox' => [
        'ko' => '위젯박스[:id]를 찾을 수 없습니다.',
        'en' => 'Could not find widget box [:id]',
    ],
    'widgetBoxName' => [
        'ko' => '박스명',
        'en' => 'Box name',
    ],
    'createNow' => [
        'ko' => '바로생성',
        'en' => 'Create Now',
    ],
    'wasCreated' => [
        'ko' => '생성되었습니다.',
        'en' => 'Was created',
    ],
    'addRow' => [
        'ko' => '열 추가',
        'en' => 'Add Row',
    ],
    'addCell' => [
        'ko' => '셀 추가',
        'en' => 'Add Cell',
    ],
    'addOption' => [
        'ko' => '옵션 추가',
        'en' => 'Add option',
    ],
    'addWidget' => [
        'ko' => '위젯 추가',
        'en' => 'Add Widget',
    ],
    'cellManagement' => [
        'ko' => '셀 관리',
        'en' => 'Cell Management',
    ],
    'widgetManagement' => [
        'ko' => '위젯 관리',
        'en' => 'Widget Management',
    ],
    'widgetSettings' => [
        'ko' => '위젯 설정',
        'en' => 'Widget settings',
    ],
    'widgetTitle' => [
        'ko' => '위젯 제목',
        'en' => 'Widget title',
    ],
    'editArea' => [
        'ko' => '편집 영역',
        'en' => 'Edit Area',
    ],
    'specWhoCanEditWidgetBox' => [
        'ko' => '위젯박스를 편집할 수 있는 사용자를 지정합니다.',
        'en' => 'Specifies who can edit the widget box.',
    ],
    'descPresenter' => [
        'ko' => '설정된 레아아웃을 표현할 프리젠터를 선택합니다. 프리젠터에 따라 지원되는 셀 분할 제한이 다를 수 있습니다.',
        'en' => 'Select the presenter to represent the set layout. Supported cell partitioning limits may vary depending on the presenter.',
    ],
    'descDeviceMode' => [
        'ko' => '각각의 디바이스에서 표현될 레이아웃을 확인할 수 있습니다.',
        'en' => 'You can see the layout to be represented on each device.',
    ],
    'descCellManagement' => [
        'ko' => '편집영역에 열 또는 셀 레이아웃을 추가하거나 디바이스에 따른 셀의 레이아웃 옵션을 추가할 수 있습니다.',
        'en' => 'You can add a row or cell layout to the edit area, or you can add cell layout options to the device mode.',
    ],
    'descWidgetManagement' => [
        'ko' => '위젯을 추가할 셀을 선택한 후 위젯 추가 버튼을 클릭하여 설정을 등록하면 위젯이 추가됩니다.',
        'en' => 'Select a cell to add the widget and click the Add Widget button to register the setting and the widget will be added.',
    ],
    'descEditArea' => [
        'ko' => '생성된 위젯은 drag & drop 으로 순서를 변경하거나  다른셀로 이동이 가능합니다. 셀을 클릭하여 선택하거나 삭제가 가능합니다.',
        'en' => 'The created widget can be reordered by drag & drop or moved to another cell. You can click the cell to select it or delete it.',
    ],
    'subCategoryDestroy' => [
        'ko' => '하위 카테고리까지 삭제',
        'en' => 'Delete to sub category',
    ],
    'needSiteTokenToViewListOfPurchased' => [
        'ko' => '스토어에서 구매시 사용한 사이트토큰 정보를 저장해야 구매한 플러그인 목록을 볼 수 있습니다. :link',
        'en' => 'you need site token to view the list of purchased. :link',
    ],
    'needSiteTokenToViewListOfPurchasedStore' => [
        'ko' => '스토어에서 구매시 사용한 사이트토큰 정보를 저장해야 구매한 플러그인 목록을 볼 수 있습니다. :link',
        'en' => 'you need site token to view the list of purchased. :link',
    ],
    'moveToSetting' => [
        'ko' => '설정하러 가기',
        'en' => 'Move to setting',
    ],
    'InvalidSiteTokenInformation' => [
        'ko' => '사이트 토큰 정보가 잘못되었습니다.',
        'en' => 'Invalid site token information.',
    ],
    'descSiteToken' => [
        'ko' => '<a href="https://store.xpressengine.io" target="_blank">XE3 공식 자료실</a>에 등록하신 사이트의 토큰을 입력하세요. 자료실에서 구매한 유료 플러그인을 설치할 때 필요합니다.',
        'en' => 'Please enter the token of the site registered in the <a href="https://store.xpressengine.io" target="_blank">XE3 official store</a>. Required when installing paid plugins purchased from the store.',
    ],
    'descSiteXehubToken' => [
        'ko' => '<a href="https://store.xehub.io" target="_blank">XE3 공식 자료실</a>에 등록하신 사이트의 토큰을 입력하세요. 자료실에서 구매한 유료 플러그인을 설치할 때 필요합니다.',
        'en' => 'Please enter the token of the site registered in the <a href="https://store.xehub.io" target="_blank">XE3 official store</a>. Required when installing paid plugins purchased from the store.',
    ],
    'descStorageSpaceLimit' => [
        'ko' => '파일수가 많은 파일형식(확장자) 순으로 출력됩니다. 출력할 파일형식의 목록수를 지정하십시오.',
        'en' => 'Files are output in order of file type (extension) with a large number of files. Specify the number of lists of file types to output.',
    ],
    'descDownloadRankLimit' => [
        'ko' => '다운로드수가 많은 파일 순으로 출력됩니다. 출력할 파일의 목록수를 지정하십시오.',
        'en' => 'Files are output in order of the number of downloads. Specify the number of lists of files to output.',
    ],
    'notHavePermissionToEditFile' => [
        'ko' => '파일을 수정할 권한이 없습니다.',
        'en' => 'Do not have permission to edit the file.',
    ],
    'msgMaintenanceMode' => [
        'ko' => '공사중!',
        'en' => 'We will back soon!',
    ],
    'componentNotRegisteredProperly' => [
        'ko' => '정상적으로 등록되지 않은 컴포넌트가 있습니다. XE가 정상적으로 작동하지 않을 수 있습니다.',
        'en' => 'Some components are not registered properly. XE may not operate normally.',
    ],
    'iniOptionOff' => [
        'ko' => ':option 설정이 꺼져있습니다.',
        'en' => 'The :option setting is off.',
    ],
    'turnOnIniOptionForUpdate' => [
        'ko' => '업데이트하려면 php.ini 파일에서 :option 설정을 켜야 합니다.',
        'en' => 'To update, you must turn on the :option setting in the php.ini file.',
    ],
    'descUpdatePlugins' => [
        'ko' => '플러그인을 업데이트합니다. 업데이트하는 플러그인에서 의존하는 다른 플러그인이 같이 설치될 수 있습니다. 업데이트 과정은 수분이상 소요될 수 있습니다.',
        'en' => 'Update the plugin. Other plugins that depend on the plugin you are updating may be installed together. The update process may take more than a few minutes.',
    ],
    'noPluginsToUpdate' => [
        'ko' => '업데이트할 플러그인이 없습니다.',
        'en' => 'No plugins to update.',
    ],
    'selectedPlugins' => [
        'ko' => '선택한 플러그인',
        'en' => 'Selected plugins',
    ],
    'popular' => [
        'ko' => '인기',
        'en' => 'Popular',
    ],
    'purchasedPlugins' => [
        'ko' => '구매한 플러그인',
        'en' => 'Purchased plugins',
    ],
    'loadingForStatus' => [
        'ko' => '진행상태를 불러오고 있습니다.',
        'en' => 'Loading for status',
    ],
    'operation' => [
        'ko' => '작업',
        'en' => 'Operation',
    ],
    'recentOperation' => [
        'ko' => '최근 작업',
        'en' => 'Recent operation',
    ],
    'changeHistory' => [
        'ko' => '변경 내역',
        'en' => 'Change history',
    ],
    'failureHistory' => [
        'ko' => '실패 내역',
        'en' => 'Failure history',
    ],
    'deleteHistory' => [
        'ko' => '내역 삭제',
        'en' => 'Delete history',
    ],
    'accessLog' => [
        'ko' => '액세스 로그',
        'en' => 'Access log',
    ],
    'types' => [
        'ko' => '유형',
        'en' => 'Types',
    ],
    'msgCoreInstalled' => [
        'ko' => '현재 XE3 :version 버전이 정상적으로 설치되어 있습니다.',
        'en' => 'XE3 :version is installed correctly.',
    ],
    'updatingTo' => [
        'ko' => ':version 으로 업데이트 중입니다.',
        'en' => 'Updating to :version',
    ],
    'newCoreDownloaded' => [
        'ko' => '새로운 버전의 XE가 다운로드 되었습니다.',
        'en' => 'A new version of XE has been downloaded.',
    ],
    'alertUpdateCore' => [
        'ko' => 'XE를 업데이트합니다. 최대 수분이 소요될 수 있습니다.',
        'en' => 'Update XE. It may take up to several minutes.',
    ],
    'confirmUpdate' => [
        'ko' => '업데이트하시겠습니까?',
        'en' => 'Do you want to update?',
    ],
    'downloadedVersion' => [
        'ko' => '다운로드된 버전',
        'en' => 'Downloaded Version',
    ],
    'doNotRun' => [
        'ko' => '실행 안 함',
        'en' => 'Do not run',
    ],
    'checkIfAlreadyRunComposer' => [
        'ko' => '이미 직접 composer update를 실행한 경우 체크하십시오.',
        'en' => 'Check if you have already run the composer update yourself.',
    ],
    'connectedAccount' => [
        'ko' => '연결 계정',
        'en' => 'Connected Account',
    ],
    'choose' => [
        'ko' => '선택하세요.',
        'en' => 'Choose.',
    ],
    'msgUnableToChangeStatusForSuperUser' => [
        'ko' => '하나의 최고 관리계정은 등급 또는 상태 변경이 불가합니다.',
        'en' => 'You can not change a rating or status for one super management account.',
    ],
    'vendor' => [
        'ko' => '공급자',
        'en' => 'Vendor',
    ],
    'namespace' => [
        'ko' => '네임스페이스',
        'en' => 'Namespace',
    ],
    'class' => [
        'ko' => '클래스',
        'en' => 'Class',
    ],
    'directInput' => [
        'ko' => '직접입력',
        'en' => 'direct input',
    ],
    'selectPluginWillLocated' => [
        'ko' => ':name이(가) 위치할 플러그인을 선택하세요.',
        'en' => 'Select the plugin where :name will be located.',
    ],
    'selectTargetIDToCreateSkin' => [
        'ko' => '스킨을 생성할 대상의 ID를 선택하세요.',
        'en' => 'Select the ID of the target to create the skin.',
    ],
    'import' => [
        'ko' => '가져오기',
        'en' => 'Import',
    ],
    'applyMultiLangInFileToSystem' => [
        'ko' => '코어, 플러그인에 파일로 정의된 다국어를 시스템에 적용시킵니다.',
        'en' => 'Multi-language defined in the Core or Plugin file to the system.',
    ],
    'ifCheckOverwriteLangContents' => [
        'ko' => '옵션을 체크하면 기존에 등록된 내용을 모두 덮어씁니다.',
        'en' => 'If checked, overwrites all existing registered contents.',
    ],
    'enterPathFromRootWhenFileInSpecificPath' => [
        'ko' => '파일이 특별한 곳에 있다면 프로젝트 루트로 부터의 경로를 입력해야 합니다.',
        'en' => 'If the file is in a specific path, you must enter the path from the project root.',
    ],
    'alpha' => [
        'ko' => '영문자',
        'en' => 'letters',
    ],
    'numeric' => [
        'ko' => '숫자',
        'en' => 'numbers',
    ],
    'specialChar' => [
        'ko' => '특수문자',
        'en' => 'special characters',
    ],
    'lenMin' => [
        'ko' => '최소 :len자',
        'en' => 'least :len characters',
    ],
    'passwordMustBe' => [
        'ko' => '비밀번호는 [:requires]를 포함해야 합니다.',
        'en' => 'The Password must be contain [:requires]',
    ],
    'descUploadMaxFilesize' => [
        'ko' => ':fileMaxSize은(는) upload_max_filesize와 :attachMaxSize보다 클 수 없습니다.',
        'en' => ':fileMaxSize can not be greater than upload_max_filesize and :attachMaxSize.',
    ],
    'descPostMaxSize' => [
        'ko' => 'post_max_size가 upload_max_filesize보다 작을 경우 파일 업로드가 정상적으로 동작하지 않을 수 있습니다.',
        'en' => 'If post_max_size is less than upload_max_filesize, file upload may not operate normally.',
    ],
    'pluginError' => [
        'ko' => '플러그인 오류',
        'en' => 'Plugin error',
    ],
    'errorPluginWasDeactivated' => [
        'ko' => '오류가 발생하여 :name 플러그인이 비활성화 되었습니다.',
        'en' => 'An error occurred and the :name plugin was disabled.',
    ],
    'pluginRequires' => [
        'ko' => '필요한 플러그인',
        'en' => 'Requires',
    ],
    'pluginRequiredBy' => [
        'ko' => '이 플러그인을 쓰는 항목',
        'en' => 'Required by',
    ],
    'pluginDirectDependency' => [
        'ko' => '직접',
        'en' => 'Direct',
    ],
    'pluginIndirectDependency' => [
        'ko' => '간접',
        'en' => 'Indirect',
    ],
    'pluginVersionConstraint' => [
        'ko' => ':name 요구 버전: :version',
        'en' => 'Required version of :name: :version',
    ],
    'storePluginRequirementsUnknown' => [
        'ko' => '마켓에서 의존성 정보를 제공하지 않습니다.',
        'en' => 'Dependency information is unavailable from the marketplace.',
    ],
    'pluginRequiredVerHigherThanCurrentCore' => [
        'ko' => '플러그인의 요구버전(:ver 이상)이 설치된 XE버전보다 높습니다. 정상적으로 사용하려면 :action를 하세요.',
        'en' => 'The required version of the plugin (:ver or higher) is higher than the installed version of XE. :action for normal use.',
    ],
    'viewDetails' => [
        'ko' => '상세보기',
        'en' => 'View Details',
    ],
    'dependencies' => [
        'ko' => '의존성',
        'en' => 'Dependencies',
    ],
    'renew' => [
        'ko' => '갱신',
        'en' => 'Renew',
    ],
    'pluginUnableToDependenciesRenew' => [
        'ko' => ':name 플러그인은 의존성 갱신을 할 수 없습니다.',
        'en' => 'The :name plugin unable to update dependencies.',
    ],
    'startingOperation' => [
        'ko' => '작업이 시작되었습니다.',
        'en' => 'Starting operation.',
    ],
    'siteDefaultSettingsDescription' => [
        'ko' => 'XE3의 기본적인 SEO설정과 웹마스터 설정을 할 수 있습니다. <br/> XE Store에서 할당받은 Token과 Composer 홈 디렉토리를 입력해, 플러그인을 쉽게 설치할 수 있게 도와줍니다.',
        'en' => 'You can do basic SEO settings and webmaster setup of XE3. <br/> Enter the Token and Composer home directories assigned by the XE Store to help you install plug-ins easily.',
    ],
    'siteSettingDefaultSettingDescription' => [
        'ko' => '사이트의 이름, 주소, 파비콘과 같은 기본적인 설정을 할 수 있습니다.',
        'en' => 'You can make basic settings like site name, address, and favicon.',
    ],
    'siteSettingDetailSettingDescription' => [
        'ko' => '기본 설정 외의 검색 관련 SEO 설정을 할 수 있으며, 미리보기를 통해 결과를 예측할 수 있습니다. <br/>입력하지 않은 공간은 빈 공간으로 노출될 수 있습니다.',
        'en' => 'You can set search-related SEO settings other than the default settings, and you can preview the results by previewing them. <br/>Unused spaces can be exposed as empty spaces.',
    ],
    'inputSiteNameDescription' => [
        'ko' => '사이트의 이름을 입력해주세요, 메일 폼 등에서 사이트의 이름으로 출력됩니다.',
        'en' => 'Please enter the name of the site, the name of the site in the mail form will be output.',
    ],
    'siteAddressDescription' => [
        'ko' => 'http:// 또는 https:// 를 제외한 사이트 주소(도메인)을 입력해주세요.',
        'en' => 'Please enter the site address (domain) excluding http:// or https://.',
    ],
    'siteSettingFaviconDescription' => [
        'ko' => '정사각형 ICO, PNG, JPG 파일을 업로드하세요. (16×16 또는 32×32 권장)',
        'en' => 'Upload a square ICO, PNG, or JPG file (16×16 or 32×32 recommended).',
    ],
    'siteSettingBrowserTitleDescription' => [
        'ko' => '메타 태그의 title 항목에 입력될 브라우저 제목을 입력해주세요. (제목 - 부제목) 형태로 나타납니다.',
        'en' => 'Please enter the title of the browser to be entered in the title field of the meta tag. (Title - subtitle).',
    ],
    'siteSettingBrowserSubTitleDescription' => [
        'ko' => '메타 태그의 title 항목에 입력될 브라우저 부제목을 입력해주세요. (제목 - 부제목) 형태로 나타납니다.',
        'en' => 'Please enter the browser subtitle to be entered in the title of the meta tag. (Title - subtitle).',
    ],
    'siteSettingSiteDescription' => [
        'ko' => '메타 태그의 Description 항목에 입력될 사이트 설명을 입력해주세요.',
        'en' => 'Please enter a description of the site to be entered in the Description field of the meta tag.',
    ],
    'siteSettingKeywordDescription' => [
        'ko' => '메타 태그의 Keyword 항목에 입력될 사이트 키워드를 입력해주세요.',
        'en' => 'Please enter a keyword of the site to be entered in the Keyword field of the meta tag.',
    ],
    'siteSettingImageDescription' => [
        'ko' => 'SNS 또는 외부 페이지에 링크시 보여질 대표 이미지를 업로드해주세요. (1200*630, 600*315, 200*200)',
        'en' => 'Please upload a representative image to be displayed when linking to SNS or an external page. (1200 * 630, 600 * 315, 200 * 200)',
    ],
    'siteSettingWebmasterNameDescription' => [
        'ko' => '웹사이트에서 발신하는 이메일의 발신자 이름입니다.',
        'en' => 'The sender\'s name of the email from your website.',
    ],
    'siteSettingWebmasterEmailAddressDescription' => [
        'ko' => '웹사이트에서 발신하는 이메일의 발신 주소입니다.',
        'en' => 'The From address of emails from websites.',
    ],
    'pluginInstallSetting' => [
        'ko' => '플러그인 설치 설정',
        'en' => 'Plugin installation settings',
    ],
    'siteSettingInputTokenDescription' => [
        'ko' => 'XE Store에서 발급받은 사이트의 토큰을 입력하세요, 자료실에서 구매한 유료 플러그인을 설치할 때 필요합니다.',
        'en' => 'Enter the token of the site you have received from the XE Store, required to install the paid plugin purchased from the archive.',
    ],
    'siteSettingSEOPreview' => [
        'ko' => 'SEO 설정 미리보기 (검색 엔진)',
        'en' => 'SEO settings preview (Search engine)',
    ],
    'siteSettingSNSPreview' => [
        'ko' => 'SNS 미리보기',
        'en' => 'SNS preview',
    ],
    'siteSettingBrowserNotSupport' => [
        'ko' => '현재 브라우저는 대표 사진 변경 시 <br>이미지 미리보기를 지원하지 않습니다.',
        'en' => 'Currently, browsers do not support previewing images when changing a representative picture.',
    ],
    'siteSettingSEOInputDescription' => [
        'ko' => '사이트 설명을 입력해주세요.',
        'en' => 'Please enter a description of the site.',
    ],
    'siteSettingFaviconPreviewDescription' => [
        'ko' => '등록되어 있는 파비콘을 보여주거나, 새로 등록할 파비콘을 미리 볼 수 있습니다.',
        'en' => 'You can show the registered favicon or preview the new favicon to register.',
    ],
    'custom' => [
        'ko' => '커스텀',
        'en' => 'Custom',
    ],
    'beMaintenanceModeWhileUpdating' => [
        'ko' => '업데이트되는 동안 유지관리 모드가 됩니다.',
        'en' => 'While in the updating, it is in maintenance mode.',
    ],
    'returnToNormalWhenUpdateComplete' => [
        'ko' => '업데이트가 완료되는대로 사이트가 정상으로 돌아올 것 입니다.',
        'en' => 'Once the update is complete, the site will return to normal.',
    ],
    'installing' => [
        'ko' => '설치 중',
        'en' => 'Installing',
    ],
    'updating' => [
        'ko' => '업데이트 중',
        'en' => '',
    ],
    'removing' => [
        'ko' => '삭제 중',
        'en' => 'Removing',
    ],
    'availableUpdatedCoreVersion' => [
        'ko' => '업데이트된 버전의 XE를 사용할 수 있습니다.',
        'en' => 'An updated version of XE is available.',
    ],
    'takeUpSeveralMinutes' => [
        'ko' => '최대 수분이 소요될 수 있습니다.',
        'en' => 'It may take up to several minutes.',
    ],
    'updateNow' => [
        'ko' => '지금 업데이트',
        'en' => 'Update now',
    ],
    'checkIfFinalizingUpdateToDownloadedVersion' => [
        'ko' => '이미 다운로드된 버전으로 업데이트를 마무리하는 경우 체크하십시오.',
        'en' => 'Check this if you are finalizing the update to a previously downloaded version.',
    ],
    'coreVersionNotCorrect' => [
        'ko' => '코어 버전정보가 정상적이지 않습니다.',
        'en' => 'Core version is not correct.',
    ],
    'notWorkNormallyIfVersionChangedRandomly' => [
        'ko' => '임의로 버전정보가 변경된 경우 정상적으로 동작하지 않을 수 있습니다.',
        'en' => 'If the version is changed randomly, it may not work normally.',
    ],
    'coreReleaseCheck' => [
        'ko' => '코어 업데이트 확인',
        'en' => 'Core update check',
    ],
    'coreReleaseIndexBehind' => [
        'ko' => '배포 목록의 최신 버전(:version)이 다운로드된 버전보다 낮습니다. 목록 갱신이 늦어질 수 있으니 나중에 다시 확인해 주세요.',
        'en' => 'The latest listed release (:version) is older than the downloaded version. The release list may be out of date. Please check again later.',
    ],
    'coreReleaseCheckFailed' => [
        'ko' => '코어 배포 목록을 확인할 수 없습니다. 나중에 다시 시도해 주세요.',
        'en' => 'Could not check the core release list. Please try again later.',
    ],
    'pluginReleaseCheckFailed' => [
        'ko' => '플러그인 업데이트를 확인할 수 없습니다. 나중에 다시 시도해 주세요.',
        'en' => 'Could not check for plugin updates. Please try again later.',
    ],
    'latestVersionOfCoreInstalled' => [
        'ko' => '현재 최신버전의 XE가 설치되어 있습니다.',
        'en' => 'You have a latest version of XE installed.',
    ],
    'recentUpdate' => [
        'ko' => '최근 업데이트',
        'en' => 'Recent update',
    ],
    'adminSiteDisableCoreWebUpdate' => [
        'ko' => '관리자사이트에서 업데이트 기능을 지원하지 않습니다.',
        'en' => 'Admin-site does not support the update function.',
    ],
    'developerSetupDisableCoreWebUpdate' => [
        'ko' => '웹사이트 개발자가 업데이트 설정을 사용할 수 없도록 했습니다.',
        'en' => 'The website developer has disabled the update settings.',
    ],
    'findOutDisableCoreWebUpdate' => [
        'ko' => '관리자사이트에서 업데이트 기능을 사용해야할 경우 :option 설정에 대해서 알아보십시오.',
        'en' => 'If you need to use the update function on the admin-site, please find out about the :option setting.',
    ],
    'checkHereForceCoreWebUpdate' => [
        'ko' => '업데이트를 강제 실행하려면 여기를 체크하십시오.',
        'en' => 'Check here if you want to force an update.',
    ],
    'selectPluginToUpdateAndClick' => [
        'ko' => '아래 플러그인의 새버전이 있습니다. 업데이트를 할 플러그인을 확인하시고 "플러그인 업데이트"를 누르세요.',
        'en' => 'There is a new version of the plugin below. Check the plugin to update and click "Update Plugin".',
    ],
    'updateVersion' => [
        'ko' => '업데이트 버전',
        'en' => 'Update version',
    ],
    'siteSettingMailingDefaultSetting' => [
        'ko' => '메일링 기본 설정',
        'en' => 'Mailing preferences',
    ],
    'mailSenderName' => [
        'ko' => '메일 발신자 이름',
        'en' => 'Name of mail sender',
    ],
    'mailSenderAddress' => [
        'ko' => '발신 이메일 주소',
        'en' => 'From email address',
    ],
    'unknownVersion' => [
        'ko' => '알 수 없는 버전입니다. :ver',
        'en' => 'Unknown version. :ver',
    ],
    'imageSizeSetting' => [
        'ko' => '이미지 크기 설정',
        'en' => 'Image size setting',
    ],
    'imageSizeSettingDescription' => [
        'ko' => '미디어 라이브러리에 이미지를 추가할 때 사용할 최대 크기(픽셀)를 설정합니다.',
        'en' => 'Sets the maximum size (in pixels) to use when adding images to the media library.',
    ],
    'uploadFileSetting' => [
        'ko' => '업로드 파일 설정',
        'en' => 'Upload file setting',
    ],
    'uploadFileSettingDescription' => [
        'ko' => '미디어 라이브러리에 파일을 추가할 때 최대 용량과 파일 종류를 설정합니다.',
        'en' => 'Sets the maximum capacity and file type when adding files to the media library.',
    ],
    'thumbnail' => [
        'ko' => '썸네일',
        'en' => 'thumbnail',
    ],
    'width' => [
        'ko' => '폭',
        'en' => 'width',
    ],
    'height' => [
        'ko' => '높이',
        'en' => 'height',
    ],
    'max' => [
        'ko' => '최대',
        'en' => 'Max',
    ],
    'maxSizeImageWidth' => [
        'ko' => '최대 크기 이미지 폭',
        'en' => 'Max size image width',
    ],
    'maxSizeImageHeight' => [
        'ko' => '최대 크기 이미지 높이',
        'en' => 'Max size image height',
    ],
    'uploadMaxSize' => [
        'ko' => '업로드 최대 용량',
        'en' => 'Maximum Upload Capacity',
    ],
    'restrictFile' => [
        'ko' => '제한 파일',
        'en' => 'Restrict file',
    ],
    'restrictFileDescription' => [
        'ko' => '업로드를 제한하는 파일의 확장자를 추가할 수 있습니다.',
        'en' => 'You can add a file extension to restrict uploads.',
    ],
    'unavailableUrl' => [
        'ko' => '사용할 수 없는 url 입니다.',
        'en' => 'Unavailable url.',
    ],
    'installedTheme' => [
        'ko' => '설치된 테마',
        'en' => 'Installed theme',
    ],
    'installedThemeDescription' => [
        'ko' => '스토어 및 직접 설치한 테마 목록을 관리 해보세요.',
        'en' => 'Manage your store and your own list of themes.',
    ],
    'installedExtension' => [
        'ko' => '설치된 익스텐션',
        'en' => 'Installed extension',
    ],
    'installedExtensionDescription' => [
        'ko' => '스토어 및 직접 설치한 익스텐션 목록을 관리 해보세요.',
        'en' => 'Manage your store and your own list of extensions.',
    ],
    'installNewTheme' => [
        'ko' => '새 테마 설치',
        'en' => 'Install new theme',
    ],
    'installNewExtension' => [
        'ko' => '새 익스텐션 설치',
        'en' => 'Install new extension',
    ],
    'addTheme' => [
        'ko' => '테마 추가',
        'en' => 'Add Theme',
    ],
    'addThemeDescription' => [
        'ko' => 'XE Store에 등록된 테마를 내 사이트에 추가해보세요.',
        'en' => 'Please add the theme registered in XE Store to my site.',
    ],
    'addExtension' => [
        'ko' => '익스텐션 추가',
        'en' => 'Add Extension',
    ],
    'addExtensionDescription' => [
        'ko' => 'XE Store에 등록된 익스텐션을 내 사이트에 추가해보세요',
        'en' => 'Please add the extension registered in XE Store to my site.',
    ],
    'settingTheme' => [
        'ko' => '테마 설정',
        'en' => 'Setting theme',
    ],
    'settingThemeDescription' => [
        'ko' => '사이트에서 기본으로 출력할 데스크탑/모바일용 테마를 지정해보세요.<br>
                원하는 페이지에 원하는 테마를 각각 지정할 수 있습니다.',
        'en' => 'Specify a theme for your desktop / mobile that will be displayed by default on your site.<br>
                You can specify each theme you want on the page you want.',
    ],
    'themeEditor' => [
        'ko' => '테마 에디터',
        'en' => 'Theme editor',
    ],
    'themeEditorDescription' => [
        'ko' => '테마 상세 편집 기능을 제공합니다.',
        'en' => 'Provides theme edit function.',
    ],
    'extensionEditor' => [
        'ko' => '익스텐션 에디터',
        'en' => 'Extension editor',
    ],
    'activated' => [
        'ko' => '활성화된',
        'en' => 'Activated',
    ],
    'deactivated' => [
        'ko' => '비활성화된',
        'en' => 'deactivated',
    ],
    'creatorName' => [
        'ko' => '창작자명',
        'en' => 'Creator name',
    ],
    'keyword' => [
        'ko' => '키워드',
        'en' => 'Keyword',
    ],
    'mySiteTheme' => [
        'ko' => '내 사이트 테마',
        'en' => 'My site theme',
    ],
    'mySiteExtension' => [
        'ko' => '내 사이트 익스텐션',
        'en' => 'My site extension',
    ],
    'buying' => [
        'ko' => '구매하기',
        'en' => 'Buying',
    ],
    'media' => [
        'ko' => '미디어',
        'en' => 'Media',
    ],
    'mediaLibrary' => [
        'ko' => '미디어 라이브러리',
        'en' => 'Media library',
    ],
    'noCharge' => [
        'ko' => '무료',
        'en' => 'free',
    ],
    'charge' => [
        'ko' => '유료',
        'en' => 'a charge',
    ],
    'noExistExtension' => [
        'ko' => '아직 등록된 익스텐션이 없습니다!',
        'en' => 'No extensions are registered yet!',
    ],
    'noExistTheme' => [
        'ko' => '아직 등록된 테마가 없습니다!',
        'en' => 'No themes are registered yet!',
    ],
    'dependenciesUpdate' => [
        'ko' => '의존성 갱신',
        'en' => 'Update Dependencies',
    ],
    'selfInstall' => [
        'ko' => '직접 설치한',
        'en' => 'Self installed',
    ],
    'menuItemUrlAlreadyExists' => [
        'ko' => '이미 사용중인 주소 입니다.',
        'en' => 'Menu item url already exists.',
    ],
    'purchased' => [
        'ko' => '구매한',
        'en' => 'Purchased',
    ],
    'active' => [
        'ko' => '활성',
        'en' => 'Active',
    ],
    'inactive' => [
        'ko' => '비활성',
        'en' => 'Inactive',
    ],
    'registerSettings' => [
        'ko' => '가입 설정',
        'en' => 'Register settings',
    ],
    'registerSettingsDescription' => [
        'ko' => '회원가입에 관한 허용 및 절차, 회원가입 폼 관리를 할 수 있습니다.',
        'en' => 'You can manage the membership process and the membership registration form.',
    ],
    'pending_admin' => [
        'ko' => '관리자 승인 대기',
        'en' => 'Wait for administrator approval',
    ],
    'pending_admin_description' => [
        'ko' => '관리자 승인 후 가입',
        'en' => 'Sign up after admin approval',
    ],
    'pending_email' => [
        'ko' => '이메일 인증 대기',
        'en' => 'Wait for email verification',
    ],
    'pending_email_description' => [
        'ko' => '이메일 인증 후 가입',
        'en' => 'Sign up after email verification',
    ],
    'goToHome' => [
        'ko' => '홈으로',
        'en' => 'Go to home',
    ],
    'waitingApproval' => [
        'ko' => '가입 승인 대기중',
        'en' => 'Pending approval to join',
    ],
    'beforeAdminApproval' => [
        'ko' => '회원 가입 승인 전입니다.',
        'en' => 'This is before you approve your membership.',
    ],
    'needAdminApprovalCanLogin' => [
        'ko' => '관리자의 승인 후 로그인할 수 있습니다.',
        'en' => 'You can log in after the administrator approves it.',
    ],
    'sendConfirmMail' => [
        'ko' => '인증 메일 발송',
        'en' => 'Send confirm mail.',
    ],
    'sendedRegisterConfirmMail' => [
        'ko' => '가입하신 이메일로 가입 인증 메일을 발송했습니다.',
        'en' => 'Sent you a sign-up authentication email with the email you signed up for.',
    ],
    'checkYourEmail' => [
        'ko' => '이메일을 확인해주세요.',
        'en' => 'Please check your e-mail.',
    ],
    'dontReceiveEmail' => [
        'ko' => '이메일을 받지 못하셨나요?',
        'en' => 'Didn\'t you get your e-mail?',
    ],
    'pending' => [
        'ko' => '대기중',
        'en' => 'Pending',
    ],
    'require' => [
        'ko' => '필수',
        'en' => 'Require',
    ],
    'optional' => [
        'ko' => '선택',
        'en' => 'Optional',
    ],
    'viewContents' => [
        'ko' => '내용보기',
        'en' => 'View contents',
    ],
    'msgAgreeAllTerms' => [
        'ko' => '필수약관, 선택약관에 모두 동의합니다',
        'en' => 'I agree to the required and optional terms',
    ],
    'pleaseAcceptRequireTerms' => [
        'ko' => '필수 약관을 모두 동의해 주세요.',
        'en' => 'Please accept all required terms.',
    ],
    'termAndInstructions' => [
        'ko' => '약관 및 안내',
        'en' => 'Terms and instructions',
    ],
    'themeDesign' => [
        'ko' => '테마 디자인',
        'en' => 'Theme design',
    ],
    'globalMenuSkin' => [
        'ko' => '글로벌 메뉴 스킨',
        'en' => 'Global menu skin',
    ],
    'registerEmailConfirmMessage' => [
        'ko' => '회원가입을 위해 이메일 인증을 진행합니다.<br/>회원가입 계속하기 버튼을 눌러 주세요.',
        'en' => 'Proceed with email verification for membership.</br>Please click the Continue Member Registration button.',
    ],
    'continueRegister' => [
        'ko' => '회원가입 계속하기',
        'en' => 'Continue Member Registration',
    ],
    'postEmailConfirmMessage' => [
        'ko' => '메일 인증이 완료되었습니다.<br/>:displayName님, 회원이 되신 것을 환영합니다.',
        'en' => 'Your mail has been verified.<br/>:displayName, welcome.',
    ],
    'enterDisplayName' => [
        'ko' => ':displayNameCaption을(를) 입력하세요.',
        'en' => 'Please enter :displayNameCaption.',
    ],
    'registerProcess' => [
        'ko' => '가입 절차',
        'en' => 'Register process',
    ],
    'termAgreeProcess' => [
        'ko' => '약관동의',
        'en' => 'Accept Terms',
    ],
    'termAgreeTypePre' => [
        'ko' => '가입시 약관 동의 단계 거치기(권장)',
        'en' => 'Go through the terms of the agreement when signing up (recommended)',
    ],
    'termAgreeTypeWith' => [
        'ko' => '약관 동의 단계 대신 회원정보 입력 하단에 약관동의 문구 표시',
        'en' => 'Show terms and conditions at the bottom of the member information instead of accepting the terms',
    ],
    'disableTermAgree' => [
        'ko' => '약관 동의를 사용하지 않음.',
        'en' => 'Disable Terms Agree',
    ],
    'registerGuide' => [
        'ko' => '가입안내',
        'en' => 'Registration guide',
    ],
    'registerGuideExample' => [
        'ko' => '예 : 아래 항목을 빠짐없이 입력해 주세요.',
        'en' => 'Example: Please complete the fields below.',
    ],
    'registerGuideDescription' => [
        'ko' => '회원가입시 정보입력 단계 상단에 표시될 내용입니다. (여러줄 입력 가능)',
        'en' => 'This is the content to be displayed at the top of the information input step when registering. (Multiple lines can be entered)',
    ],
    'policy' => [
        'ko' => '정책',
        'en' => 'Policy',
    ],
    'authRegister' => [
        'ko' => '자동가입',
        'en' => 'Auth register',
    ],
    'item' => [
        'ko' => '항목',
        'en' => 'Item',
    ],
    'manegeRegisterForm' => [
        'ko' => '가입폼 관리',
        'en' => 'Subscription form management',
    ],
    'advancedSetting' => [
        'ko' => '고급 설정',
        'en' => 'Advanced settings',
    ],
    'customItems' => [
        'ko' => '사용자정의 항목',
        'en' => 'Custom items',
    ],
    'descCustomItems' => [
        'ko' => '추가된 사용자정의 항목들의 입력 폼입니다.',
        'en' => 'Input form for added custom items.',
    ],
    'displayNameUnique' => [
        'ko' => '중복 가입 방지',
        'en' => 'Avoid duplicate subscriptions',
    ],
    'minimumPasswordLength' => [
        'ko' => '최소 비밀번호 글자 수',
        'en' => 'Minimum password character',
    ],
    'passwordIncludeNumber' => [
        'ko' => '비밀번호에 숫자 포함',
        'en' => 'Please must contain at least a number.',
    ],
    'passwordIncludeCharacter' => [
        'ko' => '비밀번호에 문자 포함',
        'en' => 'Please must contain at least an Alphabet letter.',
    ],
    'passwordIncludeSpecialCharacter' => [
        'ko' => '비밀번호에 특수문자 포함',
        'en' => 'Please must contain at least one special character.',
    ],
    'image' => [
        'ko' => '이미지',
        'en' => 'Image',
    ],
    'page' => [
        'ko' => '페이지',
        'en' => 'Page',
    ],
    'link' => [
        'ko' => '링크',
        'en' => 'Link',
    ],
    'menuTitle' => [
        'ko' => '타이틀',
        'en' => 'Title',
    ],
    'menuImage' => [
        'ko' => '메뉴 대표이미지',
        'en' => 'Featured Image',
    ],
    'menuImageSpecDescription' => [
        'ko' => '권장 해상도: 1200x630 / 최소 200x200 / JPEG, PNG',
        'en' => 'Recommended resolution: 1200x630 / 200x200 minimum / JPEG, PNG',
    ],
    'autoRegisterDescription' => [
        'ko' => '가입 즉시 승인 과정 없이 가입됩니다.',
        'en' => 'Sign up immediately without signing up.',
    ],
    'pendingAdminDescription' => [
        'ko' => '가입신청 후 로그아웃 처리되며, 운영자가 회원목록에서 가입승인을 할 때 까지 로그인이 불가합니다.',
        'en' => 'After registering, you will be logged out. You will not be able to log in until the administrator approves your membership.',
    ],
    'pendingEmailDescription' => [
        'ko' => '가입신청 후 이메일 인증 메일을 발송합니다. 이메일 인증 링크를 클릭해서 인증할 때까지 로그인이 제한됩니다.',
        'en' => 'After registering, we will send you an email verification email. Your login will be restricted until you verify by clicking the email verification link.',
    ],
    'headerHtml' => [
        'ko' => '헤더 스크립트',
        'en' => 'Header script',
    ],
    'headerHtmlDescription' => [
        'ko' => 'HTML <head>...</head> 사이에 들어가는 코드를 직접 입력할 수 있습니다. 예) <script>, <style>, <meta>',
        'en' => 'You can enter the code directly between the HTML <head> ... </ head>. Ex) <script>, <style>, <meta>',
    ],
    'footerHtml' => [
        'ko' => '푸터 스크립트',
        'en' => 'Footer script',
    ],
    'footerHtmlDescription' => [
        'ko' => 'BODY 태그 닫기 전에 코드를 추가할 수 있습니다.',
        'en' => 'You can add code before closing the BODY tag.',
    ],
    'msgPluginArchiveInstallFailed' => [
        'ko' => '플러그인을 설치하지 못했습니다. ZIP 파일과 서버 로그를 확인하세요.',
        'en' => 'Plugin installation failed. Check the ZIP archive and server logs.',
    ],
    'msgInvalidUploadedFile' => [
        'ko' => '업로드 파일이 유효하지 않습니다. 파일확장자가 수정되었을 수 있습니다.',
        'en' => 'The upload file is not valid. The file extension may have been modified.',
    ],
    'noRegisteredCategories' => [
        'ko' => '등록된 카테고리가 없습니다.',
        'en' => 'No categories have been added yet.',
    ],
    'categoryManagementSummary' => [
        'ko' => ':count 개의 카테고리가 존재합니다.',
        'en' => 'There is :count categories.',
    ],
    'categoryName' => [
        'ko' => '카테고리명',
        'en' => 'Category name',
    ],
    'change' => [
        'ko' => '변경',
        'en' => 'Change',
    ],
    'noExtensionToUpdate' => [
        'ko' => '업데이트할 익스텐션이 없습니다.',
        'en' => 'No extension to update.',
    ],
    'noThemeToUpdate' => [
        'ko' => '업데이트할 테마가 없습니다.',
        'en' => 'No theme to update.',
    ],
    'phpIniSettings' => [
        'ko' => 'php.ini 설정 값',
        'en' => 'php.ini settings',
    ],
    'pleaseInputUserName' => [
        'ko' => '회원 이름을 입력하세요.',
        'en' => 'Please input user name.',
    ],
    'enteredCurrentName' => [
        'ko' => '현재 회원 이름과 동일한 이름을 입력하셨습니다.',
        'en' => 'You have entered your current name.',
    ],
    'visibleOption' => [
        'ko' => '노출 여부',
        'en' => 'Display',
    ],
    'visible' => [
        'ko' => '노출',
        'en' => 'Show',
    ],
    'hidden' => [
        'ko' => '노출안함',
        'en' => 'Hidden',
    ],
    'addContainerOption' => [
        'ko' => '컨테이너 옵션 추가',
        'en' => 'Add container option',
    ],
];
