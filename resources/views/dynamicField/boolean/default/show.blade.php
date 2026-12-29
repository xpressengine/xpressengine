@include('dynamicField._showValue', [
    'fieldType' => 'boolean',
    'fieldValue' => $data['boolean']
        ? ($config->get('radioLabelYes') ?: xe_trans('xe::yes'))
        : ($config->get('radioLabelNo') ?: xe_trans('xe::no')),
])
