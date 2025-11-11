<?php
declare(strict_types=1);

/**
 * Lunu Callback controller
 *
 * @category    Lunu
 * @package     Lunu_Merchant
 * @author      Lunu Solutions GmbH
 * @copyright   Lunu Solutions GmbH (https://lunu.io)
 * @license     https://opensource.org/licenses/MIT The MIT License (MIT)
 */

namespace Lunu\Merchant\Controller\Payment;

use Lunu\Merchant\Model\Payment as LunuPayment;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

/**
 * Process payment callback from Lunu
 */
class Callback extends Action implements CsrfAwareActionInterface, HttpPostActionInterface
{
    /**
     * @var LunuPayment
     */
    protected $lunuPayment;

    /**
     * Callback constructor.
     *
     * @param Context $context
     * @param LunuPayment $lunuPayment
     */
    public function __construct(
        Context $context,
        LunuPayment $lunuPayment
    ) {
        parent::__construct($context);
        $this->lunuPayment = $lunuPayment;
    }

    /**
     * Execute callback processing
     *
     * @return void
     */
    public function execute()
    {
        $this->lunuPayment->validateLunuCallback();
        $this->getResponse()->setBody('OK');
    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(
        RequestInterface $request
    ): ?InvalidRequestException {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
