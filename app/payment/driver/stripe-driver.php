<?php

use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Stripe\Subscription;
use Stripe\Invoice;
use Stripe\Refund;
use Stripe\Webhook;

class StripeDriver implements PaymentDriverInterface {

    public function __construct(string $secretKey)
    {
        Stripe::setApiKey($secretKey);
    }

    /**
     * @param array $data
     * @return array
     * @throws ApiErrorException
     */
    public function createCheckoutSession(array $data): array
    {
        $session = Session::create($data);
        return $session->toArray();
    }

    /**
     * @param array $data
     * @return array
     * @throws ApiErrorException
     */
    public function createCustomer(array $data): array
    {
        $customer = Customer::create($data);
        return $customer->toArray();
    }

    /**
     * @param array $data
     * @return array
     * @throws ApiErrorException
     */
    public function createSubscription(array $data): array
    {
        $subscription = Subscription::create($data);
        return $subscription->toArray();
    }

    /**
     * @param string $subscriptionId
     * @return array
     * @throws ApiErrorException
     */
    public function cancelSubscription(string $subscriptionId): array
    {
        // $subscription = Subscription::retrieve($subscriptionId);
        $subscription = (new Subscription)->cancel($subscriptionId);
        return $subscription->toArray();
    }

    // Invoices --------------------------------------------------------------------------------------------------------

    /**
     * @param string $invoiceId
     * @return array
     * @throws ApiErrorException
     */
    public function retrieveInvoice(string $invoiceId): array
    {
        $invoice = Invoice::retrieve($invoiceId);
        return $invoice->toArray();
    }

    /**
     * @param string $invoiceId
     * @return array
     * @throws ApiErrorException
     */
    public function payInvoice(string $invoiceId): array
    {
        $invoice = Invoice::retrieve($invoiceId);
        $invoice = $invoice->pay();
        return $invoice->toArray();
    }

    /**
     * @param string $invoiceId
     * @return array
     * @throws ApiErrorException
     */
    public function finalizeInvoice(string $invoiceId): array
    {
        $invoice = Invoice::retrieve($invoiceId);
        $invoice = $invoice->finalizeInvoice();
        return $invoice->toArray();
    }

    /**
     * @param string $invoiceId
     * @return array
     * @throws ApiErrorException
     */
    public function voidInvoice(string $invoiceId): array
    {
        $invoice = Invoice::retrieve($invoiceId);
        $invoice = $invoice->voidInvoice();
        return $invoice->toArray();
    }

    /**
     * @param array $params
     * @return array
     * @throws ApiErrorException
     */
    public function allInvoices(array $params = []): array
    {
        $invoices = Invoice::all($params);
        return $invoices->toArray();
    }

    // Refunds ---------------------------------------------------------------------------------------------------------

    /**
     * @param array $data
     * @return array
     * @throws ApiErrorException
     */
    public function createRefund(array $data): array
    {
        $refund = Refund::create($data);
        return $refund->toArray();
    }

    /**
     * @param string $refundId
     * @return array
     * @throws ApiErrorException
     */
    public function retrieveRefund(string $refundId): array
    {
        $refund = Refund::retrieve($refundId);
        return $refund->toArray();
    }

    /**
     * @param array $params
     * @return array
     * @throws ApiErrorException
     */
    public function allRefunds(array $params = []): array
    {
        $refunds = Refund::all($params);
        return $refunds->toArray();
    }

    // Webhook ---------------------------------------------------------------------------------------------------------

    /**
     * @param string $payload
     * @param string $signature
     * @param string $secret
     * @return object
     * @throws SignatureVerificationException
     */
    public function verifyWebhook(string $payload, string $signature, string $secret): object
    {
        return Webhook::constructEvent($payload, $signature, $secret);
    }

}
