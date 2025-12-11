<?php
/**
 * @file plugins/generic/discountedFee/DiscountedFeePlugin.php
 *
 * Copyright (c) 2024 
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class DiscountedFeePlugin
 * @ingroup plugins_generic_discountedFee
 *
 * @brief Plugin to allow editors to apply custom discounted publication fees 
 *        when making editorial decisions (Accept, Skip External Review).
 *
 * This plugin:
 * - Adds a "Discounted Fee" text field to the payment request form in decision workflows
 * - Captures the discounted fee value during decision validation
 * - Overrides the default publication fee when creating the queued payment
 */

namespace APP\plugins\generic\discountedFee;

use APP\core\Application;
use APP\components\forms\decision\RequestPaymentDecisionForm;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\db\DAORegistry;
use PKP\components\forms\FieldText;

class DiscountedFeePlugin extends GenericPlugin
{
    /**
     * @var float|null Static property to store the discounted fee between hooks.
     *                 Set during Decision::validate, read during DAO::insertObject.
     */
    private static ?float $pendingDiscountedFee = null;

    /**
     * @copydoc Plugin::register()
     */
    public function register($category, $path, $mainContextId = null): bool
    {
        $success = parent::register($category, $path, $mainContextId);
        
        if ($success && $this->getEnabled($mainContextId) && !Application::isUnderMaintenance()) {
            // Add discounted fee field to the payment request form
            Hook::add('Form::config::before', [$this, 'addDiscountField']);
            
            // Capture discounted fee from decision props during validation
            Hook::add('Decision::validate', [$this, 'captureDiscountedFee']);

            // Register custom DAO to apply discount during payment creation
            $this->registerCustomDAO();
        }
        
        return $success;
    }

    /**
     * Register the custom QueuedPaymentDAO that applies discounts.
     */
    private function registerCustomDAO(): void
    {
        require_once __DIR__ . '/classes/DiscountedQueuedPaymentDAO.php';
        
        $dao = new \APP\plugins\generic\discountedFee\classes\DiscountedQueuedPaymentDAO();
        DAORegistry::registerDAO('QueuedPaymentDAO', $dao);
        app()->instance(\PKP\payment\QueuedPaymentDAO::class, $dao);
    }

    /**
     * Add "Discounted Fee" field to RequestPaymentDecisionForm.
     *
     * @param string $hookName Hook name
     * @param object $form FormComponent object
     * @return bool Hook::CONTINUE
     */
    public function addDiscountField(string $hookName, $form): bool
    {
        if (!$form instanceof RequestPaymentDecisionForm) {
            return Hook::CONTINUE;
        }

        $form->addField(new FieldText('discountedFee', [
            'label' => __('plugins.generic.discountedFee.field.label'),
            'size' => 'small',
            'isRequired' => false,
            'groupId' => 'default',
            'description' => __('plugins.generic.discountedFee.field.description'),
            'inputType' => 'text',
        ]));

        return Hook::CONTINUE;
    }

    /**
     * Capture discounted fee from decision props during validation.
     * 
     * This hook fires before the decision is added and before the payment
     * is queued, giving us access to the full actions data.
     *
     * @param string $hookName Hook name
     * @param array $args [&$errors, $props]
     * @return bool Hook::CONTINUE
     */
    public function captureDiscountedFee(string $hookName, array $args): bool
    {
        $props = $args[1] ?? [];
        
        // Look for discounted fee in the payment action
        if (!isset($props['actions']) || !is_array($props['actions'])) {
            return Hook::CONTINUE;
        }

        foreach ($props['actions'] as $action) {
            if (!isset($action['id']) || $action['id'] !== 'payment') {
                continue;
            }
            
            if (!isset($action['discountedFee']) || $action['discountedFee'] === '' || $action['discountedFee'] === null) {
                continue;
            }
            
            $fee = (float) $action['discountedFee'];
            if ($fee > 0) {
                self::$pendingDiscountedFee = $fee;
            }
            break;
        }

        return Hook::CONTINUE;
    }

    /**
     * Get the pending discounted fee value.
     * 
     * Called by DiscountedQueuedPaymentDAO during payment insertion.
     *
     * @return float|null The discounted fee, or null if none set
     */
    public static function getPendingDiscountedFee(): ?float
    {
        return self::$pendingDiscountedFee;
    }

    /**
     * Clear the pending discounted fee after use.
     * 
     * Called by DiscountedQueuedPaymentDAO after applying the discount
     * to prevent affecting subsequent payments.
     */
    public static function clearPendingDiscountedFee(): void
    {
        self::$pendingDiscountedFee = null;
    }

    /**
     * @copydoc Plugin::getDisplayName()
     */
    public function getDisplayName(): string
    {
        return __('plugins.generic.discountedFee.displayName');
    }

    /**
     * @copydoc Plugin::getDescription()
     */
    public function getDescription(): string
    {
        return __('plugins.generic.discountedFee.description');
    }
}
