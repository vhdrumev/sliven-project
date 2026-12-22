<?php

class Payment {

    private PaymentDriverInterface $driver;

    public function __construct(PaymentDriverInterface $driver) {
        $this->driver = $driver;
    }

    /**
     * @param array $data
     * @return array
     */
    public function checkout(array $data): array
    {
        return $this->driver->createCheckoutSession($data);
    }

    /**
     * @param array $data
     * @return array
     */
    public function customer(array $data): array
    {
        return $this->driver->createCustomer($data);
    }

    /**
     * @param array $data
     * @return array
     */
    public function subscription(array $data): array
    {
        return $this->driver->createSubscription($data);
    }

    /**
     * @param string $subscriptionId
     * @return array
     */
    public function cancelSubscription(string $subscriptionId): array
    {
        return $this->driver->cancelSubscription($subscriptionId);
    }

    public function refunds(): Refund
    {
        return new Refund($this->driver);
    }

}
