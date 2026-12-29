# XE 3.2.6 설치·업데이트·복구

## 실행 환경

Laravel 13, PHP 8.3~8.6, Composer 2, Git을 준비합니다. 기준 DB는 MariaDB 10.11(InnoDB)입니다. CLI와 웹 서버 모두 PDO 및 pdo_mysql, bcmath, curl, fileinfo, gd, iconv, intl, json, libxml, mbstring, openssl, simplexml, xmlwriter, zip을 확인하세요. 배포 계정과 웹 서버가 `storage`와 `bootstrap/cache`에 접근할 수 있어야 합니다. 설치 중에는 환경별 설정 디렉터리도 쓰기가 필요합니다. 서버에서 비공개 저장소, 설정 파일, 백업 파일의 직접 다운로드와 업로드 파일 실행을 차단하세요.

## 신규 설치

빈 데이터베이스와 새 배포 디렉터리에서 `composer install --no-dev --prefer-dist`를 실행합니다. 웹 설치 화면(`/install`) 또는 `php artisan xe:install` 중 하나만 사용하세요. 실제 서비스의 HTTPS 주소와 포트, 하위 경로를 정확히 입력합니다. `php artisan xe:doctor`와 `php artisan plugin:list`로 결과를 확인합니다. CAPTCHA 키가 없으면 사용 안 함을 선택하고, 인증이 필요한 기능을 켜기 전에 키와 도메인을 검증합니다.

## 다국어 설정과 언어팩

최고 관리자가 다국어 입력 화면에서 **언어 설정**을 열어 지원 언어와 기본 언어, 번역이 없을 때 사용할 언어를 선택합니다. 새 설치는 `/ko/board` 같은 경로 방식과 브라우저 언어 감지를 사용합니다. 기존 사이트는 저장하기 전까지 기존 방식을 유지합니다. URL에 언어가 없으면 저장한 쿠키, 브라우저 언어(선택 사항), 기본 언어 순서로 결정합니다. 쿼리 방식은 `/board?_l=en` 링크를 공유할 수 있습니다.

도메인 방식은 언어별 호스트를 같은 설치 경로에 연결하고 각 호스트의 DNS와 HTTPS 인증서를 준비한 뒤 사용하세요. 로그인 유지에는 동일한 앱 키와 서버 측 세션 저장소가 필요합니다. `cookie`, `array` 세션 드라이버와 HTTP에서는 세션을 전달하지 않습니다. 외부에 공개할 링크에는 언어 전환용 임시 토큰 대신 `/sitemap.xml`의 주소를 사용하세요.

한국어·영어·일본어·중국어 간체 및 번체는 기본 제공됩니다. 추가 언어는 소스 저장소 `language-packs/`에서 필요한 JSON 파일만 내려받아 설치한 후 활성화하세요. 예: `{"locale":"fr","name":"Français","translations":{"xe::save":"Enregistrer","laravel::validation.required":":attribute est obligatoire."}}`. 파일은 2 MiB 이하의 일반 텍스트 번역만 지원합니다. 같은 언어를 다시 올리면 직접 수정한 문구를 보존하고 기본 번역을 갱신합니다. 삭제 전에는 해당 언어를 비활성화하세요.

여러 서버에서 운영하면 `storage/app/language-settings.json`과 `storage/app/language-packs/`를 비공개 공유 저장소에 두고 DB와 함께 백업하세요. 설정 초기화는 설치 당시의 설정으로 돌아가며 언어팩과 번역을 삭제하지 않습니다. 장기 실행 워커는 설정 변경 후 재시작하세요.

## 3.1.2·3.1.3에서 전환

1. 먼저 격리된 복제본에서 연습합니다. 쓰기 트래픽, 예약 작업과 큐를 중지하고 DB, 코드, PHP 환경, 파일 저장소, `config/production`, 애플리케이션 키, `composer.lock`, `composer.user.json`, `privates` 및 `storage/app`을 같은 시점으로 백업합니다. 복원도 확인하세요.
2. 새 디렉터리에 3.2.6 소스를 풉니다. 기존 환경 설정과 키, 업로드, `storage/app/installed`, `storage/app/composer.plugins.json` 및 사용자 패키지 설정을 옮깁니다. 생성된 프록시, 캐시와 이전 `vendor`는 복사하지 않습니다. 기존 DB에 `xe:install`을 실행하지 마세요.
3. 아래 명령을 순서대로 실행합니다. `--apply` 전에는 반드시 출력 목록을 검토합니다. 첫 도구는 기존 공식 플러그인의 낮은 고정 버전만 배포 잠금 파일에 맞추며 원본 옆에 `.before-3.2.6` 백업을 만듭니다. 백업은 웹 루트 밖으로 옮기세요. 사용자 지정 고정 버전·패키지·경로 저장소는 별도로 검토합니다. 사이트 전용 잠금 파일이 있다면 덮어쓰지 말고 준비 환경에서 호환 버전을 해석하고 검토한 잠금 파일로 배포합니다.

```sh
php tools/align-release-plugins.php
php tools/align-release-plugins.php --apply
composer install --no-dev --prefer-dist
composer check-platform-reqs --no-dev
php artisan xe:update --skip-download --skip-composer -n
php tools/update-release-plugins.php
php tools/update-release-plugins.php --apply
php artisan xe:doctor
php artisan plugin:list
```

코어 업데이트만으로 Board 등 플러그인의 DB 변경이 완료되지는 않습니다. 플러그인 갱신 도구는 활성화된 공식 플러그인 중 버전이 올라간 항목만 처리합니다. 비활성·사용자 플러그인은 활성화 전에 별도로 확인하세요. 사이트별 관리자 로그인, 메일 링크, 게시글·댓글 작성 및 수정, 첨부, 테마·메뉴, 추가 필드를 확인합니다.

## 기존 게시판 첨부파일

`php artisan board:protect-attachments`는 현재 사이트의 점검만 수행합니다. DB와 원본·썸네일 저장소를 함께 백업한 뒤 `php artisan board:protect-attachments --apply`로 이전합니다. 정적 URL만 남은 게시물, 공유 파일, 대상 경로 충돌은 자동 처리된 것으로 간주하지 마세요. 원본과 게시물 연결을 확인하고 수동 검토 후 다시 점검합니다. 사이트별 파일 내용과 접근 권한, 썸네일, 이전 공개 경로 및 CDN 캐시까지 검증하세요. 비공개 디스크는 웹 공개 경로 밖에 두세요.

## 실패 시

`php artisan xe:operation:status`와 `php artisan xe:operation:log`를 확인합니다. 실행 중인 작업의 잠금을 강제로 해제하지 마세요. 원인을 해결하고 코드·DB 버전이 일치할 때만 `php artisan xe:update --migrations-only`로 남은 코어 마이그레이션을 처리합니다. 이 명령은 설치 버전을 변경하지 않으며 플러그인 갱신을 대신하지 않습니다. 전체 전환 실패 시에는 DB와 저장 파일, 기존 코드·키·설정·PHP 환경을 같은 백업으로 복원하고 캐시와 워커를 재시작합니다. 이전 버전의 동작 확인 후 새 배포 디렉터리에서 다시 시도하세요.
