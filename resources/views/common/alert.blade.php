@php
    /**
     * @var array{
     *     type?: mixed,
     *     message?: mixed
     * } $_alert
     */
    /**
     * @var \Illuminate\Contracts\Support\MessageBag|\Illuminate\Support\ViewErrorBag $_errors
     */
    /**
     * @var list<array{
     *     type?: mixed,
     *     status?: mixed,
     *     message: string
     * }> $notifications
     */
    /**
     * @var \Closure(\Illuminate\Contracts\Support\MessageBag|\Illuminate\Support\ViewErrorBag): string $formatErrors
     */
    /**
     * @var mixed $sessionAlert
     */
    /**
     * @var \Illuminate\Contracts\Support\MessageBag|\Illuminate\Support\ViewErrorBag|null $sessionErrors
     */
    /**
     * @var array{
     *     type?: mixed,
     *     status?: mixed,
     *     message: string
     * } $notice
     */
    /**
     * @var string $method
     */
    /**
     * @var string $type
     */
    /**
     * @var string $message
     */
    /**
     * @var string $toastScript
     */

    use Illuminate\Support\Arr;
    use Illuminate\Support\Js;

    $notifications = [];

    $formatErrors = static function ($errors) {
        /**
         * @var \Illuminate\Contracts\Support\MessageBag|\Illuminate\Support\ViewErrorBag $errors
         */
        /**
         * @var string $html
         */
        $html = '<ul>';

        /**
         * @var string $error
         */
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

@once('xe-html-wrapper-alert')
    @foreach ($notifications as $notice)
        @php
            $method = Js::from(isset($notice['status']) ? 'toastByStatus' : 'toast')->toHtml();
            $type = Js::from($notice['status'] ?? $notice['type'])->toHtml();
            $message = Js::from($notice['message'])->toHtml();
            $toastScript = <<<JS
                jQuery(function () {
                    XE[$method]($type, $message);
                });
            JS;
        @endphp
        {!! html()->element('script')->attribute('type', 'text/javascript')->html($toastScript) !!}
    @endforeach
@endonce
