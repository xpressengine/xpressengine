@php
    /**
     * @var array<array-key, array<string, mixed>|string> $types
     */
    /**
     * @var string $selectedTypeId
     */
    /**
     * @var array-key $id
     */
    /**
     * @var array<string, mixed>|string $menuType
     */
    /**
     * @var string $typeId
     */
    /**
     * @var bool $isSelected
     */

    use Illuminate\Support\Arr;
@endphp


<div class="xe-container xe-menu-type-list">
    <div class="row">
        @foreach ($types as $id => $menuType)
            @php
                $typeId = short_module_id($menuType['id']);
                $isSelected = short_module_id($selectedTypeId) === $typeId;
            @endphp
            <div class="xe-col-6 xe-col-sm-6 xe-col-md-6 xe-col-lg-6">
                <div @class(['card', 'card--active' => $isSelected])>
                    <input
                            hidden
                            type="radio"
                            name="selectType"
                            value="{{ $typeId }}"
                            @checked($isSelected)
                    />
                    <div class="card-header">
                        <div class="card-img-top"
                            style="background-image: url('{{ Arr::first($menuType['screenshot']) ?? '/assets/core/common/img/default_image_196x140.jpg' }}')"
                        ></div>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">
                            {{ $menuType['title'] }}
                        </h5>
                        <p class="card-text">
                            {{ $menuType['description'] }}
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- blade-formatter-disable --}}<script>
$(function () {
    const $card = $('.xe-menu-type-list .card')
    const $radio = $('.xe-menu-type-list input[type=radio]')
    $card.on('click', function () {
        $radio.prop('checked', false)
        $card.removeClass('card--active')
        $(this).addClass('card--active')
        $(this).find('input[type=radio]').prop('checked', true)
    });
});
</script>{{-- blade-formatter-enable --}}
