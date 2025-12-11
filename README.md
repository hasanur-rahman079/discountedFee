# Discounted Publication Fee Plugin

A generic plugin for Open Journal Systems (OJS) that allows editors to apply custom discounted publication fees when making editorial decisions.

## Features

- Adds a "Discounted Fee (Optional)" field to the payment request form during Accept and Skip External Review decisions
- Allows editors to override the default journal publication fee with a custom amount
- Works seamlessly with existing payment plugins (Stripe, PayPal, Manual, etc.)

## Requirements

- OJS 3.4+
- Payments enabled and configured in the journal

## Installation

1. Copy the `discountedFee` folder to `plugins/generic/`
2. Navigate to **Settings → Website → Plugins → Generic Plugins**
3. Enable "Discounted Publication Fee"

## Usage

1. Navigate to a submission that can be accepted
2. Click to record an Accept decision (or Accept and Skip Review)
3. In the Payment step, you'll see:
   - Radio buttons for "Request Publication Fee" / "Waive"
   - **Discounted Fee (Optional)** text field
4. Enter a custom amount to override the default fee
5. Complete the decision workflow

The queued payment will be created with your custom amount instead of the journal's default publication fee.

## Technical Details

The plugin works by:
1. Hooking into `Form::config::before` to add the discounted fee field
2. Hooking into `Decision::validate` to capture the discounted fee value from the form submission
3. Registering a custom `QueuedPaymentDAO` that applies the discount during payment insertion

## Files

```
plugins/generic/discountedFee/
├── DiscountedFeePlugin.php              # Main plugin class
├── classes/
│   └── DiscountedQueuedPaymentDAO.php   # Custom DAO for applying discounts
├── locale/
│   └── en/
│       └── locale.po                    # English translations
├── index.php                            # Plugin loader
├── version.xml                          # Version information
└── README.md                            # This file
```

## License

This plugin is licensed under the GNU GPL v3.
