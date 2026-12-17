@php
    use Illuminate\Support\Arr;
    use Illuminate\Support\Js;

    $notifications = [];

    $formatErrors = static function ($errors) {
        $html = '<ul>';

        foreach ($errors->all() as $error) {
            $html .= ' <li>' . e($error) . '</li>';
        }

        return $html . '</ul>';
    };

    if (isset($_alert['type'], $_alert['message'])) {
        $notifications[] = [
            'type' => $_alert['type'],
            'message' => e($_alert['message']),
        ];
    } elseif (isset($_errors)) {
        $notifications[] = [
            'type' => Arr::accessible($_errors) ? $_errors['type'] ?? 'danger' : 'danger',
            'message' => e(xe_trans('xe::wrongInput')) . ' ' . $formatErrors($_errors),
        ];
    }

    $sessionAlert = session('alert');

    if (isset($sessionAlert['message'])) {
        $notifications[] = [
            'status' => $sessionAlert['statusCode'] ?? null,
            'type' => $sessionAlert['type'] ?? null,
            'message' => e($sessionAlert['message']),
        ];
    } elseif ($sessionErrors = session('errors')) {
        $notifications[] = [
            'type' => 'danger',
            'message' => $formatErrors($sessionErrors),
        ];
    }
@endphp

@if ($notifications)
    <script data-notifications="{{ Js::encode($notifications) }}">
        (function () {
            /**
             * @type {Array<{
             *     status?: number|string|null,
             *     type?: string|null,
             *     message: string
             * }>}
             */
            const notifications = JSON.parse(document.currentScript.dataset.notifications);

            jQuery(function () {
                for (const notice of notifications) {
                    if (notice.status != null) {
                        XE.toastByStatus(String(notice.status), notice.message);
                    } else {
                        XE.toast(notice.type, notice.message);
                    }
                }
            });
        })();
    </script>
@endif
