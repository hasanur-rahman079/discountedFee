<?php
/**
 * @file plugins/generic/discountedFee/classes/DiscountedQueuedPaymentDAO.php
 *
 * Copyright (c) 2024
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class DiscountedQueuedPaymentDAO
 * @ingroup plugins_generic_discountedFee
 *
 * @brief Custom QueuedPaymentDAO that applies discounted fees during payment insertion.
 *
 * This DAO extends the core QueuedPaymentDAO and intercepts the insertObject method
 * to apply any pending discounted fee before the payment is stored in the database.
 */

namespace APP\plugins\generic\discountedFee\classes;

use PKP\payment\QueuedPaymentDAO;
use APP\plugins\generic\discountedFee\DiscountedFeePlugin;

class DiscountedQueuedPaymentDAO extends QueuedPaymentDAO
{
    /**
     * Insert a queued payment, applying any pending discounted fee.
     *
     * If a discounted fee was captured during decision validation,
     * it will be applied to the payment before insertion.
     *
     * @param \PKP\payment\QueuedPayment $queuedPayment The payment to insert
     * @param string|null $expiryDate Optional expiry date
     * @return int The new queued payment ID
     */
    public function insertObject($queuedPayment, $expiryDate = null): int
    {
        $discountedFee = DiscountedFeePlugin::getPendingDiscountedFee();

        if ($discountedFee !== null && $discountedFee > 0) {
            $queuedPayment->setAmount($discountedFee);
            DiscountedFeePlugin::clearPendingDiscountedFee();
        }

        return parent::insertObject($queuedPayment, $expiryDate);
    }
}
