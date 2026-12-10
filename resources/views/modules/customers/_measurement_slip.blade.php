<article class="receipt measurement-slip">
    <header class="measurement-slip__header">
        <h1>{{ __('ui.app_name') }}</h1>
        <h2>{{ __('measurements.title') }}</h2>
        <p>{{ $customer->name }}@if ($customer->phone) · <span dir="ltr">{{ $customer->phone }}</span>@endif</p>
        <p>{{ __('measurements.slip_date') }}: <span dir="ltr">{{ now()->format('d-m-Y') }}</span></p>
    </header>

    @foreach (config('garments.parts') as $part => $config)
        @if ($measurement = $measurements->get($part))
            <section class="measurement-slip__part">
                <h3>{{ __('measurements.parts.' . $part) }}</h3>
                <dl>
                    @foreach ($config['fields'] as $field)
                        @if (isset($measurement->sizes[$field]))
                            @php([$whole, $fraction] = \App\Support\Size::split($measurement->sizes[$field]))
                            <div><dt>{{ __('measurements.fields.' . $field) }}</dt><dd dir="ltr">{{ $whole }}{{ $fraction ? ' ' . $fraction : '' }} {{ __('measurements.inches') }}</dd></div>
                        @endif
                    @endforeach
                </dl>
                @foreach ($config['options'] as $option => $choices)
                    @if ($selected = data_get($measurement->options, $option))
                        <p><strong>{{ __('measurements.options.' . $option . '.label') }}:</strong> {{ __('measurements.options.' . $option . '.values.' . $selected) }}</p>
                    @endif
                @endforeach
                @if ($measurement->note)
                    <p><strong>{{ __('measurements.note') }}:</strong> {{ $measurement->note }}</p>
                @endif
            </section>
        @endif
    @endforeach
</article>

<div class="receipt-actions button-row modal__actions">
    <x-button variant="secondary" data-modal-close>{{ __('receipt.close') }}</x-button>
    <x-button icon="printer" data-measurements-print>{{ __('receipt.print') }}</x-button>
</div>
