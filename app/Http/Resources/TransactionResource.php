<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'invoice_number' => $this->invoice_number,
            'customer'       => new CustomerResource($this->whenLoaded('customer')),
            'items'          => TransactionItemResource::collection($this->whenLoaded('items')),
            'subtotal'       => (float) $this->subtotal,
            'tax'            => (float) $this->tax,
            'total'          => (float) $this->total,
            'status'         => $this->status,
            'notes'          => $this->notes,
            'created_at'     => $this->created_at->toDateTimeString(),
        ];
    }
}