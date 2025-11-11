<?php
declare(strict_types=1);

/**
 * Lunu module registration
 *
 * @category    Lunu
 * @package     Lunu_Merchant
 * @author      Lunu Solutions GmbH
 * @copyright   Lunu Solutions GmbH (https://lunu.io)
 * @license     https://opensource.org/licenses/MIT The MIT License (MIT)
 */

\Magento\Framework\Component\ComponentRegistrar::register(
    \Magento\Framework\Component\ComponentRegistrar::MODULE,
    'Lunu_Merchant',
    __DIR__
);
