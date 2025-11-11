<?php
declare(strict_types=1);

/**
 * Lunu payment method model
 *
 * @category    Lunu
 * @package     Lunu_Merchant
 * @author      Lunu Solutions GmbH
 * @copyright   Lunu Solutions GmbH (https://lunu.io)
 * @license     https://opensource.org/licenses/MIT The MIT License (MIT)
 */

namespace Lunu\Merchant\Model;

use Magento\Directory\Model\CountryFactory;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Response\Http;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Payment\Helper\Data;
use Magento\Payment\Model\Method\AbstractMethod;
use Magento\Payment\Model\Method\Logger;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Model\Order\Email\Sender\OrderSender;
use Psr\Log\LoggerInterface;

/**
 * Lunu Payment Gateway Model
 */
class Payment extends AbstractMethod
{
    // Payment statuses
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_AWAITING_CONFIRMATION = 'awaiting_payment_confirmation';

    // Plugin version and identification
    public const VERSION = '2.0.1';
    public const USER_AGENT_ORIGIN = 'Lunu Magento 2';
    public const CODE = 'lunu_merchant';
    public const LUNU_DEFAULT_EXPIRES = 3600;

    // API endpoints
    private const API_ENDPOINT_PRODUCTION = 'api.lunupay.com';
    private const API_ENDPOINT_SANDBOX = 'api.sandbox.lunupay.com';
    private const WIDGET_VERSION_PRODUCTION = 'alpha';
    private const WIDGET_VERSION_SANDBOX = 'sandbox';

    /**
     * @var string
     */
    protected $_code = self::CODE;

    /**
     * @var bool
     */
    protected $_isInitializeNeeded = true;

    /**
     * @var UrlInterface
     */
    protected $urlBuilder;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var OrderManagementInterface
     */
    protected $orderManagement;

    /**
     * @var Order
     */
    private $order;

    /**
     * @var OrderSender
     */
    private $orderSender;

    /**
     * @var LoggerInterface
     */
    private $lunuLogger;

    /**
     * @var string
     */
    public $errorMessage = '';

    /**
     * @var string
     */
    public $rowBody = '';

    /**
     * Payment constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param ExtensionAttributesFactory $extensionFactory
     * @param AttributeValueFactory $customAttributeFactory
     * @param Data $paymentData
     * @param ScopeConfigInterface $scopeConfig
     * @param Logger $logger
     * @param UrlInterface $urlBuilder
     * @param StoreManagerInterface $storeManager
     * @param OrderManagementInterface $orderManagement
     * @param Order $order
     * @param OrderSender $orderSender
     * @param LoggerInterface $lunuLogger
     * @param array $data
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ExtensionAttributesFactory $extensionFactory,
        AttributeValueFactory $customAttributeFactory,
        Data $paymentData,
        ScopeConfigInterface $scopeConfig,
        Logger $logger,
        UrlInterface $urlBuilder,
        StoreManagerInterface $storeManager,
        OrderManagementInterface $orderManagement,
        Order $order,
        OrderSender $orderSender,
        LoggerInterface $lunuLogger,
        array $data = [],
        AbstractResource $resource = null,
        AbstractDb $resourceCollection = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $extensionFactory,
            $customAttributeFactory,
            $paymentData,
            $scopeConfig,
            $logger,
            $resource,
            $resourceCollection,
            $data
        );

        $this->urlBuilder = $urlBuilder;
        $this->storeManager = $storeManager;
        $this->orderManagement = $orderManagement;
        $this->order = $order;
        $this->orderSender = $orderSender;
        $this->lunuLogger = $lunuLogger;
    }

    /**
     * Log Lunu payment operations
     *
     * @param string $message
     * @param mixed $data
     * @return void
     */
    private function lunuLog(string $message = '', $data = null): void
    {
        $this->errorMessage = $message;
        
        if (!$this->getConfigData('logs_enabled')) {
            return;
        }

        $logData = [
            'message' => $message,
            'data' => $data
        ];

        $this->lunuLogger->info('Lunu Payment: ' . $message, $logData);
    }

    /**
     * Get API endpoint based on environment
     *
     * @param bool $sandbox
     * @return string
     */
    private function getApiEndpoint(bool $sandbox): string
    {
        return $sandbox ? self::API_ENDPOINT_SANDBOX : self::API_ENDPOINT_PRODUCTION;
    }

    /**
     * Get widget version based on environment
     *
     * @param bool $sandbox
     * @return string
     */
    private function getWidgetVersion(bool $sandbox): string
    {
        return $sandbox ? self::WIDGET_VERSION_SANDBOX : self::WIDGET_VERSION_PRODUCTION;
    }

