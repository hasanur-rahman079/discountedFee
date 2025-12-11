<?php
/**
 * @file plugins/generic/discountedFee/index.php
 *
 * Copyright (c) 2024
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @brief Wrapper for the Discounted Publication Fee plugin.
 */

require_once 'DiscountedFeePlugin.php';
return new \APP\plugins\generic\discountedFee\DiscountedFeePlugin();
