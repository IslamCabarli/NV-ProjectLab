<?php

    namespace App\Console\Commands;

    use App\Enums\QueueStatus;
    use App\Models\QueueEntry;
    use App\Services\QueueService;
    use Illuminate\Console\Command;
    use Illuminate\Support\Facades\DB;

    class CallNextCommand extends Command
    {
        protected $signature = 'queue:call-next
                            {--naive : Kilidsiz (səhv) variant, yalnız nümayiş üçün}
                            {--at= : Bu unix millisaniyə vaxtına qədər gözlə}';

        protected $description = 'Concurrency sınağı: növbəti müştərini çağırır';

        public function handle(QueueService $queue): int
        {
            DB::connection()->getPdo(); // bağlantını əvvəlcədən aç

            // bütün proseslər eyni anda başlasın
            if ($at = $this->option('at')) {
                while (microtime(true) * 1000 < (float) $at) {
                    usleep(1000);
                }
            }

            $entry = $this->option('naive') ? $this->naiveCallNext() : $queue->callNext();

            $this->line($entry ? 'CALLED:' . $entry->id : 'EMPTY');

            return self::SUCCESS;
        }

        /** Race condition nümayişi: oxu, gözlə, yaz (kilid yoxdur). */
        private function naiveCallNext(): ?QueueEntry
        {
            $entry = QueueEntry::where('status', QueueStatus::Waiting->value)->orderBy('id')->first();

            if ($entry === null) {
                return null;
            }

            usleep(200_000); // oxuma ilə yazma arasındakı pəncərəni böyüdür

            $entry->update(['status' => QueueStatus::Serving->value, 'called_at' => now()]);

            return $entry;
        }
    }
