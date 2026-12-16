XpressEngine 3
==============

[![License](http://img.shields.io/badge/license-GNU%20LGPL-brightgreen.svg)](http://www.gnu.org/licenses/gpl.html) [![Build Status](https://scrutinizer-ci.com/g/xpressengine/xpressengine/badges/build.png?b=master)](https://scrutinizer-ci.com/g/xpressengine/xpressengine/build-status/master) [![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/xpressengine/xpressengine/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/xpressengine/xpressengine/?branch=master) [![Code Coverage](https://scrutinizer-ci.com/g/xpressengine/xpressengine/badges/coverage.png?b=master)](https://scrutinizer-ci.com/g/xpressengine/xpressengine/?branch=master)

XpressEngine3(XE3)은 Laravel framework 기반의 서비스 친화적인 CMS(Content Management System)입니다. 다양한 번들 시스템으로 손쉽게 사용할 수 있으며, 사용자들을 위한 빠른 피드백을 제공하고 유연한 확장성을 가지고 있습니다. 지금 XE3와 함께 웹의 미래를 만들어가세요.

## ModernPHP 를 지향 합니다
XE3 은 Composer를 비롯한 Modern 한 PHP를 기반으로 하고 있습니다. PSR을 통한 Autoloading 과 잘 테스팅된 코드 베이스를 지니고 있습니다. Composer 에 대한 보다 자세한 사항은 한글 메뉴얼을 참고하시면 도움이 됩니다.

* [Composer Documentation (Korean)](http://xpressengine.github.io/Composer-korean-docs/)

## Laravel Framework 를 기반으로 합니다.
Laravel 은 가장 모던한 php 프레임워크중 하나로 전세계 php 프레임워크 중에 가장 인기있는 프레임워크입니다. 유연한 구조와, 검증된 소스들이 많이 있습니다. Laravel 프레임워크를 기반으로한 XE3 에서는 라라벨의 모든 기능과 자체적인 CMS 기능 모두가 활용 가능합니다. Laravel 에 대한 보다 자세한 사항은 한글 메뉴얼을 참고하시면 도움이 됩니다.

* [Laravel Documentation (Korean)](https://laravel.kr/docs/)

## 서버 필요사항
* PHP 8.2 이상
* PDO PHP Extension
* cURL PHP Extension
* FileInfo PHP Extension
* GD PHP Extension
* Mbstring PHP Extension
* OpenSSL PHP Extension
* Zip PHP Extension

## 시작하기

XE3을 설치하기 위해서는 다음의 가이드를 참고하십시오. [설치 가이드](https://www.xpressengine.com/guide/getting-started/installation)

Composer 2와 Git이 필요합니다. Composer는 설치 중 `patches.lock.json`에 고정된 PHP 8.4 호환 패치를 적용합니다.
기존 설치에서 `board`와 `intervention/image` 버전이 바뀌지 않으면 패치가 자동으로 적용되지 않습니다.
두 패키지에 직접 수정한 내용이 있다면 먼저 백업한 뒤, 의존성 갱신 후 `composer reinstall xpressengine-plugin/board intervention/image`를 한 번 실행하세요.

## Xehub 커뮤니티 개발자
[akasima](https://github.com/akasima) [Park Suhyeon](https://github.com/xharpenParksuhyeon) [Bi Kim](https://github.com/bi-kim) [Park Gitae](https://github.com/HighK) [HanGyeol Kim](https://github.com/gyorudayo)

## 매뉴얼
* 한글 매뉴얼 : https://www.xpressengine.com/guide/README
* Front-end 메뉴얼 : https://www.xpressengine.com/guide/js/js

## 지원
* 공식 사이트 : https://www.xpressengine.com/
* 공식 포럼 : https://www.xpressengine.com/qna/

## 라이센스
Copyright 2020 Xehub Corp. <https://www.xpressengine.com>

"XpressEngine (XE)" is free software; you can redistribute it and/or
modify it under the terms of the GNU Lesser General Public
License as published by the Free Software Foundation; either
version 3.0 of the License, or (at your option) any later version.

This library is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU
Lesser General Public License for more details.

You should have received a copy of the GNU Lesser General Public
License along with this library; if not, write to the Free Software
Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA

## Powered By
* XpressEngine : https://www.xpressengine.com
