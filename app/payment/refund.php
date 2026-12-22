<?php

class Refund
{
    private PaymentDriverInterface $driver;

    public function __construct(PaymentDriverInterface $driver)
    {
        $this->driver = $driver;
    }

    /**
     * @param array $data
     * @return array
     */
    public function create(array $data): array
    {
        return $this->driver->createRefund($data);
    }
}
