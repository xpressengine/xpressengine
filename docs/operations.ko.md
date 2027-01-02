# XE 3.2.8 설치·업데이트·복구

## 실행 환경

Laravel 13, PHP 8.3~8.6, Composer 2, Git을 준비합니다. 기준 DB는 MariaDB 10.11(InnoDB)입니다. CLI와 웹 서버 모두 PDO 및 pdo_mysql, bcmath, curl, fileinfo, gd, iconv, intl, json, libxml, mbstring, openssl, simplexml, xmlwriter, zip을 확인하세요. 배포 계정과 웹 서버가 `storage`와 `bootstrap/cache`에 접근할 수 있어야 합니다. 설치 중에는 환경별 설정 디렉터리도 쓰기가 필요합니다. 서버에서 비공개 저장소, 설정 파일, 백업 파일의 직접 다운로드와 업로드 파일 실행을 차단하세요.

## 신규 설치

빈 데이터베이스와 새 배포 디렉터리에서 `composer install --no-dev --prefer-dist`를 실행합니다. 웹 설치 화면(`/install`) 또는 `php artisan xe:install` 중 하나만 사용하세요. 실제 서비스의 HTTPS 주소와 포트, 하위 경로를 정확히 입력합니다. `php artisan xe:doctor`와 `php artisan plugin:list`로 결과를 확인합니다. CAPTCHA 키가 없으면 사용 안 함을 선택하고, 인증이 필요한 기능을 켜기 전에 키와 도메인을 검증합니다.

웹으로 설치할 때는 서버에서 `openssl rand -hex 32`를 실행하고 출력값을 `.env`의 `XE_INSTALL_TOKEN`에 설정하세요. 설치 화면에 같은 값을 입력하고 설치가 끝나면 설정을 삭제하세요. 명령줄 설치에는 이 토큰이 필요하지 않습니다.

## 대시보드의 System Info 읽기

**Cache Driver**는 Laravel이 임시 데이터를 읽고 쓰는 기본 캐시 저장소입니다. 단일 서버에서 기본값 `file`을 쓰면 `storage/framework/cache/data`에 저장하므로 웹 서버와 CLI 계정 모두 읽고 쓸 수 있어야 합니다. 여러 서버에서 캐시를 공유하려면 `redis`나 `memcached`를 사용할 수 있습니다. 먼저 해당 서비스와 PHP 클라이언트를 준비하고 `config/cache.php`의 `stores`에서 연결 설정을 확인하세요.

환경 설정의 `CACHE_DRIVER`를 바꾸면 기존 캐시가 새 저장소로 복사되지는 않습니다. 설정을 캐시한 서버에서는 `php artisan config:cache`로 다시 만들고 장기 실행 프로세스를 재시작하세요. 각 서버에서 System Info 표시와 실제 캐시 읽기·쓰기를 확인하세요. 다른 사이트와 공유하는 저장소 전체를 비우지 마세요.

**Maintenance**는 점검 모드의 현재 상태입니다. DB 구조 변경처럼 작업 중 일반 요청을 받지 않아야 할 때 서버에서 `php artisan down`을 실행하면 `On`이 되고 방문자에게는 HTTP 503 오류 화면이 표시됩니다. 번역을 불러오기 전에는 안내 문구 대신 `xe::msgMaintenanceMode`가 보일 수 있습니다. 관리자 화면도 열리지 않을 수 있으므로 먼저 서버 접속 수단을 확보하세요. 정적 파일이나 CDN에 남은 페이지까지 차단되지는 않습니다.

여러 서버가 로컬 점검 상태를 사용한다면 각 서버에서 실행하세요. 예약 작업과 별도 작업 프로세스의 중지도 확인합니다. 작업이 끝나면 `php artisan up`으로 해제하고 비로그인 상태로 사이트가 열리는지, System Info가 `Off`인지 확인하세요.

## 보안 패치 적용 시 주의사항

쓰기 작업을 중지하고 DB를 백업한 뒤 회원 및 확장 필드 마이그레이션을 적용하세요. 식별자가 중복된 가입 인증 링크는 무효화되므로 해당 회원에게 인증 메일을 다시 보내야 합니다. 확장 필드의 현재 값이 같은 중복 행은 하나로 통합됩니다. 같은 `group`, `field_id`, `target_id`에 서로 다른 값이 있으면 업데이트가 중단됩니다. 표시된 테이블에서 유지할 값을 확인하고 중복을 정리한 뒤 다시 실행하세요.

