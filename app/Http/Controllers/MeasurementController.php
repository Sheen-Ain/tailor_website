<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Size;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeasurementController extends Controller
{
    public function edit(Customer $customer, string $part): View
    {
        return view('modules.measurements._form', [
            'customer' => $customer,
            'part' => $part,
            'config' => config("garments.parts.{$part}"),
            'measurement' => $customer->measurements()->where('part', $part)->first(),
        ]);
    }

    public function update(Request $request, Customer $customer, string $part): JsonResponse
    {
        $config = config("garments.parts.{$part}");
        $fractions = array_keys(config('garments.fractions'));

        $rules = ['note' => ['nullable', 'string', 'max:500']];
        $messages = ['note.max' => __('measurements.validation.note_max')];

        foreach ($config['fields'] as $field) {
            $rules[$field] = ["required_with:{$field}_fraction", 'nullable', 'integer', 'min:1', 'max:200'];
            $rules["{$field}_fraction"] = ['nullable', Rule::in($fractions)];

            $messages["{$field}.required_with"] = __('measurements.validation.whole_missing');
            $messages["{$field}.integer"] = __('measurements.validation.whole');
            $messages["{$field}.min"] = __('measurements.validation.range');
            $messages["{$field}.max"] = __('measurements.validation.range');
            $messages["{$field}_fraction.in"] = __('measurements.validation.choice');
        }

        foreach ($config['options'] as $option => $choices) {
            $rules[$option] = ['nullable', Rule::in($choices)];
            $messages["{$option}.in"] = __('measurements.validation.choice');
        }

        $data = $request->validate($rules, $messages);

        $sizes = [];
        foreach ($config['fields'] as $field) {
            $size = Size::combine($data[$field] ?? null, $data["{$field}_fraction"] ?? null);

            if ($size !== null) {
                $sizes[$field] = $size;
            }
        }

        $options = [];
        foreach (array_keys($config['options']) as $option) {
            if (! empty($data[$option])) {
                $options[$option] = $data[$option];
            }
        }

        $customer->measurements()->updateOrCreate(
            ['part' => $part],
            ['sizes' => $sizes, 'options' => $options, 'note' => $data['note'] ?? null],
        );

        return response()->json(['message' => __('measurements.saved')]);
    }
}