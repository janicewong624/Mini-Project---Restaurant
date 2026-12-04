<?php
require_once __DIR__ . '/../data/PaymentData.php';
require_once __DIR__ . '/ReceiptService.php';

class PaymentService {
    const METHODS = ['Cash', 'Online Payment'];
    const ONLINE_TYPES = ['TNG eWallet', 'Credit/Debit Card'];
    const SERVICE_RATE = 0.10;
    const SST_RATE     = 0.06;

    private PaymentData $data;

    public function __construct() {
        $this->data = new PaymentData();
    }

    public function getAll(): array             { return $this->data->findAll(); }
    public function getById(string $id): ?array { return $this->data->findById($id); }
    public function getPayableOrders(): array   { return $this->data->getPayableOrders(); }

    /** @return array{gross:float,service:float,sst:float,nett:float} */
    public static function calculate(float $gross): array {
        $service = round($gross * self::SERVICE_RATE, 2);
        $sst     = round(($gross + $service) * self::SST_RATE, 2);
        return ['gross' => $gross, 'service' => $service, 'sst' => $sst, 'nett' => round($gross + $service + $sst, 2)];
    }

    private function checkMethod(string $method, string $onlineType): array {
        $errors = [];
        if ($method === '') {
            $errors[] = "Please select a payment method.";
        } elseif (!in_array($method, self::METHODS, true)) {
            $errors[] = "Invalid payment method.";
        } elseif ($method === 'Online Payment') {
            if ($onlineType === '')                                   $errors[] = "Please select an online payment type.";
            elseif (!in_array($onlineType, self::ONLINE_TYPES, true)) $errors[] = "Invalid online payment type.";
        }
        $store = ($method === 'Online Payment') ? $onlineType : null;
        return [$errors, $store];
    }

    public function add(string $orderID, string $method, string $onlineType = ''): array {
        $orderID = trim($orderID);
        $errors = [];
        if ($orderID === '') $errors[] = "Please select an order.";
        [$methodErrors, $onlineStore] = $this->checkMethod($method, $onlineType);
        $errors = array_merge($errors, $methodErrors);
        if ($errors) return ['success' => false, 'errors' => $errors];

        $order = $this->data->getOrder($orderID);
        if (!$order)                               return $this->fail("Order not found.");
        if ($order['orderStatus'] === 'Cancelled') return $this->fail("A cancelled order cannot be paid.");
        if ((float)$order['totalAmount'] <= 0)     return $this->fail("Order total must be greater than 0.");

        $existing = $this->data->findByOrder($orderID);
        if ($existing && $existing['paymentStatus'] === 'Completed') return $this->fail("This order has already been paid.");
        if ($existing && $existing['paymentStatus'] === 'Cancelled') return $this->fail("The payment for this order was cancelled.");

        $calc   = self::calculate((float)$order['totalAmount']);   // 金額一律由訂單算出
        $amount = $calc['nett'];

        try {
            $this->data->begin();
            if ($existing) {
                $paymentID = $existing['paymentID'];
                $this->data->completePending($paymentID, $amount, $calc['service'], $calc['sst'], $method, $onlineStore);
            } else {
                $paymentID = $this->data->insert($orderID, $amount, $calc['service'], $calc['sst'], $method, $onlineStore, 'Completed');
            }
            $this->data->setOrderStatus($orderID, 'Completed');
            (new ReceiptService($this->data->pdo()))->generate($paymentID);
            $this->data->commit();
        } catch (Throwable $ex) {
            $this->data->rollBack();
            return $this->fail("Payment failed, nothing was saved. Please try again.");
        }
        return ['success' => true, 'errors' => [], 'id' => $paymentID];
    }

    public function updateMethod(string $id, string $method, string $onlineType = ''): array {
        $payment = $this->data->findById($id);
        if (!$payment)                                 return $this->fail("Payment record not found.");
        if ($payment['paymentStatus'] === 'Cancelled') return $this->fail("A cancelled payment cannot be edited.");

        [$errors, $onlineStore] = $this->checkMethod($method, $onlineType);
        if ($errors) return ['success' => false, 'errors' => $errors];

        $this->data->updateMethod($id, $method, $onlineStore);
        return ['success' => true, 'errors' => []];
    }

    public function cancel(string $id): array {
        $payment = $this->data->findById($id);
        if (!$payment)                                 return $this->fail("Payment record not found.");
        if ($payment['paymentStatus'] === 'Cancelled') return $this->fail("This payment is already cancelled.");

        try {
            $this->data->begin();
            $this->data->setStatus($id, 'Cancelled');
            $this->data->setOrderStatus($payment['orderID'], 'Pending');
            $this->data->commit();
        } catch (Throwable $ex) {
            $this->data->rollBack();
            return $this->fail("Cancel failed. Please try again.");
        }
        return ['success' => true, 'errors' => []];
    }

    private function fail(string $msg): array {
        return ['success' => false, 'errors' => [$msg]];
    }

    public function getPendingByOrder(string $orderID): ?array {
        $p = $this->data->findByOrder($orderID);
        return ($p && $p['paymentStatus'] === 'Pending') ? $p : null;
    }
}