    /**
     * Make API request to Lunu processing service
     *
     * @param string $route
     * @param array $data
     * @param array $headers
     * @return array|null
     */
    public function request(
        string $route = '',
        array $data = [],
        array $headers = []
    ): ?array {
        $sandbox = (bool)$this->getConfigData('test');
        $appId = $this->getConfigData($sandbox ? 'sandbox_app_id' : 'app_id');
        $apiSecret = $this->getConfigData($sandbox ? 'sandbox_api_secret' : 'api_secret');

        // Check if credentials were passed
        if (empty($appId) || empty($apiSecret)) {
            $this->lunuLog('Auth token missing');
            return null;
        }

        $url = 'https://' . $this->getApiEndpoint($sandbox) . '/api/v1/payments/' . $route;

        $curl = curl_init($url);
        if ($curl === false) {
            $this->lunuLog('Failed to initialize cURL');
            return null;
        }

        curl_setopt_array($curl, [
            CURLOPT_POST => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => array_merge([
                'Authorization: Basic ' . base64_encode($appId . ':' . $apiSecret),
                'Content-Type: application/json'
            ], $headers),
            CURLOPT_USERAGENT => self::USER_AGENT_ORIGIN . ' v' . self::VERSION,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);

        $rawResponse = curl_exec($curl);
        $this->rowBody = $rawResponse !== false ? $rawResponse : '';
        
        if ($rawResponse === false) {
            $error = curl_error($curl);
            curl_close($curl);
            $this->lunuLog('cURL error', ['error' => $error]);
            return null;
        }

        $decodedResponse = json_decode($rawResponse, true);
        $response = $decodedResponse ?: $rawResponse;
        $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        // Remove sensitive data from logs
        unset($data['email']);

        if ($httpStatus === 200 && !empty($response['response'])) {
            $this->lunuLog('API Request successful', [
                'url' => $url,
                'request_data' => $data,
                'status' => $httpStatus
            ]);
            return $response['response'];
        }

        $this->lunuLog('API Request failed', [
            'url' => $url,
            'request_data' => $data,
            'status' => $httpStatus,
            'body' => $rawResponse
        ]);
        
        return null;
    }

    /**
     * Create Lunu payment request for order
     *
     * @param Order $order
     * @return array|null
     */
    public function getLunuRequest(Order $order): ?array
    {
        $order->setCanSendNewEmailFlag(false);

        $shopOrderId = $order->getIncrementId();
        $description = ['Order #' . $shopOrderId];
        
        foreach ($order->getAllItems() as $item) {
            $description[] = number_format((float)$item->getQtyOrdered(), 0) . ' × ' . $item->getName();
        }

        $paymentTimeout = (int)trim((string)$this->getConfigData('payment_timeout'));
        if ($paymentTimeout < 1) {
            $paymentTimeout = self::LUNU_DEFAULT_EXPIRES;
        }

        $time = time();

        $lunuPayment = $this->request('create', [
            'email' => $order->getCustomerEmail(),
            'shop_order_id' => $shopOrderId,
            'callback_url' => $this->urlBuilder->getUrl('lunu/payment/callback'),
            'amount' => (string)(float)$order->getGrandTotal(),
            'fiat_code' => (string)$order->getOrderCurrencyCode(),
            'amount_of_shipping' => (string)(float)$order->getShippingInclTax(),
            'description' => implode(', ', $description),
            'expires' => date("c", $time + $paymentTimeout),
        ], [
            'Idempotence-Key: magento_' . $time . '_' . $shopOrderId
        ]);

        if (empty($lunuPayment)) {
            return null;
        }

        $lunuPaymentId = $lunuPayment['id'] ?? null;
        $confirmationToken = $lunuPayment['confirmation_token'] ?? null;
        
        if (empty($lunuPaymentId) || empty($confirmationToken)) {
            $this->lunuLog('Invalid payment response', ['payment' => $lunuPayment]);
            return null;
        }

        $payment = $order->getPayment();
        $payment->setAdditionalInformation('lunu_payment_id', $lunuPaymentId);
        $payment->setAdditionalInformation('lunu_payment_status', self::STATUS_PENDING);
        $payment->save();

        $sandbox = (bool)$this->getConfigData('test');
        
        return [
            'status' => true,
            'payment_url' => 'https://widget.lunupay.com/' . 
                $this->getWidgetVersion($sandbox) . 
                '/#/?' . http_build_query([
                    'action' => 'select',
                    'token' => $confirmationToken,
                    'success' => $this->urlBuilder->getUrl('checkout/onepage/success'),
                    'cancel' => $this->urlBuilder->getUrl('lunu/payment/cancelOrder'),
                    'enableLunuGift' => $this->getConfigData('lunu_gift_enabled')
                ])
        ];
    }

    /**
     * Validate and process Lunu payment callback
     *
     * @return void
     */
    public function validateLunuCallback(): void
    {
        $callbackJsonInput = file_get_contents('php://input');
        $callbackData = json_decode($callbackJsonInput, true);

        $this->lunuLog('Payment callback received', $callbackData);

        if (!is_array($callbackData)) {
            $this->lunuLog('Invalid callback data', ['json' => $callbackJsonInput]);
            return;
        }

        $callbackPaymentId = $callbackData['id'] ?? null;
        if (empty($callbackPaymentId)) {
            $this->lunuLog('Missing payment ID in callback');
            return;
        }

        $shopOrderId = $callbackData['shop_order_id'] ?? null;
        if (empty($shopOrderId)) {
            $this->lunuLog('Missing shop order ID in callback');
            return;
        }

        $callbackPaymentStatus = strtolower($callbackData['status'] ?? '');
        $validStatuses = [
            self::STATUS_AWAITING_CONFIRMATION,
            self::STATUS_PAID,
            self::STATUS_FAILED,
            self::STATUS_EXPIRED,
            self::STATUS_CANCELED
        ];
        
        if (!in_array($callbackPaymentStatus, $validStatuses, true)) {
            $this->lunuLog('Invalid payment status in callback', [
                'status' => $callbackPaymentStatus
            ]);
            return;
        }

        $order = $this->order->loadByIncrementId($shopOrderId);
        if (empty($order) || !$order->getIncrementId()) {
            $this->lunuLog('Order not found', ['order_id' => $shopOrderId]);
            return;
        }

        $payment = $order->getPayment();
        if (empty($payment)) {
            $this->lunuLog('Payment not found for order', ['order_id' => $shopOrderId]);
            return;
        }

        $lunuPaymentCurrentStatus = $payment->getAdditionalInformation('lunu_payment_status');
        $completedStatuses = [
            self::STATUS_PAID,
            self::STATUS_FAILED,
            self::STATUS_CANCELED,
            self::STATUS_EXPIRED
        ];
        
        if ($callbackPaymentStatus === $lunuPaymentCurrentStatus || 
            in_array($lunuPaymentCurrentStatus, $completedStatuses, true)) {
            $this->lunuLog('Payment already processed', [
                'current_status' => $lunuPaymentCurrentStatus,
                'callback_status' => $callbackPaymentStatus
            ]);
            return;
        }

        $lunuPaymentId = $payment->getAdditionalInformation('lunu_payment_id');
        if (empty($lunuPaymentId) || $lunuPaymentId !== $callbackPaymentId) {
            $this->lunuLog('Payment ID mismatch', [
                'expected' => $lunuPaymentId,
                'received' => $callbackPaymentId
            ]);
            return;
        }

        $lunuPayment = $this->request('get/' . $callbackPaymentId);

        $this->lunuLog('Payment verification', $lunuPayment);

        if (empty($lunuPayment)) {
            $this->lunuLog('Payment not found in Lunu system', ['payment_id' => $callbackPaymentId]);
            return;
        }

        $lunuPaymentStatus = strtolower($lunuPayment['status'] ?? '');
        if (!in_array($lunuPaymentStatus, $validStatuses, true)) {
            $this->lunuLog('Invalid payment status from API', ['status' => $lunuPaymentStatus]);
            return;
        }

        $lunuPaymentAmount = (float)($lunuPayment['amount'] ?? 0);
        $orderAmount = (float)$order->getGrandTotal();

        if (abs($orderAmount - $lunuPaymentAmount) > 0.01) {
            $this->lunuLog('Payment amount mismatch', [
                'order_amount' => $orderAmount,
                'payment_amount' => $lunuPaymentAmount
            ]);
            return;
        }

        $payment->setAdditionalInformation('lunu_payment_status', $lunuPaymentStatus);
        $config = $order->getConfig();

        if ($lunuPaymentStatus === self::STATUS_AWAITING_CONFIRMATION) {
            $order->setState(Order::STATE_PAYMENT_REVIEW);
            $order->setStatus($config->getStateDefaultStatus(Order::STATE_PAYMENT_REVIEW));
            $order->save();
            $this->lunuLog('Order status updated to payment review', ['order_id' => $shopOrderId]);
        } elseif ($lunuPaymentStatus === self::STATUS_PAID) {
            $order->setState(Order::STATE_COMPLETE);
            $order->setStatus($config->getStateDefaultStatus(Order::STATE_COMPLETE));
            $order->save();

            try {
                $this->orderSender->send($order);
                $this->lunuLog('Order completed and email sent', ['order_id' => $shopOrderId]);
            } catch (\Exception $e) {
                $this->lunuLog('Failed to send order email', [
                    'order_id' => $shopOrderId,
                    'error' => $e->getMessage()
                ]);
            }
        } elseif (in_array($lunuPaymentStatus, [
            self::STATUS_FAILED,
            self::STATUS_EXPIRED,
            self::STATUS_CANCELED
        ], true)) {
            $this->orderManagement->cancel($shopOrderId);
            $this->lunuLog('Order cancelled', [
                'order_id' => $shopOrderId,
                'reason' => $lunuPaymentStatus
            ]);
        }
    }
}
