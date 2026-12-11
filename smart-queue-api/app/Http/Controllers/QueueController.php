<?php

    namespace App\Http\Controllers;

    use App\Http\Requests\StoreQueueEntryRequest;
    use App\Http\Resources\QueueEntryResource;
    use App\Services\QueueService;
    use Illuminate\Http\JsonResponse;
    use Illuminate\Http\Request;
    use Illuminate\Http\Response;

    class QueueController extends Controller
    {
        public function __construct(private readonly QueueService $queue)
        {
        }

        /** POST /api/queue */
        public function store(StoreQueueEntryRequest $request): JsonResponse
        {
            $entry = $this->queue->add($request->validated('name'));

            return (new QueueEntryResource($entry))
                ->response()
                ->setStatusCode(201)
                ->header('Location', url("/api/queue/{$entry->id}"));
        }

        /** GET /api/queue */
        public function index(Request $request): JsonResponse
        {
            $items = QueueEntryResource::collection($this->queue->waiting())->resolve($request);

            return response()->json($items);
        }

        /** GET /api/queue/{id} */
        public function show(int $id): QueueEntryResource
        {
            return new QueueEntryResource($this->queue->find($id));
        }

        /** POST /api/queue/next */
        public function next(): QueueEntryResource|JsonResponse
        {
            $entry = $this->queue->callNext();

            if ($entry === null) {
                return response()->json(['message' => 'Növbədə gözləyən müştəri yoxdur.'], 404);
            }

            return new QueueEntryResource($entry);
        }

        /** DELETE /api/queue/{id} */
        public function destroy(int $id): Response
        {
            $this->queue->remove($id);

            return response()->noContent();
        }
    }