복구 모드는 HTTPS에서만 사용할 수 있습니다. 프록시를 사용하면 신뢰할 프록시와 HTTPS 전달 헤더를 먼저 설정하세요. 새 파일 업로드에는 기존 파일을 덮어쓰지 않는 로컬 또는 S3 저장소가 필요합니다.

### 관리자 2차 인증 비밀번호

새로 설치하면 `auth.admin.password_hash`에 해시만 저장합니다. 로그인 비밀번호와 다른 비밀번호를 쓰려면 설치 전에 PHP `password_hash()`로 만든 해시를 `AUTH_ADMIN_PASSWORD_HASH`에 지정하세요. 이 값이 없으면 설치 프로그램이 최초 관리자 비밀번호를 별도로 해시합니다. 나중에 로그인 비밀번호를 변경해도 2차 인증 비밀번호는 바뀌지 않습니다.

기존 사이트 설정은 자동으로 바뀌지 않습니다. 서버에 직접 접속할 수 있는지 확인한 뒤 `config/<환경>/auth.php`를 웹에서 접근할 수 없는 곳에 백업하세요. 신뢰할 수 있는 기기에서 입력을 숨긴 상태로 해시를 만들고, 비밀번호를 명령줄 인자나 로그에 남기지 마세요. 세션과 만료 설정은 그대로 두고 `admin.password`를 `admin.password_hash`로 교체하세요. 해시가 설정돼 있으면 인증에 실패해도 평문으로 다시 확인하지 않습니다.

설정 캐시를 쓴다면 `php artisan config:cache`로 다시 만들고 장기 실행 프로세스를 재시작한 뒤 새 세션에서 인증을 확인하세요. 실패하면 백업과 `AUTH_ADMIN_PASSWORD_HASH` 설정을 원래대로 복원하고(기존에 없었다면 삭제) 캐시 갱신과 재시작을 반복하세요.
## 3.1.2·3.1.3·3.2.4~3.2.7에서 전환

3.2.7 기본 조합에서 Board 1.0.30, Comment 1.0.15, Banner 1.0.11, Together 1.0.9로 함께 업데이트하는 것을 권장합니다. 기존 버전을 유지하면 코어 업데이트만으로는 댓글 수 동기화와 재시도, 게시판 관리 검색, 배너 이미지 저장과 번역, 모바일 메뉴 접근성 수정이 적용되지 않습니다. Banner 번역은 플러그인 업데이트가 끝난 뒤 확인하세요. 나머지 공식 플러그인 6종의 버전은 동일합니다.

1. 먼저 격리된 복제본에서 연습합니다. 쓰기 트래픽, 예약 작업과 큐를 중지하고 DB, 코드, PHP 환경, 파일 저장소, `config/production`, 애플리케이션 키, `composer.lock`, `composer.user.json`, `privates` 및 `storage/app`을 같은 시점으로 백업합니다. 복원도 확인하세요.
2. 새 디렉터리에 3.2.8 소스를 풉니다. 기존 환경 설정과 키, 업로드, `storage/app/installed`, `storage/app/composer.plugins.json` 및 사용자 패키지 설정을 옮깁니다. 생성된 프록시, 캐시와 이전 `vendor`는 복사하지 않습니다. 기존 DB에 `xe:install`을 실행하지 마세요.
3. `--apply` 전에 미리보기 목록을 검토합니다. 3.2.4~3.2.7에서는 설치된 버전의 공식 기본값과 일치하는 항목만 배포 잠금 파일의 더 높은 버전에 맞춥니다. 3.1.2·3.1.3에서는 더 낮은 고정 버전이 대상입니다. `Manual review`가 표시되거나 사용자 지정 저장소·고정값이 있으면 중단하고 사이트에 맞는 잠금 파일을 별도로 검토하세요. 기본값과 같은 버전을 의도적으로 고정했는지는 자동으로 구분할 수 없습니다. 변경 시 원본 옆에 생성되는 `.before-3.2.7` 백업은 웹 루트 밖으로 옮기세요.
4. 아래 명령을 한 단계씩 실행합니다. Composer가 성공해도 기존 고정값 때문에 구버전이 다시 설치될 수 있습니다. `cmp`에서 차이가 나면 코어 업데이트를 중단하고 플러그인 설정과 설치 버전을 대조하세요. 사이트 전용 잠금 파일은 배포본으로 덮어쓰지 마세요.

```sh
php tools/align-release-plugins.php
php tools/align-release-plugins.php --apply
lock_copy=$(mktemp)
cp composer.lock "$lock_copy"
composer install --no-dev --prefer-dist
cmp "$lock_copy" composer.lock
rm "$lock_copy"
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
