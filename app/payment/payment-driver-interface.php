<?php

interface PaymentDriverInterface {

    public function createCheckoutSession(array $data): array;
    public function createCustomer(array $data): array;
    public function createSubscription(array $data): array;
    public function cancelSubscription(string $subscriptionId): array;

    public function retrieveInvoice(string $invoiceId): array;
    public function payInvoice(string $invoiceId): array;
    public function finalizeInvoice(string $invoiceId): array;
    public function voidInvoice(string $invoiceId): array;
    public function allInvoices(array $params = []): array;

    public function createRefund(array $data): array;
    public function retrieveRefund(string $refundId): array;
    public function allRefunds(array $params = []): array;

    public function verifyWebhook(string $payload, string $signature, string $secret): object;

}
