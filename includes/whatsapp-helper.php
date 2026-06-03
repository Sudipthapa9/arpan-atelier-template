<?php

if (!defined('WHATSAPP_NUMBER')) {
    $configuredNumber = function_exists('appConfigValue') ? appConfigValue('WHATSAPP_NUMBER', '9779800000000') : (getenv('WHATSAPP_NUMBER') ?: '9779800000000');
    define('WHATSAPP_NUMBER', preg_replace('/\D+/', '', $configuredNumber) ?: '9779800000000');
}

if (!function_exists('generateWhatsAppMessage')) {
    function generateWhatsAppMessage($orderNumber, $customerData, $cartItems, $totals) {
        $msg = "New Arpan Atelier Order\n\n";
        $msg .= "Order Number: {$orderNumber}\n";
        $msg .= "Name: {$customerData['name']}\n";
        $msg .= "Phone: {$customerData['phone']}\n";
        $msg .= "Address: {$customerData['address']}\n\n";
        $msg .= "Order Details:\n";

        foreach ($cartItems as $item) {
            $size = !empty($item['size']) ? " ({$item['size']})" : '';
            $lineTotal = number_format($item['price'] * $item['quantity'], 2);
            $msg .= "- {$item['name']}{$size} x{$item['quantity']} = Rs {$lineTotal}\n";
        }

        $msg .= "\nSubtotal: Rs " . number_format($totals['subtotal'], 2);
        $msg .= "\nTax: Rs " . number_format($totals['tax'], 2);
        $msg .= "\nShipping: Rs " . number_format($totals['shipping'], 2);
        $msg .= "\nTotal: Rs " . number_format($totals['total'], 2);

        if (!empty($customerData['notes'])) {
            $msg .= "\n\nNotes: {$customerData['notes']}";
        }

        return $msg;
    }
}

if (!function_exists('generateWhatsAppURL')) {
    function generateWhatsAppURL($message) {
        return "https://wa.me/" . WHATSAPP_NUMBER . "?text=" . rawurlencode($message);
    }
}
