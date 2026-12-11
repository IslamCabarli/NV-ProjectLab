<?php

    namespace App\Services;

    use App\Enums\QueueStatus;
    use App\Exceptions\QueueEntryNotRemovableException;
    use App\Models\QueueEntry;
    use Illuminate\Database\Eloquent\Collection;
    use Illuminate\Support\Facades\DB;

    class QueueService
    {
        /** Müştərini növbənin sonuna əlavə edir. */
        public function add(string $name): QueueEntry
        {
            $entry = QueueEntry::create([
                'name' => $name,
                'status' => QueueStatus::Waiting,
            ]);

            return $this->withPosition($entry);
        }

        /** Gözləyənləri sıra ilə qaytarır (position = 1, 2, 3 ...). */
        public function waiting(): Collection
        {
            $entries = QueueEntry::where('status', QueueStatus::Waiting->value)
                ->orderBy('id')
                ->get();

            foreach ($entries as $i => $entry) {
                $entry->setAttribute('position', $i + 1);
            }

            return $entries;
        }

        public function find(int $id): QueueEntry
        {
            return $this->withPosition(QueueEntry::findOrFail($id));
        }

        /** Müştərini növbədən silir (yalnız Waiting). */
        public function remove(int $id): void
        {
            DB::transaction(function () use ($id) {
                $entry = QueueEntry::lockForUpdate()->findOrFail($id);

                if ($entry->status !== QueueStatus::Waiting) {
                    throw new QueueEntryNotRemovableException();
                }

                $entry->delete();
            });
        }

        /** Yalnız Waiting müştəri üçün "position" hesablayır, qalanı üçün null. */
        private function withPosition(QueueEntry $entry): QueueEntry
        {
            $position = null;

            if ($entry->status === QueueStatus::Waiting) {
                $position = QueueEntry::where('status', QueueStatus::Waiting->value)
                        ->where('id', '<', $entry->id)
                        ->count() + 1;
            }

            $entry->setAttribute('position', $position);

            return $entry;
        }
    }
