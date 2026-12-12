<?php

    namespace App\Console\Commands;

    use App\Services\QueueService;
    use Illuminate\Console\Command;

    class SeedQueueCommand extends Command
    {
        protected $signature = 'queue:seed {count=20 : Əlavə ediləcək müştəri sayı}';

        protected $description = 'Sınaq üçün növbəyə N müştəri əlavə edir';

        public function handle(QueueService $queue): int
        {
            $count = (int) $this->argument('count');

            for ($i = 1; $i <= $count; $i++) {
                $queue->add("Customer {$i}");
            }

            $this->info("{$count} müştəri əlavə edildi.");

            return self::SUCCESS;
        }
    }
