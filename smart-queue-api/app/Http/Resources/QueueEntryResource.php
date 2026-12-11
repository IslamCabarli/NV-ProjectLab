<?php

    namespace App\Http\Resources;

    use Illuminate\Http\Request;
    use Illuminate\Http\Resources\Json\JsonResource;

    /** @mixin \App\Models\QueueEntry */
    class QueueEntryResource extends JsonResource
    {
        public static $wrap = null;

        public function toArray(Request $request): array
        {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'status' => $this->status->value,
                'createdAt' => $this->created_at->utc()->toIso8601ZuluString(),
                // yalnız service "position" təyin edəndə göstərilir
                'position' => $this->when(
                    array_key_exists('position', $this->resource->getAttributes()),
                    fn () => $this->resource->getAttribute('position')
                ),
            ];
        }
    }
