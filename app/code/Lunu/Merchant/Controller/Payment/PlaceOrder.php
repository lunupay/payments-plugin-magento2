<?php
declare(strict_types=1);

/**
 * Lunu PlaceOrder controller
 *
 * @category    Lunu
 * @package     Lunu_Merchant
 * @author      Lunu Solutions GmbH
 * @copyright   Lunu Solutions GmbH (https://lunu.io)
 * @license     https://opensource.org/licenses/MIT The MIT License (MIT)
 */

namespace Lunu\Merchant\Controller\Payment;

use Lunu\Merchant\Model\Payment as LunuPayment;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Sales\Model\OrderFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * Place order and initiate Lunu payment
 */
class PlaceOrder extends Action implements HttpPostActionInterface
{
    /**
     * @var OrderFactory
     */
    protected $orderFactory;

    /**
     * @var LunuPayment
     */
    protected $lunuPayment;

    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var CartRepositoryInterface
     */
    protected $quoteRepository;

    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * PlaceOrder constructor.
     *
     * @param Context $context
     * @param OrderFactory $orderFactory
     * @param Session $checkoutSession
     * @param LunuPayment $lunuPayment
     * @param ScopeConfigInterface $scopeConfig
     * @param CartRepositoryInterface $quoteRepository
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(
        Context $context,
        OrderFactory $orderFactory,
        Session $checkoutSession,
        LunuPayment $lunuPayment,
        ScopeConfigInterface $scopeConfig,
        CartRepositoryInterface $quoteRepository,
        JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
        $this->orderFactory = $orderFactory;
        $this->lunuPayment = $lunuPayment;
        $this->checkoutSession = $checkoutSession;
        $this->scopeConfig = $scopeConfig;
        $this->quoteRepository = $quoteRepository;
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * Execute place order action
     *
     * @return void
     */
    public function execute()
    {
        $orderId = $this->checkoutSession->getLastOrderId();
        $order = $this->orderFactory->create()->load($orderId);
        $response = $this->getResponse();

        if (!$order->getIncrementId()) {
            $response->setBody(json_encode([
                'status' => false,
                'reason' => 'Order Not Found',
            ]));
            return;
        }

        $responseData = $this->lunuPayment->getLunuRequest($order);

        if (empty($responseData)) {
            $responseData = [
                'success' => false,
                'reason' => $this->lunuPayment->errorMessage . "\n" . $this->lunuPayment->rowBody
            ];
        } else {
            // Restore cart so customer can retry if payment fails
            $quote = $this->quoteRepository->get($order->getQuoteId());
            $quote->setIsActive(1);
            $this->quoteRepository->save($quote);
        }

        $response->setBody(json_encode($responseData));
    }
}
