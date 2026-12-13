<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Karigar;
use Illuminate\Validation\ValidationException;

class OrderAssignments
{
    // Called within the order transaction. Keep item IDs and existing dress assignments on edits.
    public static function sync(Order $order, array $items): void
    {
        $order->items()->whereNotIn('garment', array_column($items, 'garment'))->delete();
        foreach ($items as $index => $data) {
            $item = $order->items()->updateOrCreate(['garment' => $data['garment']], [
                'quantity' => $data['quantity'], 'price' => $data['price'],
            ]);
            $item->assignments()->where('piece', '>', $data['quantity'])->delete();
            if (isset($data['assignments']) && count($data['assignments']) !== (int) $data['quantity']) {
                throw ValidationException::withMessages(["items.$index.assignments" => __('team.assignment_count')]);
            }
            for ($piece = 1; $piece <= $data['quantity']; $piece++) {
                $assignment = $item->assignments()->firstOrCreate(['piece' => $piece]);
                if (array_key_exists('assignments', $data)) {
                    $id = $data['assignments'][$piece - 1] ?: null;
                    self::validateWorker($id, $assignment->karigar_id, "items.$index.assignments");
                    $assignment->update(['karigar_id' => $id]);
                }
            }
        }
    }

    public static function validateWorker($id, $previous, string $key): void
    {
        if ($id !== null && (int) $id !== (int) $previous && !Karigar::whereKey($id)->where('active', true)->exists()) {
            throw ValidationException::withMessages([$key => __('team.inactive_error')]);
        }
    }
}
