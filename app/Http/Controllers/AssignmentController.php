<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Karigar;
use App\Support\OrderAssignments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    public function edit(Order $order)
    {
        return view('modules.karigars._assignments', [
            'order' => $order->load('customer', 'items.assignments.karigar'),
            'karigars' => Karigar::where('active', true)->orderByDesc('master_slot')->orderBy('name')->get(),
        ]);
    }
    public function update(Request $request, Order $order)
    {
        $data = $request->validate(['assignments' => ['required', 'array'], 'assignments.*' => ['nullable', 'integer', 'exists:karigars,id']]);
        DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if($order->status === 'delivered', 403);
            $pieces = $order->items()->with('assignments')->get()->flatMap->assignments;
            if (array_diff(array_keys($data['assignments']), $pieces->pluck('id')->all()) || count($data['assignments']) !== $pieces->count()) {
                throw ValidationException::withMessages(['assignments' => __('team.assignment_count')]);
            }
            foreach ($pieces as $piece) {
                $id = $data['assignments'][$piece->id] ?: null;
                OrderAssignments::validateWorker($id, $piece->karigar_id, 'assignments');
                $piece->update(['karigar_id' => $id]);
            }
        });
        return response()->json(['message' => __('team.assignments_saved')]);
    }
}
