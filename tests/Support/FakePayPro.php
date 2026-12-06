<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Payments\PayProService;

/** دفعة "بعيدة" كما يردّها PayPro (الحقول نفسها في مرجع API). */
class FakePayProRemotePayment
{
    /** @var array<int, array<string, mixed>> */
    public array $refundCalls = [];

    public ?object $pay_method;

    public function __construct(
        public string $id,
        public string $state = 'paid',
        public int $amount = 1500,
        public ?string $paid_at = '2026-11-23T10:00:00Z',
        public int $refunded_amount = 0,
        public ?string $fail_reason = null,
    ) {
        $this->pay_method = (object) ['id' => 'ideal'];
    }

    /** @param array<string, mixed> $body */
    public function refund(array $body): object
    {
        $this->refundCalls[] = $body;

        return (object) ['id' => 'RF'.count($this->refundCalls), 'state' => 'open'];
    }
}

class FakePayProClient
{
    public int $getCalls = 0;

    public object $payments;

    public function __construct(public FakePayProRemotePayment $remote)
    {
        $this->payments = new class($this)
        {
            public function __construct(private FakePayProClient $client) {}

            public function get(string $id): FakePayProRemotePayment
            {
                $this->client->getCalls++;

                return $this->client->remote;
            }
        };
    }
}

class FakePayProService extends PayProService
{
    public function __construct(public FakePayProClient $fake) {}

    public function client(?string $apiKey = null): object
    {
        return $this->fake;
    }
}