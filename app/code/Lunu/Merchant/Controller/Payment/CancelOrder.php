<?php
declare(strict_types=1);

/**
 * Lunu CancelOrder controller
 *
 * @category    Lunu
 * @package     Lunu_Merchant
 * @author      Lunu Solutions GmbH
 * @copyright   Lunu Solutions GmbH (https://lunu.io)
 * @license     https://opensource.org/licenses/MIT The MIT License (MIT)
 */

namespace Lunu\Merchant\Controller\Payment;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;

/**
 * Handle payment cancellation
 */
class CancelOrder extends Action implements HttpGetActionInterface
{
    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * CancelOrder constructor.
     *
     * @param Context $context
     * @param Session $checkoutSession
     */
    public function __construct(
        Context $context,
        Session $checkoutSession
    ) {
        parent::__construct($context);
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * Execute cancel order action
     *
     * @return void
     */
    public function execute()
    {
        $this->messageManager->addWarningMessage(
            __('Payment was cancelled. You can update your cart and try again.')
        );
        $this->_redirect('checkout/cart');
    }
}
