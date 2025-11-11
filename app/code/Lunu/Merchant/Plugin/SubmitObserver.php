<?php
declare(strict_types=1);

/**
 * Submit observer plugin to prevent email sending for pending payments
 *
 * @category    Lunu
 * @package     Lunu_Merchant
 * @author      Lunu Solutions GmbH
 * @copyright   Lunu Solutions GmbH (https://lunu.io)
 * @license     https://opensource.org/licenses/MIT The MIT License (MIT)
 */

namespace Lunu\Merchant\Plugin;

use Magento\Framework\Event\Observer;
use Magento\Quote\Observer\SubmitObserver as MagentoSubmitObserver;
use Magento\Sales\Model\Order;

/**
 * Prevent order confirmation emails for Lunu payments until payment is complete
 */
class SubmitObserver
{
    /**
     * Prevent email sending for new/pending Lunu payment orders
     *
     * @param MagentoSubmitObserver $subject
     * @param Observer $observer
     * @return array
     */
    public function beforeExecute(
        MagentoSubmitObserver $subject,
        Observer $observer
    ): array {
        $order = $observer->getEvent()->getOrder();

        if ($order && in_array($order->getState(), [
            Order::STATE_NEW,
            Order::STATE_PENDING_PAYMENT,
            Order::STATE_PROCESSING
        ], true)) {
            $payment = $order->getPayment();
            if ($payment && $payment->getMethod() === 'lunu_merchant') {
                $order->setCanSendNewEmailFlag(false);
            }
        }

        return [$observer];
    }
}
