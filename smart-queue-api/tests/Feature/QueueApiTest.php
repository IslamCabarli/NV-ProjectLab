<?php

    namespace Tests\Feature;

    use Illuminate\Foundation\Testing\RefreshDatabase;
    use Tests\TestCase;

    class QueueApiTest extends TestCase
    {
        use RefreshDatabase;

        private function add(string $name): array
        {
            return $this->postJson('/api/queue', ['name' => $name])->assertCreated()->json();
        }

        public function test_add_customer_returns_201_with_position(): void
        {
            $this->postJson('/api/queue', ['name' => 'Aysel'])
                ->assertCreated()
                ->assertHeader('Location')
                ->assertJsonPath('name', 'Aysel')
                ->assertJsonPath('status', 'Waiting')
                ->assertJsonPath('position', 1);

            $this->assertSame(2, $this->add('Murad')['position']);
        }

        public function test_validation_errors_return_422(): void
        {
            $this->postJson('/api/queue', [])->assertStatus(422)->assertJsonValidationErrors('name');
            $this->postJson('/api/queue', ['name' => str_repeat('a', 101)])->assertStatus(422);
            $this->postJson('/api/queue', ['name' => '   '])->assertStatus(422);
        }

        public function test_list_returns_waiting_in_order(): void
        {
            $this->add('A');
            $this->add('B');
            $this->add('C');
            $this->postJson('/api/queue/next')->assertOk(); // A -> Serving

            $this->getJson('/api/queue')
                ->assertOk()
                ->assertJsonCount(2)
                ->assertJsonPath('0.name', 'B')
                ->assertJsonPath('0.position', 1)
                ->assertJsonPath('1.name', 'C')
                ->assertJsonPath('1.position', 2);
        }

        public function test_show_returns_position_and_404(): void
        {
            $this->add('A');
            $b = $this->add('B');

            $this->getJson("/api/queue/{$b['id']}")->assertOk()->assertJsonPath('position', 2);
            $this->getJson('/api/queue/9999')->assertStatus(404)->assertJsonPath('message', 'Resurs tapılmadı.');
        }

        public function test_next_follows_fifo_and_status_flow(): void
        {
            $a = $this->add('A');
            $b = $this->add('B');

            $this->postJson('/api/queue/next')->assertOk()
                ->assertJsonPath('id', $a['id'])->assertJsonPath('status', 'Serving');

            $this->postJson('/api/queue/next')->assertOk()->assertJsonPath('id', $b['id']);

            $this->getJson("/api/queue/{$a['id']}")->assertJsonPath('status', 'Completed')->assertJsonPath('position', null);
            $this->getJson("/api/queue/{$b['id']}")->assertJsonPath('status', 'Serving');
        }

        public function test_same_customer_is_never_called_twice(): void
        {
            foreach (range(1, 10) as $i) {
                $this->add("C{$i}");
            }

            $called = [];
            for ($i = 0; $i < 10; $i++) {
                $called[] = $this->postJson('/api/queue/next')->assertOk()->json('id');
            }

            $this->assertCount(10, array_unique($called));
        }

        public function test_next_on_empty_queue_returns_404_and_completes_last(): void
        {
            $a = $this->add('A');
            $this->postJson('/api/queue/next')->assertOk();
            $this->postJson('/api/queue/next')->assertStatus(404);

            $this->getJson("/api/queue/{$a['id']}")->assertJsonPath('status', 'Completed');
        }

        public function test_delete_waiting_returns_204_and_others_409(): void
        {
            $a = $this->add('A');
            $b = $this->add('B');
            $this->postJson('/api/queue/next'); // A -> Serving

            $this->deleteJson("/api/queue/{$a['id']}")->assertStatus(409);
            $this->deleteJson("/api/queue/{$b['id']}")->assertNoContent();
            $this->getJson("/api/queue/{$b['id']}")->assertStatus(404);
            $this->deleteJson('/api/queue/9999')->assertStatus(404);
        }
    }
