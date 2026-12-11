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

        private const MAX_CLAIM_ATTEMPTS = 5;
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

        /**
         * Növbəti müştərini çağırır: Waiting -> Serving.
         * Əvvəl çağırılmış (id-si kiçik) Serving müştərilər Completed olur.
         * Gözləyən yoxdursa null qaytarır.
         */
        public function callNext(): ?QueueEntry
        {
            return DB::transaction(function () {
                for ($attempt = 0; $attempt < self::MAX_CLAIM_ATTEMPTS; $attempt++) {
                    // 1) Ən köhnə gözləyən sətri kilidlə; başqasının kilidlədiyini ötür
                    $candidate = QueueEntry::where('status', QueueStatus::Waiting->value)
                        ->orderBy('id')
                        ->lock('for update skip locked')
                        ->first();

                    if ($candidate === null) {
                        // Gözləyən qalmayıb: hazırda xidmət alan müştəri bitir
                        QueueEntry::where('status', QueueStatus::Serving->value)
                            ->update(['status' => QueueStatus::Completed->value]);

                        return null;
                    }

                    // 2) Şərtli UPDATE: yalnız hələ də Waiting olan sətir dəyişir
                    $claimed = QueueEntry::where('id', $candidate->id)
                        ->where('status', QueueStatus::Waiting->value)
                        ->update([
                            'status' => QueueStatus::Serving->value,
                            'called_at' => now(),
                        ]);

                    if ($claimed === 1) {
                        // 3) Əvvəlki Serving müştərilər tamamlanır
                        QueueEntry::where('status', QueueStatus::Serving->value)
                            ->where('id', '<', $candidate->id)
                            ->update(['status' => QueueStatus::Completed->value]);

                        return $candidate->refresh();
                    }
                    // başqası bizdən əvvəl götürüb: növbəti namizədi yoxla
                }

                return null;
            });
        }
    }
